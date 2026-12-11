<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Post;
use App\Models\PostPhoto;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(private ImageStore $images) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $canPublish = $user->can('manage-content');
        $status = PostStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('cari'));

        $base = Post::query()->when(! $canPublish, fn ($q) => $q->where('author_id', $user->id));

        $counts = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $posts = (clone $base)
            ->with('author')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            // Antrean tinjauan selalu di atas, lalu yang terbaru diubah.
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest('updated_at')
            ->paginate(20)->withQueryString();

        return view('admin.posts.index', compact('posts', 'status', 'search', 'counts', 'canPublish'));
    }

    public function create(): View
    {
        return view('admin.posts.form', ['post' => new Post(['category' => Post::categories()[0]])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = new Post;
        $post->author_id = $request->user()->id;
        $post->status = PostStatus::Draft;

        return $this->save($request, $post, created: true);
    }

    public function edit(Request $request, Post $post): View
    {
        Gate::authorize('update', $post);
        $post->load('photos', 'author', 'reviewer');

        return view('admin.posts.form', compact('post'));
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('update', $post);

        return $this->save($request, $post);
    }

    /** Pratinjau tulisan dengan tampilan website, termasuk yang belum terbit. */
    public function preview(Request $request, Post $post): View
    {
        Gate::authorize('view', $post);

        return view('site.news.show', [
            'post' => $post->load('photos', 'author'),
            'related' => collect(),
            'previewing' => true,
        ]);
    }

    /** Merender isi tulisan untuk tab Pratinjau di editor (aturan yang sama dengan website). */
    public function renderBody(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate(['body' => ['nullable', 'string', 'max:60000']]);

        return response()->json(['html' => (new Post(['body' => (string) $request->input('body')]))->bodyHtml()]);
    }

    public function publish(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('publish', $post);

        $this->markPublished($post, $request);
        $post->save();
        ActivityLog::record('post_published', "Menerbitkan \"{$post->title}\"", $post);

        return redirect()->route('admin.posts.index', ['status' => 'pending'])
            ->with('success', $post->isScheduled()
                ? "\"{$post->title}\" dijadwalkan terbit {$post->published_at->translatedFormat('d F Y, H.i')}."
                : "\"{$post->title}\" sudah terbit di website.");
    }

    public function returnForRevision(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('publish', $post);

        $note = $request->validate(['review_note' => ['required', 'string', 'max:1000']], [
            'review_note.required' => 'Tulis catatan agar penulis tahu apa yang perlu diperbaiki.',
        ])['review_note'];

        $post->status = PostStatus::Revision;
        $post->review_note = $note;
        $post->reviewer_id = $request->user()->id;
        $post->reviewed_at = now();
        $post->save();
        ActivityLog::record('post_returned', "Mengembalikan \"{$post->title}\" untuk diperbaiki", $post);

        return redirect()->route('admin.posts.index', ['status' => 'pending'])->with('success', "\"{$post->title}\" dikembalikan ke penulis dengan catatan.");
    }

    public function unpublish(Post $post): RedirectResponse
    {
        Gate::authorize('publish', $post);

        $post->status = PostStatus::Draft;
        $post->save();
        ActivityLog::record('post_unpublished', "Menarik \"{$post->title}\" dari website", $post);

        return back()->with('success', "\"{$post->title}\" ditarik dari website dan kembali menjadi draf.");
    }

    public function destroy(Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        $title = $post->title;
        $this->images->delete($post->cover_path);
        $post->photos->each(fn (PostPhoto $p) => $this->images->delete($p->path));
        ActivityLog::record('post_deleted', "Menghapus tulisan \"{$title}\"", $post);
        $post->delete();

        return redirect()->route('admin.posts.index')->with('success', "Tulisan \"{$title}\" dihapus.");
    }

    private function save(Request $request, Post $post, bool $created = false): RedirectResponse
    {
        $user = $request->user();
        $canPublish = $user->can('manage-content');
        $actions = $canPublish ? ['draft', 'publish', 'save'] : ['draft', 'submit'];

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', Rule::in(array_unique([...Post::categories(), $post->category]))],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:60000'],
            'event_date' => ['nullable', 'date', 'before_or_equal:'.now()->addYear()->toDateString()],
            'is_featured' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'cover' => ImageStore::rules(),
            'remove_cover' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:'.Post::MAX_PHOTOS],
            'photos.*' => ImageStore::rules(),
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:200'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
            'action' => ['required', Rule::in($actions)],
        ], [
            'photos.max' => 'Paling banyak '.Post::MAX_PHOTOS.' foto per tulisan.',
            'photos.*.image' => 'Salah satu berkas bukan gambar.',
            'photos.*.max' => 'Salah satu foto melebihi '.ImageStore::maxLabel().'.',
            'action.in' => 'Aksi ini tidak tersedia untuk peran Anda.',
        ], [
            'title' => 'judul', 'category' => 'kategori', 'excerpt' => 'ringkasan', 'body' => 'isi tulisan',
            'event_date' => 'tanggal kegiatan', 'published_at' => 'waktu terbit', 'cover' => 'foto sampul',
        ]);

        $keptPhotos = $post->exists ? $post->photos()->whereNotIn('id', $data['remove_photos'] ?? [])->count() : 0;
        if ($keptPhotos + count($data['photos'] ?? []) > Post::MAX_PHOTOS) {
            return back()->withInput()->withErrors(['photos' => 'Paling banyak '.Post::MAX_PHOTOS.' foto per tulisan. Hapus beberapa foto lama dulu.']);
        }

        $titleChanged = $post->exists && $post->title !== $data['title'];
        $post->fill([
            'title' => $data['title'],
            'category' => $data['category'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'],
            'event_date' => $data['event_date'] ?? null,
        ]);
        if ($canPublish) {
            $post->is_featured = $request->boolean('is_featured');
        }
        // Alamat tulisan ikut judul selama belum pernah terbit; setelah terbit dibiarkan agar tautan yang sudah dibagikan tidak rusak.
        if ($titleChanged && $post->published_at === null) {
            $post->slug = Post::uniqueSlug($data['title'], $post->id);
        }

        $action = $data['action'];
        $message = match ($action) {
            'draft' => 'Draf tersimpan.',
            'submit' => 'Tulisan diajukan. Editor akan meninjaunya sebelum tampil di website.',
            'publish', 'save' => null,
        };

        if ($action === 'draft' && $post->status !== PostStatus::Published) {
            // Penulis yang menyimpan ulang tulisan "perlu perbaikan" tetap melihat catatannya.
            $post->status = $post->status === PostStatus::Revision ? PostStatus::Revision : PostStatus::Draft;
        } elseif ($action === 'draft') {
            $post->status = PostStatus::Draft;
            $message = 'Tulisan ditarik dari website dan disimpan sebagai draf.';
        } elseif ($action === 'submit') {
            $post->status = PostStatus::Pending;
            $post->submitted_at = now();
        } elseif ($action === 'publish' || ($action === 'save' && $post->status === PostStatus::Published)) {
            $this->markPublished($post, $request, $data['published_at'] ?? null);
        }

        DB::transaction(function () use ($request, $post, $data) {
            $oldCover = $post->cover_path;
            if ($request->hasFile('cover')) {
                $post->cover_path = $this->images->store($request->file('cover'), 'posts', 1600, 900, 16 / 9, 0.4);
            } elseif ($request->boolean('remove_cover')) {
                $post->cover_path = null;
            }
            $post->save();
            if ($oldCover && $oldCover !== $post->cover_path) {
                $this->images->delete($oldCover);
            }

            foreach ($post->photos()->whereIn('id', $data['remove_photos'] ?? [])->get() as $photo) {
                $this->images->delete($photo->path);
                $photo->delete();
            }
            foreach ($data['captions'] ?? [] as $id => $caption) {
                $post->photos()->whereKey($id)->update(['caption' => $caption]);
            }
            $order = (int) $post->photos()->max('sort_order');
            foreach ($request->file('photos', []) as $file) {
                $post->photos()->create([
                    'path' => $this->images->store($file, 'posts', 1600, 1600),
                    'sort_order' => ++$order,
                ]);
            }
        });

        $label = match (true) {
            $created && $action === 'submit' => ['post_submitted', 'Menulis dan mengajukan'],
            $created => ['post_created', 'Menulis'],
            $action === 'submit' => ['post_submitted', 'Mengajukan'],
            $action === 'publish' => ['post_published', 'Menerbitkan'],
            default => ['post_updated', 'Mengubah'],
        };
        ActivityLog::record($label[0], "{$label[1]} \"{$post->title}\"", $post);

        $message ??= $post->isScheduled()
            ? 'Tulisan dijadwalkan terbit '.$post->published_at->translatedFormat('d F Y, H.i').'.'
            : ($post->isLive() ? 'Tulisan tersimpan dan tampil di website.' : 'Tulisan tersimpan.');

        return redirect()->route('admin.posts.edit', $post)->with('success', $message);
    }

    private function markPublished(Post $post, Request $request, ?string $publishAt = null): void
    {
        $post->status = PostStatus::Published;
        $post->published_at = $publishAt ? Carbon::parse($publishAt, config('app.timezone')) : ($post->published_at ?? now());
        $post->review_note = null;
        $post->reviewer_id = $request->user()->id;
        $post->reviewed_at = now();
    }
}
