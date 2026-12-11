<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Editor = 'editor';
    case Contributor = 'contributor';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Editor => 'Editor',
            self::Contributor => 'Kontributor',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Akses penuh, termasuk pengguna dan pengaturan lanjutan.',
            self::Editor => 'Mengelola semua konten dan menyetujui tulisan kontributor serta postingan media sosial.',
            self::Contributor => 'Menulis kegiatan dan mengunggah galeri sebagai draf; terbit setelah disetujui Editor.',
        };
    }

    /** Peran yang wajib memakai verifikasi dua langkah. */
    public function requiresTwoFactor(): bool
    {
        return $this !== self::Contributor;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
