<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ config('app.name') }} · Website baru segera hadir</title>
<meta name="description" content="Website resmi {{ config('app.name') }} sedang disiapkan.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:#fff;
background:radial-gradient(700px 480px at 90% 10%,rgba(201,162,39,.25),transparent 65%),radial-gradient(800px 560px at 0% 100%,rgba(43,92,150,.5),transparent 60%),linear-gradient(160deg,#081729 0%,#0F2A4A 55%,#14386A 100%)}
body:before{content:"";position:fixed;inset:0;pointer-events:none;background-image:radial-gradient(rgba(255,255,255,.08) 1px,transparent 1.4px);background-size:22px 22px}
main{position:relative;max-width:640px;padding:40px 24px;text-align:center}
.badge{display:inline-block;padding:7px 14px;border-radius:999px;font-size:13px;font-weight:600;color:#F1D37A;border:1px solid rgba(201,162,39,.5);background:rgba(201,162,39,.15)}
h1{margin:20px 0 12px;font-size:clamp(30px,6vw,48px);line-height:1.1;font-weight:800;letter-spacing:-.5px}
h1 span{background:linear-gradient(90deg,#F6DE8D,#D4AF37 60%,#C9A227);-webkit-background-clip:text;background-clip:text;color:transparent}
p{margin:0;font-size:17px;line-height:1.6;color:#D6DEE8}
.line{width:64px;height:3px;margin:28px auto 0;border-radius:3px;background:linear-gradient(90deg,#C9A227,#F1D37A)}
small{display:block;margin-top:24px;font-size:12px;color:#9FB0C6}
</style>
</head>
<body>
<main>
<span class="badge">Website baru</span>
<h1>{{ config('app.name') }} <span>segera hadir</span></h1>
<p>Website resmi sekolah sedang kami siapkan dengan tampilan baru, profil lengkap, dan kabar kegiatan terkini.</p>
<div class="line"></div>
@unless (app()->environment('production'))
<small>Lingkungan: {{ app()->environment() }}@if ($release) · Rilis {{ $release }}@endif</small>
@endunless
</main>
</body>
</html>
