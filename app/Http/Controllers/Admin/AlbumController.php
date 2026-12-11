<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Album;
use App\Models\AlbumItem;
use App\Support\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlbumController extends Controller
{
    public function __construct(private ImageStore $images) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $canPublish = $user->can('manage-content');
        $status = PostStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('cari'));

        $base = Album::query()->when(! $canPublish, fn ($q) => $q->where('author_id', $user->id));
        $counts = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $albums = (clone $base)
            ->with(['author', 'coverItem', 'items' => fn ($q) => $q->limit(1)])
            ->withCount(['items as photos_count' => fn ($q) => $q->where('type', 'photo'), 'items as videos_count' => fn ($q) => $q->where('type', 'video')])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest('updated_at')
            ->paginate(24)->withQueryString();

        return view('admin.albums.index', compact('albums', 'status', 'search', 'counts', 'canPublish'));
    }

    public function create(): View
    {
        return view('admin.albums.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateDetails($request);

        $album = new Album($data);
        $album->author_id = $request->user()->id;
        $album->status = PostStatus::Draft;
        $album->save();
        ActivityLog::record('album_created', "Membuat album \"{$album->title}\"", $album);

        return redirect()->route('admin.albums.edit', $album)->with('success', 'Album dibuat. Sekarang tambahkan foto atau video.');
    }

    public function edit(Album $album): View
    {
        Gate::authorize('update', $album);
        $album->load('items', 'author', 'reviewer');

        return view('admin.albums.edit', compact('album'));
    }

    public function update(Request $request, Album $album): RedirectResponse
    {
        Gate::authorize('update', $album);
        $user = $request->user();
        $canPublish = $user->can('manage-content');

        $details = $this->validateDetails($request);
        $data = $request->validate([
            'action' => ['required', Rule::in($canPublish ? ['draft', 'publish', 'save'] : ['draft', 'submit'])],
            'published_at' => ['nullable', 'date'],
            'order' => ['nullable', 'array'],
            'order.*' => ['integer'],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:200'],
            'remove' => ['nullable', 'array'],
            'remove.*' => ['integer'],
            'cover_item_id' => ['nullable', 'integer'],
            'new_videos' => ['nullable', 'array', 'max:20'],
            'new_videos.*' => ['nullable', 'string', 'max:255'],
        ], ['action.in' => 'Aksi ini tidak tersedia untuk peran Anda.']);

        // Tautan video yang tidak dikenali ditolak satu per satu dengan pesan jelas.
        $videoIds = [];
        foreach ($data['new_videos'] ?? [] as $i => $url) {
            if (blank($url)) {
                continue;
            }
            $id = AlbumItem::youtubeId($url);
            if (! $id) {
                return back()->withInput()->withErrors(["new_videos.$i" => 'Tautan ini bukan video YouTube. Salin tautan dari tombol Bagikan di YouTube.']);
            }
            $videoIds[] = $id;
        }
        $remaining = $album->items()->whereNotIn('id', $data['remove'] ?? [])->count() + count($videoIds);
        if (in_array($data['action'], ['submit', 'publish'], true) && $remaining === 0) {
            return back()->withInput()->withErrors(['items' => 'Album masih kosong. Tambahkan minimal satu foto atau video.']);
        }

        DB::transaction(function () use ($album, $data, $details, $videoIds) {
            $album->fill($details);
            if ($album->isDirty('title') && $album->published_at === null) {
                $album->slug = Album::uniqueSlug($album->title, $album->id);
            }

            $removed = $album->items()->whereIn('id', $data['remove'] ?? [])->get();
            foreach ($removed as $item) {
                $this->images->delete($item->path);
                $item->delete();
            }
            foreach ($data['captions'] ?? [] as $id => $caption) {
                $album->items()->whereKey($id)->update(['caption' => $caption]);
            }
            foreach (array_values($data['order'] ?? []) as $position => $id) {
                $album->items()->whereKey($id)->update(['sort_order' => $position + 1]);
            }
            $next = (int) $album->items()->max('sort_order');
            foreach ($videoIds as $id) {
                $album->items()->create(['type' => AlbumItem::TYPE_VIDEO, 'video_id' => $id, 'sort_order' => ++$next]);
            }

            $cover = $data['cover_item_id'] ?? null;
            $album->cover_item_id = $cover && $album->items()->whereKey($cover)->exists() ? $cover : null;
            $album->save();
        });

        $message = $album->applyAction($data['action'], $user, $data['published_at'] ?? null);
        $album->save();

        ActivityLog::record(match ($data['action']) {
            'submit' => 'album_submitted',
            'publish' => 'album_published',
            default => 'album_updated',
        }, match ($data['action']) {
            'submit' => 'Mengajukan album',
            'publish' => 'Menerbitkan album',
            default => 'Mengubah album',
        }." \"{$album->title}\"", $album);

        return redirect()->route('admin.albums.edit', $album)->with('success', $message ?? $album->statusMessage());
    }

    /** Menerima satu foto per permintaan (foto sudah diperkecil di browser), membalas JSON untuk daftar unggahan. */
    public function upload(Request $request, Album $album): JsonResponse
    {
        Gate::authorize('update', $album);

        $request->validate(['photo' => ['required', ...array_slice(ImageStore::rules(), 1)]], [
            'photo.image' => 'Berkas ini bukan gambar.',
            'photo.max' => 'Foto melebihi '.ImageStore::maxLabel().'.',
        ]);
        if ($album->items()->count() >= Album::MAX_ITEMS) {
            return response()->json(['message' => 'Album sudah berisi '.Album::MAX_ITEMS.' item. Buat album baru untuk foto berikutnya.'], 422);
        }

        [$path, $width, $height] = $this->images->storeMeasured($request->file('photo'), 'albums/'.$album->id, 2000, 2000);
        $item = $album->items()->create([
            'type' => AlbumItem::TYPE_PHOTO,
            'path' => $path,
            'width' => $width,
            'height' => $height,
            'sort_order' => (int) $album->items()->max('sort_order') + 1,
        ]);
        $album->touch();

        return response()->json(['id' => $item->id, 'thumb' => $item->thumbnail(), 'type' => 'photo', 'caption' => ''], 201);
    }

    public function preview(Album $album): View
    {
        Gate::authorize('view', $album);

        return view('site.gallery.show', ['album' => $album->load('items', 'author'), 'others' => collect(), 'previewing' => true]);
    }

    public function publish(Request $request, Album $album): RedirectResponse
    {
        Gate::authorize('publish', $album);
        if ($album->items()->doesntExist()) {
            return back()->with('error', 'Album masih kosong, belum bisa diterbitkan.');
        }

        $album->markPublished($request->user());
        $album->save();
        ActivityLog::record('album_published', "Menerbitkan album \"{$album->title}\"", $album);

        return redirect()->route('admin.albums.index', ['status' => 'pending'])->with('success', "Album \"{$album->title}\" sudah terbit di website.");
    }

    public function returnForRevision(Request $request, Album $album): RedirectResponse
    {
        Gate::authorize('publish', $album);
        $note = $request->validate(['review_note' => ['required', 'string', 'max:1000']], [
            'review_note.required' => 'Tulis catatan agar pengunggah tahu apa yang perlu diperbaiki.',
        ])['review_note'];

        $album->returnForRevision($request->user(), $note);
        $album->save();
        ActivityLog::record('album_returned', "Mengembalikan album \"{$album->title}\" untuk diperbaiki", $album);

        return redirect()->route('admin.albums.index', ['status' => 'pending'])->with('success', "Album \"{$album->title}\" dikembalikan dengan catatan.");
    }

    public function unpublish(Album $album): RedirectResponse
    {
        Gate::authorize('publish', $album);
        $album->status = PostStatus::Draft;
        $album->save();
        ActivityLog::record('album_unpublished', "Menarik album \"{$album->title}\" dari website", $album);

        return back()->with('success', "Album \"{$album->title}\" ditarik dari website.");
    }

    public function destroy(Album $album): RedirectResponse
    {
        Gate::authorize('delete', $album);
        $title = $album->title;
        $album->items->each(fn (AlbumItem $item) => $this->images->delete($item->path));
        ActivityLog::record('album_deleted', "Menghapus album \"{$title}\"", $album);
        $album->delete();

        return redirect()->route('admin.albums.index')->with('success', "Album \"{$title}\" dihapus beserta isinya.");
    }

    /** @return array<string, mixed> */
    private function validateDetails(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'event_date' => ['nullable', 'date', 'before_or_equal:'.now()->addYear()->toDateString()],
        ], [], ['title' => 'judul album', 'description' => 'keterangan', 'event_date' => 'tanggal kegiatan']);
    }
}
