<?php

namespace App\Http\Controllers;

use App\Models\ApprovalConfig;
use App\Models\IrrDocument;
use App\Models\MasterPermit;
use App\Models\MasterSite;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** CRUD master data generik: satu definisi per resource (field, aturan validasi, pengaman hapus). */
class AdminController extends Controller
{
    private const DEPARTMENTS = ['BR', 'CORPORATE_FINANCE', 'BUDGET', 'MANAGEMENT', 'IT'];

    private const ROLES = ['INITIATOR', 'CHECKER1', 'CHECKER2', 'APPROVER', 'ADMIN'];

    private function def(string $r, ?int $id = null): array
    {
        $f = fn (string $name, string $label, string $type = 'text', array $extra = []) => ['name' => $name, 'label' => $label, 'type' => $type] + $extra;

        return match ($r) {
            'sites' => [
                'model' => MasterSite::class, 'title' => 'Master site', 'search' => ['site_id', 'site_name'], 'order' => 'site_id',
                'fields' => [$f('site_id', 'Site ID', 'text', ['list' => 1]), $f('site_name', 'Nama site', 'text', ['list' => 1]), $f('region', 'Area', 'text', ['list' => 1]),
                    $f('building_type', 'Tipe gedung', 'text', ['list' => 1]), $f('address', 'Alamat', 'textarea'), $f('total_floor', 'Total lantai', 'number'), $f('building_tower_count', 'Jumlah tower', 'number')],
                'rules' => ['site_id' => ['required', 'string', 'max:50', Rule::unique('master_sites', 'site_id')->ignore($id)], 'site_name' => 'required|string|max:255', 'region' => 'nullable|string|max:100',
                    'building_type' => 'nullable|string|max:100', 'address' => 'nullable|string|max:1000', 'total_floor' => 'nullable|integer|min:0', 'building_tower_count' => 'nullable|integer|min:0'],
                'inUse' => fn ($m) => IrrDocument::where('site_id', $m->site_id)->exists(),
            ],
            'permits' => [
                'model' => MasterPermit::class, 'title' => 'Master produk (permit)', 'search' => ['permit_id', 'permit_desc'], 'order' => 'permit_id',
                'hint' => 'Kode produk (3 huruf) dipakai pada nomor dokumen. Perubahan hanya berlaku untuk dokumen baru.',
                'fields' => [$f('permit_id', 'Permit ID', 'text', ['list' => 1]), $f('permit_desc', 'Deskripsi', 'text', ['list' => 1]), $f('product_code', 'Kode produk (3 huruf)', 'text', ['list' => 1]), $f('is_active', 'Aktif', 'checkbox', ['list' => 1])],
                'rules' => ['permit_id' => ['required', 'string', 'max:50', Rule::unique('master_permits', 'permit_id')->ignore($id)], 'permit_desc' => 'required|string|max:255', 'product_code' => ['required', 'regex:/^[A-Z]{3}$/'], 'is_active' => 'boolean'],
                'inUse' => fn ($m) => IrrDocument::where('permit_id', $m->permit_id)->exists(),
            ],
            'approvals' => [
                'model' => ApprovalConfig::class, 'title' => 'Approval matrix', 'search' => ['permit_id', 'nik', 'email_approval'], 'order' => 'permit_id',
                'hint' => 'Tipe: CHECKER1, CHECKER2, APPROVAL (per level), atau CC. Untuk delegasi cuti, tambahkan baris pengganti dengan masa berlaku (dari-sampai) tanpa menghapus baris asli.',
                'fields' => [$f('permit_id', 'Permit', 'select', ['list' => 1, 'options' => MasterPermit::orderBy('permit_id')->pluck('permit_id')->all()]),
                    $f('type', 'Tipe', 'select', ['list' => 1, 'options' => ['CHECKER1', 'CHECKER2', 'APPROVAL', 'CC']]), $f('lvl_approval', 'Level', 'number', ['list' => 1]),
                    $f('nik', 'NIK', 'text', ['list' => 1]), $f('email_approval', 'Email', 'email', ['list' => 1]), $f('valid_fr', 'Berlaku dari', 'date', ['list' => 1]), $f('valid_to', 'Berlaku sampai', 'date', ['list' => 1])],
                'rules' => ['permit_id' => 'required|exists:master_permits,permit_id', 'type' => 'required|in:CHECKER1,CHECKER2,APPROVAL,CC', 'lvl_approval' => 'required|integer|min:1',
                    'nik' => 'required|exists:users,nik', 'email_approval' => 'required|email', 'valid_fr' => 'nullable|date', 'valid_to' => 'nullable|date|after_or_equal:valid_fr'],
            ],
            'users' => [
                'model' => User::class, 'title' => 'Pengguna', 'search' => ['nik', 'name', 'email'], 'order' => 'nik', 'deletable' => false,
                'hint' => 'Pengguna tidak dihapus; nonaktifkan agar riwayatnya tetap utuh. Kosongkan password saat mengedit bila tidak diubah.',
                'fields' => [$f('nik', 'NIK', 'text', ['list' => 1]), $f('name', 'Nama', 'text', ['list' => 1]), $f('email', 'Email', 'email', ['list' => 1]),
                    $f('department', 'Departemen', 'select', ['list' => 1, 'options' => self::DEPARTMENTS]), $f('role', 'Peran', 'select', ['list' => 1, 'options' => self::ROLES]),
                    $f('is_active', 'Aktif', 'checkbox', ['list' => 1]), $f('password', 'Password', 'password')],
                'rules' => ['nik' => ['required', 'string', 'max:50', Rule::unique('users', 'nik')->ignore($id)], 'name' => 'required|string|max:255', 'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($id)],
                    'department' => ['required', Rule::in(self::DEPARTMENTS)], 'role' => ['required', Rule::in(self::ROLES)], 'is_active' => 'boolean', 'password' => [$id ? 'nullable' : 'required', 'string', 'min:8']],
            ],
            default => abort(404),
        };
    }

