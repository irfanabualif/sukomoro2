<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;

/**
 * Semua pengaturan situs dimuat sekali per request.
 * Pakai: app(SiteSettings::class)->get('identity.name') atau helper setting('identity.name').
 */
class SiteSettings
{
    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function all(): array
    {
        if ($this->values === null) {
            $this->values = Schema::hasTable('settings')
                ? Setting::query()->pluck('value', 'key')->map(fn ($v) => is_string($v) ? json_decode($v, true) ?? $v : $v)->all()
                : [];
        }

        return $this->values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->all(), $key, $default);
    }

    /** Muat ulang dari database pada akses berikutnya. */
    public function flush(): void
    {
        $this->values = null;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        $this->values = null;
    }
}
