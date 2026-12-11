<?php

use App\Models\StaffMember;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Jenis kelamin dipakai untuk ilustrasi foto bawaan (berpeci / berjilbab) bila foto belum diunggah.
    public function up(): void
    {
        Schema::table('staff_members', function (Blueprint $table) {
            $table->char('gender', 1)->nullable()->after('name'); // L | P
        });

        foreach (DB::table('staff_members')->get(['id', 'name', 'nip']) as $row) {
            DB::table('staff_members')->where('id', $row->id)->update(['gender' => StaffMember::guessGender($row->name, $row->nip)]);
        }
    }

    public function down(): void
    {
        Schema::table('staff_members', fn (Blueprint $table) => $table->dropColumn('gender'));
    }
};
