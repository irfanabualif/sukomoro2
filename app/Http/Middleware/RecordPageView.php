<?php

namespace App\Http\Middleware;

use App\Models\Album;
use App\Models\Page;
use App\Models\Post;
use App\Support\Analytics\Visitor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mencatat kunjungan halaman publik setelah respons terkirim (tidak memperlambat pengunjung).
 * Tidak dicatat: dashboard, pengguna yang sedang masuk, robot, dan halaman error.
 */
class RecordPageView
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200
            || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            || $request->is('admin', 'admin/*') || $request->ajax() || $request->user()
            || Visitor::isBot($request)) {
            return;
        }

        try {
            [$source, $host] = Visitor::source($request);
            [$type, $id, $title] = $this->subject($request);
            DB::table('page_views')->insert([
                'day' => now()->toDateString(),
                'created_at' => now(),
                'path' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
                'title' => $title !== null ? Str::limit($title, 175, '') : null,
                'subject_type' => $type,
                'subject_id' => $id,
                'visitor' => Visitor::id($request),
                'source' => $source,
                'referrer_host' => $host,
                'device' => Visitor::device($request),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** @return array{0:?string, 1:?int, 2:?string} */
    private function subject(Request $request): array
    {
        $route = $request->route();
        $slug = $route?->parameter('slug');

        return match ($route?->getName()) {
            'news.show' => ($m = Post::where('slug', $slug)->first(['id', 'title'])) ? ['post', $m->id, $m->title] : [null, null, null],
            'gallery.show' => ($m = Album::where('slug', $slug)->first(['id', 'title'])) ? ['album', $m->id, $m->title] : [null, null, null],
            'page.show' => ($m = Page::where('slug', $slug)->first(['id', 'title'])) ? ['page', $m->id, $m->title] : [null, null, null],
            default => [null, null, null],
        };
    }
}
