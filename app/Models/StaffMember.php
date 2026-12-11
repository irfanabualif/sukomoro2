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
        'name', 'gender', 'type', 'employment_status', 'nip', 'show_nip', 'subjects', 'position',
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

    public const MALE = 'L';
    public const FEMALE = 'P';

    /** Nama depan yang umum dipakai perempuan, untuk menebak bila NIP tidak ada. */
    private const FEMALE_NAMES = ['siti', 'sri', 'dewi', 'nur', 'nurul', 'ani', 'anik', 'endang', 'yuni', 'rina', 'rini', 'ratna', 'ika', 'eka', 'dian', 'dessy', 'desi', 'lia', 'nina', 'umi', 'ummi', 'fitri', 'fitria', 'putri', 'indah', 'tutik', 'titik', 'yuli', 'wulan', 'lestari', 'susanti', 'suryani', 'wahyuni', 'hartini', 'puji', 'retno', 'kartini', 'maria', 'anisa', 'annisa', 'aisyah', 'fatimah', 'khoirun', 'amalia', 'anggun', 'rachma', 'rahma', 'rahmawati', 'bibit', 'tri', 'novi', 'nova', 'evi', 'ernawati', 'heni', 'eni', 'emi', 'mila', 'rosa', 'ayu', 'diah', 'dyah', 'listya', 'purwantini', 'siswiyati'];

    /** L/P dari digit ke-15 NIP 18 digit; tanpa NIP, ditebak dari nama (bisa diubah di dashboard). */
    public static function guessGender(?string $name, ?string $nip): string
    {
        $nip = preg_replace('/\D/', '', (string) $nip);
        if (strlen($nip) === 18 && in_array($nip[14], ['1', '2'], true)) {
            return $nip[14] === '2' ? self::FEMALE : self::MALE;
        }
        $first = mb_strtolower((string) preg_split('/[\s,.]+/', trim((string) $name))[0]);
        $last = mb_strtolower(trim(preg_replace('/,.*$/', '', (string) $name)));

        return in_array($first, self::FEMALE_NAMES, true) || preg_match('/(wati|yati|tini|ningsih|ningrum|sari)$/u', $last) ? self::FEMALE : self::MALE;
    }

    public function isFemale(): bool
    {
        return ($this->gender ?: self::guessGender($this->name, $this->nip)) === self::FEMALE;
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
