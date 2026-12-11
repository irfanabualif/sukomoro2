<?php

namespace App\Support\Analytics;

use Illuminate\Http\Request;

/**
 * Ciri pengunjung tanpa data pribadi: IP dan perangkat diubah menjadi sidik acak
 * yang berganti setiap hari, sehingga tidak bisa dilacak lintas hari atau dibalik.
 */
class Visitor
{
    private const BOTS = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|whatsapp|telegrambot|preview|curl|wget|python|headless|lighthouse|pingdom|uptime|monitor|httpclient|axios|go-http|java\//i';

    public static function id(Request $request): string
    {
        return substr(hash_hmac('sha256', now()->toDateString().'|'.$request->ip().'|'.$request->userAgent(), (string) config('app.key')), 0, 16);
    }

    public static function isBot(Request $request): bool
    {
        $ua = (string) $request->userAgent();

        return $ua === '' || strlen($ua) < 20 || preg_match(self::BOTS, $ua) === 1
            || in_array(strtolower((string) $request->header('Purpose', $request->header('Sec-Purpose'))), ['prefetch', 'preview'], true);
    }

    public static function device(Request $request): string
    {
        $ua = (string) $request->userAgent();

        return match (true) {
            (bool) preg_match('/ipad|tablet|kindle|silk|(android(?!.*mobile))/i', $ua) => 'tablet',
            (bool) preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|iemobile/i', $ua) => 'hp',
            default => 'komputer',
        };
    }

    /** @return array{0:string, 1:?string} [sumber, host perujuk] */
    public static function source(Request $request): array
    {
        $utm = strtolower(trim((string) $request->query('utm_source')));
        $host = strtolower((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST));
        $host = preg_replace('/^(www|m|l|lm|mobile)\./', '', $host);
        if ($host !== '' && $host === preg_replace('/^www\./', '', strtolower($request->getHost()))) {
            $host = '';
        }

        $name = $utm !== '' ? $utm : $host;
        $source = match (true) {
            $name === '' => 'langsung',
            (bool) preg_match('/google\./', $name) || $name === 'google' => 'google',
            (bool) preg_match('/bing\.|duckduckgo|yahoo\.|yandex|ecosia/', $name) => 'mesin pencari lain',
            (bool) preg_match('/facebook|fb\./', $name) => 'facebook',
            (bool) preg_match('/instagram/', $name) => 'instagram',
            (bool) preg_match('/whatsapp|wa\.me/', $name) => 'whatsapp',
            (bool) preg_match('/youtube|youtu\.be/', $name) => 'youtube',
            (bool) preg_match('/tiktok/', $name) => 'tiktok',
            (bool) preg_match('/t\.co|twitter|x\.com/', $name) => 'x / twitter',
            default => 'situs lain',
        };

        return [$source, $host !== '' ? substr($host, 0, 120) : null];
    }
}
