<?php

namespace App\Enums;

enum PostStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Revision = 'revision';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Pending => 'Menunggu tinjauan',
            self::Revision => 'Perlu perbaikan',
            self::Published => 'Terbit',
        };
    }

    /** Kelas warna badge di dashboard. */
    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'bg-[#E9EDF3] text-muted',
            self::Pending => 'bg-gold-50 text-gold-700',
            self::Revision => 'bg-[#FFF1E6] text-[#A14A00]',
            self::Published => 'bg-emerald-50 text-emerald-700',
        };
    }
}
