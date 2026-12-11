<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tulisan lama ditulis Markdown; tulisan baru dari editor berupa HTML yang sudah dibersihkan.
        Schema::table('posts', function (Blueprint $table) {
            $table->string('body_format', 10)->default('html')->after('body');
        });
        DB::table('posts')->update(['body_format' => 'markdown']);
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('body_format'));
    }
};
