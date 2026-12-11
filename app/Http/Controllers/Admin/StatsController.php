<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Page;
use App\Models\Post;
use App\Support\Seo;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatsController extends Controller
{
    public const PERIODS = [7 => '7 hari', 30 => '30 hari', 90 => '90 hari', 365 => '12 bulan'];

    public function index(Request $request): View
    {
        [$days, $from, $to] = $this->period($request);
        $prevFrom = $from->copy()->subDays($days);
        $prevTo = $from->copy()->subDay();

        $views = fn (Carbon $a, Carbon $b) => DB::table('page_views')->whereBetween('day', [$a->toDateString(), $b->toDateString()]);
        $clicks = fn (Carbon $a, Carbon $b) => DB::table('click_events')->whereBetween('day', [$a->toDateString(), $b->toDateString()]);

        $summary = $this->summary($views($from, $to), $clicks($from, $to));
        $previous = $this->summary($views($prevFrom, $prevTo), $clicks($prevFrom, $prevTo));

        return view('admin.stats.index', [
            'days' => $days,
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'previous' => $previous,
            'live' => DB::table('page_views')->where('created_at', '>=', now()->subMinutes(30))->distinct()->count('visitor'),
            'today' => DB::table('page_views')->where('day', now()->toDateString())->selectRaw('count(*) as views, count(distinct visitor) as visitors')->first(),
            'series' => $this->series($views($from, $to), $from, $to, $days > 90),
            'topPages' => $this->top($views($from, $to), 'path', 12, ['max(title) as title']),
            'topPosts' => $this->subjects($views($from, $to), 'post', 10),
            'topPagesCustom' => $this->subjects($views($from, $to), 'page', 6),
            'topAlbums' => $this->subjects($views($from, $to), 'album', 6),
            'sources' => $this->top($views($from, $to), 'source', 10),
            'referrers' => $this->top($views($from, $to)->whereNotNull('referrer_host'), 'referrer_host', 8),
            'devices' => $this->top($views($from, $to), 'device', 3),
            'hours' => $this->hours($views($from, $to)),
            'clickKinds' => $clicks($from, $to)->selectRaw('kind, count(*) as total')->groupBy('kind')->orderByDesc('total')->pluck('total', 'kind'),
            'topClicks' => $clicks($from, $to)->selectRaw('kind, target, max(label) as label, count(*) as total, count(distinct visitor) as visitors')
                ->groupBy('kind', 'target')->orderByDesc('total')->limit(12)->get(),
            'ga4' => Seo::get('ga4_id'),
            'hasData' => DB::table('page_views')->exists(),
        ]);
    }

    /** Unduh data harian dan halaman terpopuler sebagai CSV (bisa dibuka di Excel). */
    public function export(Request $request): StreamedResponse
    {
        [$days, $from, $to] = $this->period($request);
        $base = fn () => DB::table('page_views')->whereBetween('day', [$from->toDateString(), $to->toDateString()]);
        $series = $this->series($base(), $from, $to, false);
        $pages = $this->top($base(), 'path', 500, ['max(title) as title']);

        return response()->streamDownload(function () use ($series, $pages) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Tayangan', 'Pengunjung'], ';');
            foreach ($series as $row) {
                fputcsv($out, [$row['date']->toDateString(), $row['views'], $row['visitors']], ';');
            }
            fputcsv($out, [], ';');
            fputcsv($out, ['Halaman', 'Judul', 'Tayangan', 'Pengunjung'], ';');
            foreach ($pages as $row) {
                fputcsv($out, [$row->path, $row->title, $row->total, $row->visitors], ';');
            }
            fclose($out);
        }, 'statistik-'.$from->toDateString().'-'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0:int, 1:Carbon, 2:Carbon} */
    private function period(Request $request): array
    {
        $days = array_key_exists((int) $request->query('periode'), self::PERIODS) ? (int) $request->query('periode') : 30;

        return [$days, now()->subDays($days - 1)->startOfDay(), now()->startOfDay()];
    }

    private function summary(Builder $views, Builder $clicks): array
    {
        $row = $views->selectRaw('count(*) as views, count(distinct visitor) as visitors')->first();
        $visitors = (int) ($row->visitors ?? 0);
        $viewsTotal = (int) ($row->views ?? 0);

        return [
            'views' => $viewsTotal,
            'visitors' => $visitors,
            'per_visitor' => $visitors ? round($viewsTotal / $visitors, 1) : 0,
            'clicks' => $clicks->count(),
        ];
    }

    /** @return array<int, array{date:Carbon, label:string, views:int, visitors:int}> */
    private function series(Builder $views, Carbon $from, Carbon $to, bool $weekly): array
    {
        $rows = $views->selectRaw('day, count(*) as views, count(distinct visitor) as visitors')->groupBy('day')->get()
            ->keyBy(fn ($r) => Carbon::parse($r->day)->toDateString());

        $series = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $r = $rows->get($d->toDateString());
            $series[] = ['date' => $d->copy(), 'label' => $d->translatedFormat('d M'), 'views' => (int) ($r->views ?? 0), 'visitors' => (int) ($r->visitors ?? 0)];
        }
        if (! $weekly) {
            return $series;
        }

        // Rentang panjang diringkas per minggu agar grafik tetap terbaca.
        return collect($series)->chunk(7)->map(fn (Collection $week) => [
            'date' => $week->first()['date'],
            'label' => $week->first()['date']->translatedFormat('d M'),
            'views' => $week->sum('views'),
            'visitors' => $week->sum('visitors'),
        ])->values()->all();
    }

    private function top(Builder $views, string $column, int $limit, array $extra = []): Collection
    {
        return $views->selectRaw(implode(', ', [$column, 'count(*) as total', 'count(distinct visitor) as visitors', ...$extra]))
            ->groupBy($column)->orderByDesc('total')->limit($limit)->get();
    }

    private function subjects(Builder $views, string $type, int $limit): Collection
    {
        $rows = $views->where('subject_type', $type)
            ->selectRaw('subject_id, max(title) as title, count(*) as total, count(distinct visitor) as visitors')
            ->groupBy('subject_id')->orderByDesc('total')->limit($limit)->get();

        $model = ['post' => Post::class, 'page' => Page::class, 'album' => Album::class][$type];
        $models = $model::whereIn('id', $rows->pluck('subject_id'))->get()->keyBy('id');

        return $rows->map(function ($r) use ($models, $type) {
            $m = $models->get($r->subject_id);
            $r->title = $m->title ?? $r->title ?? '(sudah dihapus)';
            $r->edit = $m ? match ($type) {
                'post' => route('admin.posts.edit', $m),
                'page' => route('admin.pages.edit', $m),
                'album' => route('admin.albums.edit', $m),
            } : null;
            $r->category = $type === 'post' ? ($m->category ?? null) : null;

            return $r;
        });
    }

    /** @return array<int, int> jam (0–23) => tayangan */
    private function hours(Builder $views): array
    {
        $expr = DB::connection()->getDriverName() === 'sqlite' ? "cast(strftime('%H', created_at) as integer)" : 'hour(created_at)';
        $rows = $views->selectRaw("$expr as h, count(*) as total")->groupBy('h')->pluck('total', 'h');

        return collect(range(0, 23))->mapWithKeys(fn ($h) => [$h => (int) ($rows[$h] ?? 0)])->all();
    }
}
