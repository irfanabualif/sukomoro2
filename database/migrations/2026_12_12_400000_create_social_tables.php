<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu baris per penyedia (saat ini hanya 'meta'). Semua rahasia disimpan terenkripsi.
        Schema::create('social_connections', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20)->unique();
            $table->string('app_id', 40)->nullable();
            $table->text('app_secret')->nullable();          // terenkripsi
            $table->string('page_id', 40)->nullable();
            $table->string('page_name', 150)->nullable();
            $table->text('page_token')->nullable();          // terenkripsi
            $table->string('ig_user_id', 40)->nullable();
            $table->string('ig_username', 100)->nullable();
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('social_posts', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 20);                  // instagram | facebook
            $table->string('external_id', 80);
            $table->string('permalink', 500)->nullable();
            $table->text('caption')->nullable();
            $table->string('media_type', 30)->nullable();     // IMAGE | VIDEO | CAROUSEL_ALBUM | STATUS | LINK
            $table->json('images')->nullable();              // path foto yang disalin ke disk public
            $table->timestamp('posted_at')->nullable()->index();
            $table->string('status', 20)->default('pending')->index(); // pending | approved | hidden
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['platform', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_posts');
        Schema::dropIfExists('social_connections');
    }
};
