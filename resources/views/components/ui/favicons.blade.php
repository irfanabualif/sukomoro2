@php $icons = setting('identity.icon_paths'); @endphp
@if (is_array($icons) && ! empty($icons['32']))
    <link rel="icon" type="image/png" sizes="32x32" href="{{ media_url($icons['32']) }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ media_url($icons['192']) }}">
    <link rel="apple-touch-icon" href="{{ media_url($icons['apple']) }}">
@else
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
@endif
<link rel="manifest" href="{{ asset('site.webmanifest') }}">
