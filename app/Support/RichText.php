<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Isi tulisan dari editor (HTML). Semua masukan dibersihkan di server:
 * hanya tag format yang aman, gambar hanya dari unggahan website ini,
 * video hanya YouTube (disimpan sebagai ID lalu diputar lewat youtube-nocookie).
 */
class RichText
{
    public const IMAGE_DIR = 'posts/body';

    private const ALIGN = ['left', 'center', 'right', 'justify'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $html = self::prepare($html);
        $html = self::sanitizer()->sanitize($html);

        return self::finish($html);
    }

    /** HTML siap tampil: video dan tabel dibungkus agar rapi di HP. */
    public static function render(?string $clean): string
    {
        $html = preg_replace_callback('#<div data-youtube="([A-Za-z0-9_-]{11})"></div>#', fn ($m) => '<div class="video-embed"><iframe src="https://www.youtube-nocookie.com/embed/'.$m[1].'" title="Video YouTube" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>', (string) $clean);
        $html = str_replace(['<table>', '</table>'], ['<div class="table-wrap"><table>', '</table></div>'], $html);

        return preg_replace('#<img (?![^>]*loading=)#', '<img loading="lazy" decoding="async" ', $html);
    }

    /** HTML untuk dimuat ulang ke editor. */
    public static function forEditor(?string $clean): string
    {
        $html = preg_replace('#<div data-youtube="([A-Za-z0-9_-]{11})"></div>#', '<div data-youtube-video=""><iframe src="https://www.youtube-nocookie.com/embed/$1"></iframe></div>', (string) $clean);

        return preg_replace('#data-align="(left|center|right|justify)"#', 'style="text-align: $1"', $html);
    }

    public static function fromMarkdown(?string $markdown): string
    {
        return self::clean(Str::markdown((string) $markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 10]));
    }

    public static function plain(?string $clean): string
    {
        $text = preg_replace('#<(/p|br|/h[2-4]|/li|/tr|/blockquote)[^>]*>#i', ' $0', (string) $clean);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5)));
    }

    /** @return array<int, string> Jalur unggahan gambar yang dipakai di dalam tulisan. */
    public static function imagePaths(?string $clean): array
    {
        preg_match_all('#src="/storage/('.preg_quote(self::IMAGE_DIR, '#').'/[A-Za-z0-9._-]+)"#', (string) $clean, $m);

        return array_values(array_unique($m[1]));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        $config = (new HtmlSanitizerConfig())
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes([])
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(400000);

        foreach (['p', 'h2', 'h3', 'h4'] as $tag) {
            $config = $config->allowElement($tag, ['data-align']);
        }
        foreach (['br', 'strong', 'em', 'u', 's', 'mark', 'sub', 'sup', 'ul', 'li', 'blockquote', 'hr', 'table', 'thead', 'tbody', 'tr', 'figure', 'figcaption', 'code'] as $tag) {
            $config = $config->allowElement($tag, []);
        }

        return new HtmlSanitizer($config
            ->allowElement('ol', ['start'])
            ->allowElement('a', ['href', 'title'])
            ->allowElement('img', ['src', 'alt', 'title'])
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->allowElement('div', ['data-youtube'])
            ->blockElement('b')->blockElement('i')->blockElement('span')->blockElement('colgroup')
            ->dropElement('col')
        );
    }

    /** Sebelum disaring: ubah perataan, video, dan gambar ke bentuk yang dikenali penyaring. */
    private static function prepare(string $html): string
    {
        [$doc, $root] = self::load($html);
        $xpath = new DOMXPath($doc);

        foreach (iterator_to_array($xpath->query('.//iframe', $root)) as $iframe) {
            /** @var DOMElement $iframe */
            $id = preg_match('#^https://www\.youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})#', $iframe->getAttribute('src'), $m) ? $m[1] : null;
            $target = $iframe->parentNode instanceof DOMElement && $iframe->parentNode->hasAttribute('data-youtube-video') ? $iframe->parentNode : $iframe;
            if ($id) {
                $div = $doc->createElement('div');
                $div->setAttribute('data-youtube', $id);
                $target->parentNode->replaceChild($div, $target);
            } else {
                $target->parentNode->removeChild($target);
            }
        }

        foreach (iterator_to_array($xpath->query('.//*[@style]', $root)) as $el) {
            /** @var DOMElement $el */
            if (preg_match('/text-align:\s*(left|center|right|justify)/i', $el->getAttribute('style'), $m) && strtolower($m[1]) !== 'left') {
                $el->setAttribute('data-align', strtolower($m[1]));
            }
            $el->removeAttribute('style');
        }

        // Gambar hanya dari unggahan editor di website ini; alamat dibuat relatif agar tetap jalan setelah pindah domain.
        foreach (iterator_to_array($xpath->query('.//img', $root)) as $img) {
            /** @var DOMElement $img */
            $path = parse_url($img->getAttribute('src'), PHP_URL_PATH) ?: '';
            if (preg_match('#^/storage/'.preg_quote(self::IMAGE_DIR, '#').'/[A-Za-z0-9._-]+\.(webp|png|jpe?g)$#', $path)) {
                $img->setAttribute('src', $path);
            } else {
                $img->parentNode->removeChild($img);
            }
        }

        return self::inner($root);
    }

    /** Setelah disaring: periksa nilai atribut khusus dan buang paragraf kosong. */
    private static function finish(string $html): string
    {
        [$doc, $root] = self::load($html);
        $xpath = new DOMXPath($doc);

        foreach (iterator_to_array($xpath->query('.//*[@data-align]', $root)) as $el) {
            if (! in_array($el->getAttribute('data-align'), self::ALIGN, true)) {
                $el->removeAttribute('data-align');
            }
        }
        foreach (iterator_to_array($xpath->query('.//div', $root)) as $div) {
            /** @var DOMElement $div */
            if (! preg_match('/^[A-Za-z0-9_-]{11}$/', $div->getAttribute('data-youtube'))) {
                while ($div->firstChild) {
                    $div->parentNode->insertBefore($div->firstChild, $div);
                }
                $div->parentNode->removeChild($div);
            } else {
                while ($div->firstChild) {
                    $div->removeChild($div->firstChild);
                }
            }
        }

        $html = self::inner($root);
        // Paragraf kosong di akhir (sisa editor) tidak perlu disimpan.
        $html = preg_replace('#(<p>(\s|<br\s*/?>)*</p>\s*)+$#', '', $html);

        return trim($html);
    }

    /** @return array{0: DOMDocument, 1: DOMElement} */
    private static function load(string $html): array
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><!DOCTYPE html><html><body><div id="__root">'.$html.'</div></body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return [$doc, $doc->getElementById('__root')];
    }

    private static function inner(DOMElement $root): string
    {
        $html = '';
        foreach ($root->childNodes as $child) {
            $html .= $root->ownerDocument->saveHTML($child);
        }

        return $html;
    }
}
