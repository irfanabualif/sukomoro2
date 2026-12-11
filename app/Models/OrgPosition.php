<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrgPosition extends Model
{
    public const GROUPS = [
        'leadership' => 'Pimpinan',
        'committee' => 'Komite Sekolah',
        'vice' => 'Kepala Urusan',
        'administration' => 'Tata Usaha',
        'homeroom' => 'Wali Kelas',
        'counselor' => 'Guru Pembimbing',
    ];

    protected $fillable = ['group', 'title', 'staff_member_id', 'person_name', 'sort_order'];

    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class);
    }

    public function holderName(): string
    {
        return $this->staffMember?->name ?? (string) $this->person_name;
    }
}
