@props(['title' => null])
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="{{ \App\Support\Theme::primary() }}">
@if ($themeCss = \App\Support\Theme::css())<style>{!! $themeCss !!}</style>@endif
<meta name="csrf-token" content="{{ csrf_token() }}">
<x-ui.favicons />
<title>{{ $title ? $title.' · ' : '' }}Dashboard {{ config('app.name') }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
