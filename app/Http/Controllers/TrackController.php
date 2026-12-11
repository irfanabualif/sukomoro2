<?php

namespace App\Http\Controllers;

use App\Support\Analytics\Visitor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Menerima catatan klik dari website (tautan keluar, unduhan, telepon, WhatsApp, tombol). */
class TrackController extends Controller
{
    public const KINDS = ['keluar', 'unduhan', 'telepon', 'whatsapp', 'email', 'tombol'];

    public function click(Request $request): Response
    {
        $data = $request->validate([
            'kind' => ['required', 'in:'.implode(',', self::KINDS)],
            'target' => ['required', 'string', 'max:500'],
            'label' => ['nullable', 'string', 'max:300'],
            'page' => ['required', 'string', 'max:500'],
        ]);

        // Halaman asal harus dari website ini; pengunjung yang sedang masuk dan robot tidak dihitung.
        $origin = parse_url((string) $request->headers->get('origin', $request->headers->get('referer')), PHP_URL_HOST);
        if (($origin && $origin !== $request->getHost()) || $request->user() || Visitor::isBot($request)) {
            return response()->noContent();
        }

        $target = $data['target'];
        if (in_array($data['kind'], ['telepon', 'email', 'whatsapp'], true)) {
            $target = Str::before($target, '?');
        }

        DB::table('click_events')->insert([
            'day' => now()->toDateString(),
            'created_at' => now(),
            'kind' => $data['kind'],
            'label' => filled($data['label']) ? Str::limit(trim(preg_replace('/\s+/u', ' ', $data['label'])), 145, '…') : null,
            'target' => Str::limit($target, 250, ''),
            'page' => Str::limit('/'.ltrim((string) parse_url($data['page'], PHP_URL_PATH), '/'), 250, ''),
            'visitor' => Visitor::id($request),
        ]);

        return response()->noContent();
    }
}
