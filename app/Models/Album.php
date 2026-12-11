<?php

namespace App\Models;

use App\Models\Concerns\HasReviewWorkflow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Album extends Model
{
    use HasReviewWorkflow;

    /** Batas isi satu album agar halaman tetap ringan. */
    public const MAX_ITEMS = 150;

    protected $fillable = ['title', 'description', 'event_date'];

    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(function (Album $album) {
            $album->slug ??= static::uniqueSlug($album->title);
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(AlbumItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function photos(): HasMany
    {
        return $this->items()->where('type', AlbumItem::TYPE_PHOTO);
    }

    public function coverItem(): BelongsTo
    {
        return $this->belongsTo(AlbumItem::class, 'cover_item_id');
    }

    /** Sampul pilihan, atau foto pertama, atau gambar video pertama. */
    public function coverUrl(): ?string
    {
        $item = $this->coverItem ?? $this->items->firstWhere('type', AlbumItem::TYPE_PHOTO) ?? $this->items->first();

        return $item?->thumbnail();
    }

    public function url(): string
    {
        return route('gallery.show', $this->slug);
    }

    public function displayDate(): ?\Illuminate\Support\Carbon
    {
        return $this->event_date ?? $this->published_at;
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title), 150, '') ?: 'album';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
