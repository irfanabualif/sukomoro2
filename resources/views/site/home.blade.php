@php
    $id = setting('identity', []);
    $c = setting('contact', []);
    $hero = setting('hero', []);
    $stats = setting('stats', []);
    $fac = setting('facilities', []);
    $welcome = setting('welcome', []);
    $head = $positions->get('leadership')?->first();
    $vices = $positions->get('vice', collect());
    $students = (int) ($stats['students_male'] ?? 0) + (int) ($stats['students_female'] ?? 0);
    $mapsUrl = isset($c['latitude'], $c['longitude'])
        ? 'https://www.google.com/maps?q='.$c['latitude'].','.$c['longitude']
        : 'https://www.google.com/maps/search/?api=1&query='.urlencode($c['maps_query'] ?? ($id['name'] ?? ''));
    $years = ! empty($id['founded_year']) ? now()->year - (int) $id['founded_year'] : null;
    // Nomor bagian menyesuaikan: blok Kabar terbaru hanya muncul jika sudah ada tulisan terbit.
    $sectionNo = 0;
    $no = function () use (&$sectionNo) { return str_pad(++$sectionNo, 2, '0', STR_PAD_LEFT); };
    $address = collect([$c['street'] ?? null, isset($c['village']) ? 'Desa '.$c['village'] : null, isset($c['district']) ? 'Kecamatan '.$c['district'] : null, $c['regency'] ?? null, trim(($c['province'] ?? '').' '.($c['postal_code'] ?? ''))])->filter()->implode(', ');
@endphp
<x-layouts.site>
@foreach (\App\Support\HomeSections::all() as $section)
    @continue(! $section['visible'])
    @include('site.home.'.$section['key'])
@endforeach
</x-layouts.site>
