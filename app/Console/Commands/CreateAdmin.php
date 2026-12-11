<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    protected $signature = 'sekolah:buat-admin';

    protected $description = 'Membuat akun Super Admin (dijalankan dari Terminal cPanel)';

    public function handle(): int
    {
        $this->info('Membuat akun Super Admin baru.');

        $name = text('Nama lengkap', required: true);
        $email = Str::lower(trim(text('Email', required: true)));
        $pass = password('Password (min. 10 karakter, huruf besar, huruf kecil, angka)', required: true);
        $confirm = password('Ulangi password', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $pass, 'password_confirmation' => $confirm],
            [
                'name' => ['required', 'max:120'],
                'email' => ['required', 'email', 'unique:users,email'],
                'password' => [Password::defaults(), 'confirmed'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $pass,
            'role' => Role::SuperAdmin,
            'is_active' => true,
        ]);

        ActivityLog::record('user_created', "Super Admin {$user->name} dibuat lewat Terminal", $user, $user);

        $this->info("Super Admin {$user->email} berhasil dibuat.");
        $this->line('Login di '.route('login').' lalu aktifkan verifikasi dua langkah.');

        return self::SUCCESS;
    }
}
