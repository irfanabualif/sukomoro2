<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\StaffMember;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public const STATUSES = ['PNS', 'PPPK', 'PPPK Paruh Waktu', 'GTT', 'PTT', 'Honorer'];

    public function __construct(private ImageStore $images) {}

    public function index(Request $request): View
    {
        $type = in_array($request->query('jenis'), [StaffMember::TYPE_TEACHER, StaffMember::TYPE_STAFF], true) ? $request->query('jenis') : null;
        $search = trim((string) $request->query('cari'));

        $people = StaffMember::query()
            ->withCount('positions')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('subjects', 'like', "%{$search}%")
                ->orWhere('position', 'like', "%{$search}%")))
            ->orderByRaw("case when type = 'teacher' then 0 else 1 end")
            ->orderBy('sort_order')->orderBy('id')
            ->get();

        $counts = StaffMember::query()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');
        $reorderable = $search === '';

        return view('admin.staff.index', compact('people', 'type', 'search', 'counts', 'reorderable'));
    }

    public function create(Request $request): View
    {
        $type = $request->query('jenis') === StaffMember::TYPE_STAFF ? StaffMember::TYPE_STAFF : StaffMember::TYPE_TEACHER;

        return view('admin.staff.form', ['person' => new StaffMember(['type' => $type, 'is_visible' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort_order'] = (int) StaffMember::where('type', $data['type'])->max('sort_order') + 1;

        $person = new StaffMember($data);
        if ($request->hasFile('photo')) {
            $person->photo_path = $this->storePhoto($request);
        }
        $person->save();

        ActivityLog::record('staff_created', "Menambah {$this->label($person)} {$person->name}", $person);

        return redirect()->route('admin.staff.index', ['jenis' => $person->type])
            ->with('success', "{$person->name} ditambahkan.");
    }

    public function edit(StaffMember $staff): View
    {
        $staff->load('positions');

        return view('admin.staff.form', ['person' => $staff]);
    }

    public function update(Request $request, StaffMember $staff): RedirectResponse
    {
        $data = $this->validated($request, $staff);
        $staff->fill($data);

        if ($request->hasFile('photo')) {
            $old = $staff->photo_path;
            $staff->photo_path = $this->storePhoto($request);
            $this->images->delete($old);
        } elseif ($request->boolean('remove_photo') && $staff->photo_path) {
            $this->images->delete($staff->photo_path);
            $staff->photo_path = null;
        }

        $fields = ['name' => 'nama', 'type' => 'jenis', 'employment_status' => 'status', 'nip' => 'NIP', 'show_nip' => 'tampilan NIP',
            'subjects' => 'mata pelajaran', 'position' => 'jabatan', 'education' => 'pendidikan', 'photo_path' => 'foto', 'is_visible' => 'tampil di website'];
        $changes = collect(array_keys($staff->getDirty()))->map(fn ($f) => $fields[$f] ?? $f)->implode(', ');
        $staff->save();

        if ($changes !== '') {
            ActivityLog::record('staff_updated', "Mengubah {$changes} untuk {$staff->name}", $staff);
        }

        return redirect()->route('admin.staff.index', ['jenis' => $staff->type])->with('success', "Data {$staff->name} tersimpan.");
    }

    public function destroy(StaffMember $staff): RedirectResponse
    {
        $name = $staff->name;
        $this->images->delete($staff->photo_path);
        ActivityLog::record('staff_deleted', "Menghapus {$this->label($staff)} {$name}", $staff);
        $staff->delete();

        return redirect()->route('admin.staff.index', ['jenis' => $staff->type])->with('success', "{$name} dihapus dari daftar.");
    }

    /** Menggeser satu orang naik/turun satu posisi di antara orang berjenis sama. */
    public function move(Request $request, StaffMember $staff): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        DB::transaction(function () use ($staff, $direction) {
            $list = StaffMember::where('type', $staff->type)->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get()->values();
            $index = $list->search(fn ($p) => $p->is($staff));
            $swap = $direction === 'up' ? $index - 1 : $index + 1;
            if ($swap < 0 || $swap >= $list->count()) {
                return;
            }
            $ids = $list->pluck('id')->all();
            [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
            foreach ($ids as $order => $id) {
                StaffMember::whereKey($id)->update(['sort_order' => $order + 1]);
            }
        });

        return back()->with('success', 'Urutan diperbarui.')->withFragment('p-'.$staff->id);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?StaffMember $staff = null): array
    {
        $request->merge(['nip' => preg_replace('/\D+/', '', (string) $request->input('nip')) ?: null]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in([StaffMember::TYPE_TEACHER, StaffMember::TYPE_STAFF])],
            'gender' => ['nullable', Rule::in([StaffMember::MALE, StaffMember::FEMALE])],
            'employment_status' => ['nullable', 'string', 'max:30'],
            'nip' => ['nullable', 'digits_between:8,30'],
            'subjects' => ['nullable', 'string', 'max:190'],
            'position' => ['nullable', 'string', 'max:120'],
            'education' => ['nullable', 'string', 'max:120'],
            'photo' => ImageStore::rules(),
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'nip.digits_between' => 'NIP berisi 8–30 angka (spasi boleh, akan dihapus otomatis).',
        ], [
            'name' => 'nama', 'gender' => 'jenis kelamin', 'type' => 'jenis', 'employment_status' => 'status kepegawaian',
            'subjects' => 'mata pelajaran', 'position' => 'jabatan', 'education' => 'pendidikan', 'photo' => 'foto',
        ]);

        unset($data['photo'], $data['remove_photo']);
        $data['show_nip'] = $request->boolean('show_nip') && ! empty($data['nip']);
        $data['gender'] = ($data['gender'] ?? null) ?: StaffMember::guessGender($data['name'], $data['nip'] ?? null);
        $data['is_visible'] = $request->boolean('is_visible');

        return $data;
    }

    private function storePhoto(Request $request): string
    {
        // Potret 4:5 seperti kartu di website, cukup tajam untuk layar retina.
        return $this->images->store($request->file('photo'), 'staff', 800, 1000, 0.8, 0.25);
    }

    private function label(StaffMember $person): string
    {
        return $person->type === StaffMember::TYPE_TEACHER ? 'guru' : 'tenaga kependidikan';
    }
}