    public function index(Request $r, string $resource)
    {
        $d = $this->def($resource);
        $rows = $d['model']::query()
            ->when($r->q, fn ($q, $v) => $q->where(fn ($w) => collect($d['search'])->each(fn ($c) => $w->orWhere($c, 'like', "%{$v}%"))))
            ->orderBy($d['order'])->orderBy('id')->paginate(20)->withQueryString();
        $dates = collect($d['fields'])->where('type', 'date')->pluck('name');
        $rows->getCollection()->transform(function ($m) use ($dates) {
            $a = collect($m->toArray())->except('password', 'remember_token')->all();
            foreach ($dates as $k) {
                $a[$k] = isset($a[$k]) ? substr($a[$k], 0, 10) : null; // untuk <input type=date>
            }

            return $a;
        });

        return Inertia::render('Admin/Resource', [
            'resource' => $resource, 'filters' => $r->only('q'), 'rows' => $rows,
            'config' => ['title' => $d['title'], 'hint' => $d['hint'] ?? null, 'fields' => $d['fields'], 'deletable' => $d['deletable'] ?? true],
        ]);
    }

    public function store(Request $r, string $resource)
    {
        $d = $this->def($resource);
        $data = $r->validate($d['rules']);
        $m = $d['model']::create($data);
        AuditLogService::record('MASTER_DATA', "Tambah {$d['title']} #{$m->id}", null, null, collect($data)->except('password')->all());

        return back()->with('success', 'Data ditambahkan.');
    }

    public function update(Request $r, string $resource, int $id)
    {
        $d = $this->def($resource, $id);
        $m = $d['model']::findOrFail($id);
        $data = $r->validate($d['rules']);
        if (array_key_exists('password', $data) && ! $data['password']) {
            unset($data['password']); // kosong = tidak diubah
        }
        $old = collect($m->only(array_keys($data)))->except('password')->all();
        $m->update($data);
        AuditLogService::record('MASTER_DATA', "Ubah {$d['title']} #{$id}", null, $old, collect($data)->except('password')->all());

        return back()->with('success', 'Data disimpan.');
    }

    public function destroy(string $resource, int $id)
    {
        $d = $this->def($resource);
        abort_unless($d['deletable'] ?? true, 405);
        $m = $d['model']::findOrFail($id);
        if (isset($d['inUse']) && $d['inUse']($m)) {
            return back()->withErrors(['delete' => 'Data sudah dipakai dokumen, tidak bisa dihapus. Untuk produk, nonaktifkan saja.']);
        }
        $m->delete();
        AuditLogService::record('MASTER_DATA', "Hapus {$d['title']} #{$id}", null, $m->toArray(), null);

        return back()->with('success', 'Data dihapus.');
    }

    public function settings()
    {
        return Inertia::render('Admin/Settings', ['workflowType' => Setting::workflowType()]);
    }

    public function saveSettings(Request $r)
    {
        $type = $r->validate(['workflow_type' => 'required|in:1,2'])['workflow_type'];
        $old = Setting::workflowType();
        Setting::updateOrCreate(['key' => 'workflow_type'], ['value' => $type]);
        AuditLogService::record('MASTER_DATA', 'Ubah mode alur setelah reject', null, ['workflow_type' => $old], ['workflow_type' => (int) $type]);

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
