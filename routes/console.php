<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// Penanda bahwa cron server benar-benar menjalankan schedule:run (ditampilkan di dashboard).
Schedule::call(fn () => Cache::forever('scheduler.heartbeat', now()->toIso8601String()))->everyMinute()->name('heartbeat');

// Postingan Instagram & Facebook masuk antrean Media Sosial.
Schedule::command('sosmed:sinkron')->everyThirtyMinutes()->withoutOverlapping(20);

// Statistik pengunjung disimpan 13 bulan agar bisa dibandingkan dengan tahun lalu, lalu dihapus.
Schedule::call(function () {
    $cutoff = now()->subMonths(13)->toDateString();
    \Illuminate\Support\Facades\DB::table('page_views')->where('day', '<', $cutoff)->delete();
    \Illuminate\Support\Facades\DB::table('click_events')->where('day', '<', $cutoff)->delete();
})->dailyAt('02:30')->name('hapus-statistik-lama');
