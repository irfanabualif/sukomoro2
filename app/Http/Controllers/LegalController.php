<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\LegalPages;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function show(string $page): View
    {
        abort_unless(isset(LegalPages::PAGES[$page]), 404);
        ['key' => $key, 'title' => $title] = LegalPages::PAGES[$page];
        $updated = Setting::where('key', 'legal')->value('updated_at');

        return view('site.legal.show', [
            'title' => $title,
            'html' => LegalPages::html($key),
            'updated' => ($updated ? \Illuminate\Support\Carbon::parse($updated) : now()->setDate(2026, 12, 12))->translatedFormat('d F Y'),
        ]);
    }
}
