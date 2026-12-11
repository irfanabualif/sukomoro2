<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'description', 'subject_type', 'subject_id', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** Catat satu aktivitas. Jangan pernah memasukkan password atau token ke $description. */
    public static function record(string $action, string $description, ?Model $subject = null, ?User $user = null): self
    {
        $request = request();

        return static::create([
            'user_id' => $user?->getKey() ?? auth()->id(),
            'action' => $action,
            'description' => Str::limit($description, 250),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'ip_address' => $request?->ip(),
            'user_agent' => Str::limit((string) $request?->userAgent(), 250, ''),
        ]);
    }

    /** Label singkat untuk tampilan. */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'login' => 'Login',
            'login_failed' => 'Login gagal',
            'login_locked' => 'Login diblokir sementara',
            'login_inactive' => 'Login ditolak (akun nonaktif)',
            'logout' => 'Logout',
            'password_changed' => 'Ganti password',
            '2fa_enabled' => '2FA diaktifkan',
            '2fa_disabled' => '2FA dimatikan',
            '2fa_failed' => 'Kode 2FA salah',
            '2fa_recovery_regenerated' => 'Kode cadangan dibuat ulang',
            '2fa_reset' => '2FA direset',
            'user_created' => 'Pengguna dibuat',
            'user_updated' => 'Pengguna diubah',
            'user_deleted' => 'Pengguna dihapus',
            default => Str::headline($this->action),
        };
    }

    public function isWarning(): bool
    {
        return in_array($this->action, ['login_failed', 'login_locked', 'login_inactive', '2fa_failed', '2fa_disabled', '2fa_reset', 'user_deleted'], true);
    }
}
