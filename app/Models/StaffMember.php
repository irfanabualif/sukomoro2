<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffMember extends Model
{
    public const TYPE_TEACHER = 'teacher';
    public const TYPE_STAFF = 'staff';

    protected $fillable = [
        'name', 'type', 'employment_status', 'nip', 'show_nip', 'subjects', 'position',
        'education', 'photo_path', 'sort_order', 'is_visible',
    ];

    protected function casts(): array
    {
        return ['show_nip' => 'boolean', 'is_visible' => 'boolean'];
    }

    public function positions(): HasMany
    {
        return $this->hasMany(OrgPosition::class)->orderBy('sort_order');
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true)->orderBy('sort_order')->orderBy('name');
    }

    public function scopeTeachers(Builder $query): void
    {
        $query->where('type', self::TYPE_TEACHER);
    }

    public function scopeAdministrative(Builder $query): void
    {
        $query->where('type', self::TYPE_STAFF);
    }

    /** Nama tanpa gelar, untuk inisial dan sapaan. */
    public function plainName(): string
    {
        return trim(preg_replace('/,.*$/', '', $this->name));
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', $this->plainName()))
            ->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');
    }

    /** Keterangan utama di kartu: mata pelajaran untuk guru, jabatan untuk tendik. */
    public function headline(): ?string
    {
        return $this->type === self::TYPE_TEACHER ? $this->subjects : $this->position;
    }

    public function publicNip(): ?string
    {
        return $this->show_nip && setting('display.show_nip', false) ? $this->nip : null;
    }
}
