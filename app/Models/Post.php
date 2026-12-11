<?php

namespace App\Models;

use App\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Post extends Model
{
    public const DEFAULT_CATEGORIES = ['Kegiatan', 'Berita', 'Pengumuman', 'Prestasi'];

    public const MAX_PHOTOS = 12;

    protected $fillable = ['title', 'category', 'excerpt', 'body', 'event_date', 'is_featured', 'published_at'];

    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'event_date' => 'date',
            'published_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Post $post) {
            $post->slug ??= static::uniqueSlug($post->title);
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PostPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Tulisan yang sudah terbit dan waktunya sudah tiba (yang dijadwalkan belum tampil). */
    public function scopePublic(Builder $query): void
    {
        $query->where('status', PostStatus::Published)->where('published_at', '<=', now());
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function isLive(): bool
    {
        return $this->status === PostStatus::Published && $this->published_at?->lte(now());
    }

    public function isScheduled(): bool
    {
        return $this->status === PostStatus::Published && $this->published_at?->isFuture();
    }

    public function url(): string
    {
        return route('news.show', $this->slug);
    }

    /** Sampul, atau foto kegiatan pertama jika sampul tidak diisi. */
    public function coverPath(): ?string
    {
        return $this->cover_path ?? $this->photos->first()?->path;
    }

    public function bodyHtml(): string
    {
        // HTML mentah dari penulis dibuang; tautan javascript: dan sejenisnya ditolak.
        return Str::markdown($this->body ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 10,
        ]);
    }

    public function summary(int $limit = 160): string
    {
        if (filled($this->excerpt)) {
            return $this->excerpt;
        }

        $plain = preg_replace('/\s+/', ' ', strip_tags(Str::markdown($this->body ?? '', ['html_input' => 'strip'])));

        return Str::limit(trim(html_entity_decode($plain, ENT_QUOTES)), $limit);
    }

    /** Perkiraan lama baca, minimal 1 menit. */
    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->body ?? '')) / 200));
    }

    /** Tanggal yang ditampilkan: tanggal kegiatan, atau tanggal terbit. */
    public function displayDate(): ?\Illuminate\Support\Carbon
    {
        return $this->event_date ?? $this->published_at;
    }

    public static function categories(): array
    {
        $list = setting('post_categories');

        return is_array($list) && $list !== [] ? array_values($list) : self::DEFAULT_CATEGORIES;
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title), 180, '') ?: 'tulisan';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
