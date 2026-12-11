<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Statistik pengunjung milik sendiri, tanpa cookie dan tanpa menyimpan IP:
     * pengunjung dikenali dengan sidik acak harian yang tidak bisa dibalik.
     */
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->timestamp('created_at')->useCurrent();
            $table->string('path', 255);
            $table->string('title', 180)->nullable();
            $table->string('subject_type', 20)->nullable();   // post | page | album
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->char('visitor', 16);
            $table->string('source', 30);                      // langsung | google | facebook | ...
            $table->string('referrer_host', 120)->nullable();
            $table->string('device', 10);                      // hp | tablet | komputer
            $table->index(['day', 'visitor']);
            $table->index(['day', 'path']);
            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });

        Schema::create('click_events', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->timestamp('created_at')->useCurrent();
            $table->string('kind', 12);                        // keluar | unduhan | telepon | whatsapp | email | tombol
            $table->string('label', 150)->nullable();
            $table->string('target', 255);
            $table->string('page', 255);
            $table->char('visitor', 16);
            $table->index(['day', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('click_events');
        Schema::dropIfExists('page_views');
    }
};
