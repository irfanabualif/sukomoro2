<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Postingan media sosial kini langsung tayang; antrean yang tersisa ikut ditampilkan.
    public function up(): void
    {
        DB::table('social_posts')->where('status', 'pending')->update(['status' => 'approved', 'reviewed_at' => now()]);
    }

    public function down(): void {}
};
