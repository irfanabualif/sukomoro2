<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('cari'));
        $role = $request->query('peran');

        $users = User::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when(Role::tryFrom((string) $role), fn ($q, $r) => $q->where('role', $r))
            ->orderByDesc('is_active')->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'role'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => Role::Contributor, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => $data['is_active'],
            'password' => $data['password'],
        ]);

        ActivityLog::record('user_created', "Menambah pengguna {$user->name} ({$user->role->label()})", $user);

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna {$user->name} berhasil ditambahkan. Berikan email dan password awalnya secara langsung, bukan lewat grup.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        $newRole = Role::from($data['role']);

        // Super Admin aktif terakhir tidak boleh diturunkan atau dinonaktifkan.
        if ($user->isLastActiveSuperAdmin() && ($newRole !== Role::SuperAdmin || ! $data['is_active'])) {
            return back()->withInput()->with('error', 'Ini satu-satunya Super Admin aktif. Tambahkan Super Admin lain dulu sebelum mengubah peran atau menonaktifkannya.');
        }

        if ($user->is($request->user()) && ! $data['is_active']) {
            return back()->withInput()->with('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $newRole,
            'is_active' => $data['is_active'],
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $changes = collect(array_keys($user->getDirty()))
            ->map(fn ($f) => ['name' => 'nama', 'email' => 'email', 'role' => 'peran', 'is_active' => 'status', 'password' => 'password'][$f] ?? $f)
            ->implode(', ');
        $user->save();

        if ($changes !== '') {
            ActivityLog::record('user_updated', "Mengubah {$changes} untuk {$user->name}", $user);
        }

        return redirect()->route('admin.users.index')->with('success', "Data {$user->name} tersimpan.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }
        if ($user->isLastActiveSuperAdmin()) {
            return back()->with('error', 'Super Admin aktif terakhir tidak bisa dihapus.');
        }

        $name = $user->name;
        ActivityLog::record('user_deleted', "Menghapus pengguna {$name} ({$user->email})", $user);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', "Pengguna {$name} dihapus.");
    }

    public function resetTwoFactor(User $user): RedirectResponse
    {
        $user->resetTwoFactor();
        ActivityLog::record('2fa_reset', "Mereset verifikasi dua langkah milik {$user->name}", $user);

        $note = $user->role->requiresTwoFactor() ? ' Ia akan diminta mengaktifkannya lagi saat login berikutnya.' : '';

        return back()->with('success', "Verifikasi dua langkah {$user->name} sudah direset.{$note}");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $user = null): array
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', new Enum(Role::class)],
            'is_active' => ['nullable', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults(), 'confirmed'],
        ], [], [
            'name' => 'nama',
            'role' => 'peran',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
