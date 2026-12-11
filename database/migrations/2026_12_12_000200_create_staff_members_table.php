<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 20)->index();              // teacher | staff
            $table->string('employment_status', 20)->nullable(); // PNS | PPPK | PTT | Honorer
            $table->string('nip', 30)->nullable();
            $table->boolean('show_nip')->default(false);
            $table->string('subjects', 190)->nullable();      // mata pelajaran (guru)
            $table->string('position', 120)->nullable();      // jabatan utama (tendik)
            $table->string('education', 120)->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0)->index();
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('org_positions', function (Blueprint $table) {
            $table->id();
            $table->string('group', 30)->index();             // leadership | committee | vice | administration | homeroom | counselor
            $table->string('title', 120);
            $table->foreignId('staff_member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('person_name', 150)->nullable();   // untuk orang di luar daftar pegawai (misal Komite)
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_positions');
        Schema::dropIfExists('staff_members');
    }
};
