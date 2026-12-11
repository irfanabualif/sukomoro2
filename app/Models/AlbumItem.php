<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlbumItem extends Model
{
    public const TYPE_PHOTO = 'photo';
    public const TYPE_VIDEO = 'video';

    protected $fillable = ['type', 'path', 'video_id', 'caption', 'width', 'height', 'sort_order'];

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function isVideo(): bool
    {
        return $this->type === self::TYPE_VIDEO;
    }

    public function src(): ?string
    {
        return $this->isVideo() ? null : media_url($this->path);
    }

    public function thumbnail(): ?string
    {
        return $this->isVideo() ? 'https://i.ytimg.com/vi/'.$this->video_id.'/hqdefault.jpg' : media_url($this->path);
    }

    public function embedUrl(): ?string
    {
        return $this->isVideo() ? 'https://www.youtube-nocookie.com/embed/'.$this->video_id.'?autoplay=1&rel=0' : null;
    }

    /** Data ringkas untuk galeri publik dan lightbox. */
    public function toMedia(): array
    {
        return [
            'type' => $this->type,
            'src' => $this->src(),
            'thumb' => $this->thumbnail(),
            'embed' => $this->embedUrl(),
            'caption' => $this->caption,
            'ratio' => $this->width && $this->height ? round($this->width / $this->height, 3) : ($this->isVideo() ? 1.778 : null),
        ];
    }

    /** Mengambil ID video dari tautan YouTube (watch, youtu.be, shorts, embed, live). */
    public static function youtubeId(?string $url): ?string
    {
        $url = trim((string) $url);
        if (preg_match('~^(?:https?://)?(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~', $url, $m)) {
            return $m[1];
        }

        return null;
    }
}
