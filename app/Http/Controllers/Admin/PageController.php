<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Album;
use App\Models\Page;
use App\Support\ImageStore;
use App\Support\PageBlocks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(private ImageStore $images) {}

    public function index(): View
    {
        return view('admin.pages.index', ['pages' => Page::with('editor')->orderBy('title')->get()]);
    }

    public function create(): View
    {
        return $this->form(new Page(['blocks' => [['id' => Str::lower(Str::random(10)), 'type' => 'text', 'data' => PageBlocks::blank('text')]]]));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Page);
    }

    public function edit(Page $page): View
    {
        return $this->form($page);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        return $this->save($request, $page);
    }

    public function destroy(Page $page): RedirectResponse
    {
        foreach (PageBlocks::paths($page->blocks ?? []) as $path) {
            $this->deleteFile($path);
        }
        ActivityLog::record('page_deleted', "Menghapus halaman \"{$page->title}\"", $page);
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', "Halaman \"{$page->title}\" dihapus. Jika ada di menu, hapus juga dari Pengaturan > Menu.");
    }

    public function preview(Page $page): View
    {
        return view('site.page', ['page' => $page, 'previewing' => true]);
    }

    /** Unggah satu gambar atau berkas untuk blok; membalas JSON berisi path yang disimpan di blok. */
    public function upload(Request $request): JsonResponse
    {
        $kind = $request->validate(['kind' => ['required', Rule::in(['image', 'file'])]])['kind'];

        if ($kind === 'image') {
            $request->validate(['file' => ['required', ...array_slice(ImageStore::rules(), 1)]], ['file.image' => 'Berkas ini bukan gambar.']);
            [$path, $w, $h] = $this->images->storeMeasured($request->file('file'), 'pages/images', 2000, 2000);

            return response()->json(['path' => $path, 'url' => media_url($path), 'width' => $w, 'height' => $h], 201);
        }

        $request->validate(['file' => ['required', 'file', 'max:'.ImageStore::maxKilobytes(), 'mimes:'.implode(',', PageBlocks::FILE_TYPES)]], [
            'file.mimes' => 'Jenis berkas tidak diizinkan. Gunakan PDF, Word, Excel, PowerPoint, JPG, atau PNG.',
            'file.max' => 'Berkas melebihi '.ImageStore::maxLabel().'.',
        ]);
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $ext = in_array($ext, PageBlocks::FILE_TYPES, true) ? $ext : $file->guessExtension();
        $name = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 60, '') ?: 'berkas';
        $path = $file->storeAs('pages/files/'.Str::lower(Str::ulid()), $name.'.'.$ext, 'public');

        return response()->json([
            'path' => $path,
            'url' => media_url($path),
            'label' => Str::of(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))->replace(['_', '-'], ' ')->limit(150, '')->toString(),
            'size' => $file->getSize(),
        ], 201);
    }

    private function form(Page $page): View
    {
        return view('admin.pages.form', [
            'page' => $page,
            'types' => PageBlocks::TYPES,
            'blanks' => collect(PageBlocks::TYPES)->keys()->mapWithKeys(fn ($t) => [$t => PageBlocks::blank($t)])->all(),
            'albums' => Album::orderByDesc('created_at')->limit(100)->get(['id', 'title', 'status']),
        ]);
    }

    private function save(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn(Page::RESERVED), Rule::unique('pages', 'slug')->ignore($page->id)],
            'label' => ['nullable', 'string', 'max:60'],
            'summary' => ['nullable', 'string', 'max:300'],
            'blocks' => ['required', 'string', 'max:500000'],
            'action' => ['required', Rule::in(['draft', 'publish'])],
        ], [
            'slug.regex' => 'Alamat hanya boleh huruf kecil, angka, dan tanda hubung, misalnya spmb-2027.',
            'slug.not_in' => 'Alamat ini sudah dipakai website. Pilih alamat lain.',
            'slug.unique' => 'Alamat ini sudah dipakai halaman lain.',
        ], ['title' => 'judul', 'slug' => 'alamat', 'summary' => 'ringkasan']);

        $old = PageBlocks::paths($page->blocks ?? []);
        $page->fill([
            'title' => $data['title'],
            'slug' => ($data['slug'] ?? null) ?: Page::slugFrom($data['title'], $page->id),
            'label' => $data['label'] ?? null,
            'summary' => $data['summary'] ?? null,
            'blocks' => PageBlocks::clean($data['blocks']),
        ]);
        $page->status = $data['action'] === 'publish' ? 'published' : 'draft';
        $page->published_at ??= $page->status === 'published' ? now() : null;
        $page->updated_by = $request->user()->id;
        $created = ! $page->exists;
        $page->save();

        // Berkas yang tidak lagi dipakai blok mana pun dihapus.
        foreach (array_diff($old, PageBlocks::paths($page->blocks)) as $path) {
            $this->deleteFile($path);
        }

        ActivityLog::record($created ? 'page_created' : 'page_updated', ($created ? 'Membuat' : 'Mengubah')." halaman \"{$page->title}\"", $page);

        return redirect()->route('admin.pages.edit', $page)->with('success', $page->isPublished()
            ? 'Halaman tersimpan dan tampil di '.$page->url().'. Tambahkan ke menu di Pengaturan > Menu jika perlu.'
            : 'Draf tersimpan. Halaman belum tampil untuk umum.');
    }

    private function deleteFile(string $path): void
    {
        if (str_starts_with($path, 'pages/') && ! str_contains($path, '..')) {
            Storage::disk('public')->delete($path);
        }
    }
}
