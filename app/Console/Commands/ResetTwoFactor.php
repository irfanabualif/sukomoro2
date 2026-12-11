<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ResetTwoFactor extends Command
{
    protected $signature = 'sekolah:reset-2fa {email : Email pengguna}';

    protected $description = 'Mereset verifikasi dua langkah pengguna yang kehilangan HP (dijalankan dari Terminal cPanel)';

    public function handle(): int
    {
        $user = User::where('email', Str::lower($this->argument('email')))->first();

        if (! $user) {
            $this->error('Pengguna dengan email itu tidak ditemukan.');

            return self::FAILURE;
        }

        $user->resetTwoFactor();
        ActivityLog::record('2fa_reset', "2FA milik {$user->name} direset lewat Terminal", $user, $user);

        $this->info("Verifikasi dua langkah {$user->email} sudah direset. Ia akan diminta mengaktifkannya lagi saat login.");

        return self::SUCCESS;
    }
}
