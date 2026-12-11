<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SocialPost extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const HIDDEN = 'hidden';

    protected $fillable = ['platform', 'external_id', 'permalink', 'caption', 'media_type', 'images', 'posted_at', 'status'];

    protected function casts(): array
    {
        return ['images' => 'array', 'posted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    /** Postingan baru langsung tampil di website, kecuali dimatikan Editor. */
    public static function autoPublish(): bool
    {
        return (bool) setting('social_feed.auto_publish', true);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', self::APPROVED)->orderByDesc('posted_at');
    }

    public function platformLabel(): string
    {
        return $this->platform === 'instagram' ? 'Instagram' : 'Facebook';
    }

    public function cover(): ?string
    {
        return media_url($this->images[0] ?? null);
    }

    public function isVideo(): bool
    {
        return in_array($this->media_type, ['VIDEO', 'REELS'], true);
    }

    /** Keterangan pendek tanpa deretan tagar di akhir. */
    public function excerpt(int $limit = 140): string
    {
        $text = trim(preg_replace('/(\s*#[\pL\pN_]+)+\s*$/u', '', (string) $this->caption));

        return Str::limit(preg_replace('/\s+/', ' ', $text), $limit);
    }

    /** Hanya tautan resmi Instagram/Facebook yang boleh dipakai sebagai link keluar. */
    public function safePermalink(): ?string
    {
        $url = (string) $this->permalink;

        return preg_match('#^https://(www\.)?(instagram\.com|facebook\.com|m\.facebook\.com|fb\.watch)/#', $url) ? $url : null;
    }
}
