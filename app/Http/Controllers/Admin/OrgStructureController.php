<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\OrgPosition;
use App\Models\StaffMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrgStructureController extends Controller
{
    public function edit(): View
    {
        $rows = OrgPosition::query()->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (OrgPosition $p) => [
                'key' => 'p'.$p->id,
                'id' => $p->id,
                'group' => $p->group,
                'title' => $p->title,
                'staff_member_id' => $p->staff_member_id ? (string) $p->staff_member_id : ($p->person_name ? 'other' : ''),
                'person_name' => (string) $p->person_name,
            ])->values();

        $people = StaffMember::query()->orderByRaw("case when type = 'teacher' then 0 else 1 end")->orderBy('sort_order')->get(['id', 'name', 'type']);

        return view('admin.staff.structure', compact('rows', 'people'));
    }

    public function update(Request $request): RedirectResponse
    {
        if (! $request->filled('editor_ready')) {
            return back()->with('error', 'Editor struktur belum termuat sempurna. Muat ulang halaman lalu coba lagi.');
        }

        $data = $request->validate([
            'positions' => ['array', 'max:80'],
            'positions.*.id' => ['nullable', 'integer'],
            'positions.*.group' => ['required', Rule::in(array_keys(OrgPosition::GROUPS))],
            'positions.*.title' => ['required', 'string', 'max:120'],
            'positions.*.staff_member_id' => ['nullable', 'string'],
            'positions.*.person_name' => ['nullable', 'string', 'max:150'],
        ], [
            'positions.*.title.required' => 'Nama jabatan wajib diisi.',
        ]);

        $validStaff = StaffMember::pluck('id')->map(fn ($id) => (string) $id)->all();
        $errors = [];
        foreach ($data['positions'] ?? [] as $key => $row) {
            $holder = $row['staff_member_id'] ?? '';
            if ($holder === 'other' && blank($row['person_name'] ?? null)) {
                $errors["positions.$key.person_name"] = 'Tulis nama orangnya, atau pilih dari daftar pegawai.';
            } elseif (! in_array($holder, ['', 'other'], true) && ! in_array($holder, $validStaff, true)) {
                $errors["positions.$key.staff_member_id"] = 'Pegawai tidak ditemukan.';
            }
        }
        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        DB::transaction(function () use ($data) {
            $keep = [];
            $order = [];
            foreach ($data['positions'] ?? [] as $row) {
                $holder = $row['staff_member_id'] ?? '';
                $attributes = [
                    'group' => $row['group'],
                    'title' => trim($row['title']),
                    'staff_member_id' => in_array($holder, ['', 'other'], true) ? null : (int) $holder,
                    'person_name' => $holder === 'other' ? trim((string) $row['person_name']) : null,
                    'sort_order' => $order[$row['group']] = ($order[$row['group']] ?? 0) + 1,
                ];
                $position = ! empty($row['id']) ? OrgPosition::find($row['id']) : null;
                if ($position) {
                    $position->update($attributes);
                } else {
                    $position = OrgPosition::create($attributes);
                }
                $keep[] = $position->id;
            }
            OrgPosition::whereNotIn('id', $keep ?: [0])->delete();
        });

        ActivityLog::record('structure_updated', 'Memperbarui struktur organisasi sekolah');

        return redirect()->route('admin.structure.edit')->with('success', 'Struktur organisasi tersimpan.');
    }
}
