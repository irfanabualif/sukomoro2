<?php

namespace App\Models\Concerns;

use App\Enums\PostStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Alur tinjauan bersama untuk konten buatan Kontributor (Kegiatan, Galeri):
 * draf → menunggu tinjauan → perlu perbaikan / terbit (bisa terjadwal).
 */
trait HasReviewWorkflow
{
    public function initializeHasReviewWorkflow(): void
    {
        $this->mergeCasts([
            'status' => PostStatus::class,
            'published_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ]);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /** Sudah terbit dan waktunya sudah tiba (yang terjadwal belum tampil). */
    public function scopePublic(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), PostStatus::Published)->where($this->qualifyColumn('published_at'), '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status === PostStatus::Published && $this->published_at?->lte(now());
    }

    public function isScheduled(): bool
    {
        return $this->status === PostStatus::Published && $this->published_at?->isFuture();
    }

    public function markPublished(User $reviewer, ?string $publishAt = null): void
    {
        $this->status = PostStatus::Published;
        $this->published_at = $publishAt ? Carbon::parse($publishAt, config('app.timezone')) : ($this->published_at ?? now());
        $this->review_note = null;
        $this->reviewer_id = $reviewer->id;
        $this->reviewed_at = now();
    }

    public function returnForRevision(User $reviewer, string $note): void
    {
        $this->status = PostStatus::Revision;
        $this->review_note = $note;
        $this->reviewer_id = $reviewer->id;
        $this->reviewed_at = now();
    }

    /**
     * Menerapkan tombol yang ditekan di formulir: draft | submit | publish | save.
     * Mengembalikan pesan khusus bila ada.
     */
    public function applyAction(string $action, User $user, ?string $publishAt = null): ?string
    {
        if ($action === 'draft' && $this->status === PostStatus::Published) {
            $this->status = PostStatus::Draft;

            return 'Ditarik dari website dan disimpan sebagai draf.';
        }
        if ($action === 'draft') {
            // Menyimpan ulang konten "perlu perbaikan" tetap menampilkan catatan Editor.
            $this->status = $this->status === PostStatus::Revision ? PostStatus::Revision : PostStatus::Draft;

            return 'Draf tersimpan.';
        }
        if ($action === 'submit') {
            $this->status = PostStatus::Pending;
            $this->submitted_at = now();

            return 'Diajukan. Editor akan meninjaunya sebelum tampil di website.';
        }
        if ($action === 'publish' || ($action === 'save' && $this->status === PostStatus::Published)) {
            $this->markPublished($user, $publishAt);
        }

        return null;
    }

    public function statusMessage(): string
    {
        return match (true) {
            $this->isScheduled() => 'Dijadwalkan terbit '.$this->published_at->translatedFormat('d F Y, H.i').'.',
            $this->isLive() => 'Tersimpan dan tampil di website.',
            default => 'Tersimpan.',
        };
    }
}
