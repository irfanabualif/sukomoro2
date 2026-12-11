<?php

namespace App\Console\Commands;

use App\Models\SocialConnection;
use App\Services\Social\SocialSync;
use Illuminate\Console\Command;
use Throwable;

class SyncSocialPosts extends Command
{
    protected $signature = 'sosmed:sinkron';

    protected $description = 'Ambil postingan terbaru Instagram & Facebook sekolah ke antrean Media Sosial';

    public function handle(SocialSync $sync): int
    {
        $connection = SocialConnection::meta();
        if (! $connection->exists || ! $connection->isConnected()) {
            $this->info('Akun Meta belum disambungkan; dilewati.');

            return self::SUCCESS;
        }

        try {
            $result = $sync->run($connection);
            $this->info("Selesai: {$result['new']} postingan baru, {$result['updated']} diperbarui.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
