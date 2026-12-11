<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialConnection extends Model
{
    protected $fillable = ['provider', 'app_id', 'app_secret', 'page_id', 'page_name', 'page_token', 'ig_user_id', 'ig_username',
        'connected_by', 'connected_at', 'last_synced_at', 'last_error'];

    /** Rahasia tidak pernah ikut keluar saat model diubah ke array/JSON. */
    protected $hidden = ['app_secret', 'page_token'];

    protected function casts(): array
    {
        return [
            'app_secret' => 'encrypted',
            'page_token' => 'encrypted',
            'connected_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public static function meta(): self
    {
        return static::firstOrNew(['provider' => 'meta']);
    }

    public function connectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }

    public function hasApp(): bool
    {
        return filled($this->app_id) && filled($this->app_secret);
    }

    public function isConnected(): bool
    {
        return filled($this->page_id) && filled($this->page_token);
    }

    public function disconnect(): void
    {
        $this->fill(['page_id' => null, 'page_name' => null, 'page_token' => null, 'ig_user_id' => null, 'ig_username' => null,
            'connected_by' => null, 'connected_at' => null, 'last_error' => null])->save();
    }
}
