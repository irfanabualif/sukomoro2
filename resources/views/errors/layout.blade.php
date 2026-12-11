{{-- Halaman error mandiri: tidak memakai database, aset Vite, atau sesi. --}}
@php
    $page = \App\Support\ErrorPages::get($code);
    $brand = \App\Support\ErrorPages::brand();
    $back = (string) request()->headers->get('referer');
    $href = match (true) {
        in_array($code, [500, 503], true) => request()->url(),
        $code === 419 && str_starts_with($back, url('/')) => $back,
        default => url('/'),
    };
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>{{ $page['title'] }} · {{ $brand['name'] }}</title>
<style>
:root{--p:{{ $brand['primary'] }};--a:{{ $brand['accent'] }}}
body{margin:0;min-height:100vh;display:flex;align-items:center;font-family:'Plus Jakarta Sans',ui-sans-serif,system-ui,sans-serif;color:#fff;
background:radial-gradient(520px 360px at 100% 0%,color-mix(in srgb,var(--a) 22%,transparent),transparent 65%),linear-gradient(160deg,color-mix(in srgb,var(--p) 80%,#000),var(--p) 50%,color-mix(in srgb,var(--p) 88%,#fff))}
main{max-width:1280px;margin:0 auto;padding:48px 24px;width:100%;box-sizing:border-box}
p.n{margin:0 0 40px;font-weight:800;letter-spacing:-.01em;opacity:.9}
p.k{display:flex;align-items:center;gap:12px;color:color-mix(in srgb,var(--a) 55%,#fff);font-size:13px;font-weight:700;letter-spacing:.18em;text-transform:uppercase}
p.k:before{content:'';width:40px;height:1px;background:var(--a)}
h1{font-size:clamp(34px,6vw,56px);line-height:1.05;letter-spacing:-.04em;margin:18px 0 0;max-width:780px}
p.d{color:#D6DEE8;font-size:17px;line-height:1.6;max-width:560px;white-space:pre-line}
a{display:inline-flex;margin-top:28px;padding:14px 24px;border-radius:999px;background:var(--a);color:var(--p);font-weight:700;text-decoration:none}
</style>
</head>
<body><main>
<p class="n">{{ $brand['name'] }}</p>
<p class="k">Kesalahan {{ $code }}</p>
<h1>{{ $page['title'] }}</h1>
<p class="d">{{ $page['message'] }}</p>
<a href="{{ $href }}">{{ $page['button'] }}</a>
</main></body>
</html>
