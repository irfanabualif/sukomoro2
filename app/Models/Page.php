<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Page extends Model
{
    /** Alamat yang sudah dipakai website atau sistem; tidak boleh jadi alamat halaman. */
    public const RESERVED = ['admin', 'login', 'logout', 'up', 'storage', 'build', 'kegiatan', 'galeri', 'profil', 'guru-dan-karyawan',
        'kebijakan-privasi', 'syarat-layanan', 'sitemap', 'sitemap.xml', 'robots', 'robots.txt', 'favicon', 'images', 'user', 'two-factor-challenge'];

    protected $fillable = ['title', 'slug', 'label', 'summary', 'blocks'];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'published_at' => 'datetime'];
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function url(): string
    {
        return url('/'.$this->slug);
    }

    public static function slugFrom(string $text, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($text), 70, '') ?: 'halaman';
        if (in_array($base, self::RESERVED, true)) {
            $base .= '-sekolah';
        }
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
