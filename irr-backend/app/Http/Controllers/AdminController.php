<?php

namespace App\Http\Controllers;

use App\Models\ApprovalConfig;
use App\Models\IrrDocument;
use App\Models\MasterPermit;
use App\Models\MasterSite;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

// CRUD master data generik: satu definisi per resource (field, aturan validasi, pengaman hapus).
class AdminController extends Controller
{
    // Pilihan departemen untuk form pengguna
    private const DEPARTMENTS = ['BR', 'CORPORATE_FINANCE', 'BUDGET', 'MANAGEMENT', 'IT'];

    // Pilihan peran untuk form pengguna
    private const ROLES = ['INITIATOR', 'CHECKER1', 'CHECKER2', 'APPROVER', 'ADMIN'];

    // Definisi tiap resource: model, kolom form, aturan validasi, dan pengecekan "sedang dipakai"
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
                'inUse' => fn ($m) => IrrDocument::withTrashed()->where('site_id', $m->site_id)->exists(),
            ],
            'permits' => [
                'model' => MasterPermit::class, 'title' => 'Master produk (permit)', 'search' => ['permit_id', 'permit_desc'], 'order' => 'permit_id',
                'hint' => 'Kode produk (3 huruf) dipakai pada nomor dokumen. Perubahan hanya berlaku untuk dokumen baru.',
                'fields' => [$f('permit_id', 'Permit ID', 'text', ['list' => 1, 'placeholder' => 'Contoh: CMP']), $f('permit_desc', 'Deskripsi', 'text', ['list' => 1, 'placeholder' => 'Contoh: Colocation Mini Pod']), $f('product_code', 'Kode produk (3 huruf)', 'text', ['list' => 1, 'placeholder' => 'Contoh: CMP (huruf besar)']), $f('is_active', 'Aktif', 'checkbox', ['list' => 1])],
                'rules' => ['permit_id' => ['required', 'string', 'max:50', Rule::unique('master_permits', 'permit_id')->ignore($id)], 'permit_desc' => 'required|string|max:255', 'product_code' => ['required', 'regex:/^[A-Z]{3}$/'], 'is_active' => 'boolean'],
                'messages' => [
                    'required' => ':Attribute wajib diisi.',
                    'permit_id.unique' => 'Permit ID ini sudah dipakai produk lain.',
                    'product_code.regex' => 'Kode produk harus 3 huruf besar. Contoh: CMP.',
                    'max' => ':Attribute maksimal :max karakter.',
                ],
                'attributes' => ['permit_id' => 'Permit ID', 'permit_desc' => 'deskripsi', 'product_code' => 'kode produk'],
                'inUse' => fn ($m) => IrrDocument::withTrashed()->where('permit_id', $m->permit_id)->exists(),
            ],
            'approvals' => [
                'model' => ApprovalConfig::class, 'title' => 'Approval matrix', 'search' => ['permit_id', 'nik', 'email_approval'], 'order' => 'permit_id',
                'hint' => 'Level = jabatan (1 sampai 3). Langkah = urutan giliran approval. Untuk delegasi cuti, tambahkan baris pengganti dengan masa berlaku (dari-sampai) tanpa menghapus baris asli.',
                'fields' => [$f('permit_id', 'Permit', 'select', ['list' => 1, 'options' => MasterPermit::orderBy('permit_id')->pluck('permit_id')->all()]),
                    $f('type', 'Level', 'select', ['list' => 1, 'options' => ['CHECKER1', 'CHECKER2', 'APPROVAL']]), $f('lvl_approval', 'Langkah', 'number', ['list' => 1]),
                    $f('nik', 'NIK', 'text', ['list' => 1, 'placeholder' => 'Contoh: 111002']), $f('valid_fr', 'Berlaku dari', 'date', ['list' => 1]), $f('valid_to', 'Berlaku sampai', 'date', ['list' => 1])],
                'rules' => ['permit_id' => 'required|exists:master_permits,permit_id', 'type' => 'required|in:CHECKER1,CHECKER2,APPROVAL', 'lvl_approval' => 'required|integer|min:1',
                    'nik' => ['required', Rule::exists('users', 'nik')->whereNull('deleted_at')], 'valid_fr' => 'nullable|date', 'valid_to' => 'nullable|date|after_or_equal:valid_fr'],
                'messages' => [
                    'required' => ':Attribute wajib diisi.',
                    'permit_ids.required' => 'Pilih minimal satu produk.',
                    'exists' => 'Pilih :attribute dari daftar.',
                    'in' => 'Pilih :attribute dari daftar.',
                    'nik.exists' => 'NIK ini belum terdaftar. Tambahkan dulu di menu Pengguna.',
                    'integer' => 'Langkah harus berupa angka bulat.',
                    'lvl_approval.min' => 'Langkah paling kecil 1.',
                    'date' => ':Attribute belum berupa tanggal yang benar.',
                    'valid_to.after_or_equal' => 'Tanggal sampai tidak boleh sebelum tanggal mulai.',
                ],
                'attributes' => ['permit_id' => 'produk', 'permit_ids' => 'produk', 'permit_ids.*' => 'produk', 'type' => 'level', 'lvl_approval' => 'langkah', 'nik' => 'NIK', 'valid_fr' => 'tanggal mulai', 'valid_to' => 'tanggal sampai'],
            ],
            'users' => [
                'model' => User::class, 'title' => 'Pengguna', 'search' => ['nik', 'name', 'email'], 'order' => 'nik',
                // Pengguna boleh dihapus walau sudah punya riwayat (mis. resign): hanya ditandai terhapus, riwayat dokumen tetap utuh.
                // Satu-satunya larangan: akun yang sedang dipakai sendiri
                'inUse' => fn ($u) => $u->id === auth()->id(),
                'inUseMessage' => 'Akunmu sendiri tidak bisa dihapus.',
                'noun' => 'Pengguna',
                // Pesan error berbahasa Indonesia beserta cara memperbaikinya
                'messages' => [
                    'required' => ':Attribute wajib diisi.',
                    'email.email' => 'Format email belum benar. Contoh: nama@ibsmulti.com.',
                    'nik.unique' => 'NIK ini sudah dipakai pengguna lain.',
                    'email.unique' => 'Email ini sudah dipakai pengguna lain.',
                    'password.min' => 'Password minimal :min karakter.',
                    'max' => ':Attribute maksimal :max karakter.',
                    'in' => 'Pilih :attribute dari daftar.',
                ],
                'attributes' => ['nik' => 'NIK', 'name' => 'nama', 'email' => 'email', 'department' => 'departemen', 'role' => 'peran', 'password' => 'password'],
                // Dropdown penyaring: [kolom, label pilihan kosong, [[nilai, teks]]]
                'selects' => [
                    ['department', 'Semua departemen', array_map(fn ($v) => [$v, $v], self::DEPARTMENTS)],
                    ['is_active', 'Semua status', [['1', 'Aktif'], ['0', 'Nonaktif']]],
                ],
                'hint' => 'Pengguna yang resign bisa dihapus: tidak bisa masuk lagi dan dikeluarkan dari approval matrix, riwayat dokumennya tetap tersimpan. Untuk cuti, cukup matikan saklar Aktif.',
                'fields' => [$f('nik', 'NIK', 'text', ['list' => 1, 'placeholder' => 'Contoh: 111009']), $f('name', 'Nama', 'text', ['list' => 1, 'placeholder' => 'Contoh: Ananda Angeli']), $f('email', 'Email', 'email', ['list' => 1, 'placeholder' => 'Contoh: nama@ibsmulti.com']),
                    $f('department', 'Departemen', 'select', ['list' => 1, 'options' => self::DEPARTMENTS]), $f('role', 'Peran', 'select', ['list' => 1, 'options' => self::ROLES]),
                    $f('is_active', 'Aktif', 'checkbox', ['list' => 1]), $f('password', 'Password', 'password', ['placeholder' => 'Minimal 8 karakter'])],
                'rules' => ['nik' => ['required', 'string', 'max:50', Rule::unique('users', 'nik')->ignore($id)], 'name' => 'required|string|max:255', 'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($id)],
                    'department' => ['required', Rule::in(self::DEPARTMENTS)], 'role' => ['required', Rule::in(self::ROLES)], 'is_active' => 'boolean', 'password' => [$id ? 'nullable' : 'required', 'string', 'min:8']],
            ],
            default => abort(404),
        };
    }

    // Tabel data dengan pencarian, 20 baris per halaman; password tidak pernah dikirim ke frontend
    public function index(Request $r, string $resource)
    {
        $d = $this->def($resource);
        $columns = in_array($r->by, $d['search'], true) ? [$r->by] : $d['search']; // hanya kolom yang terdaftar
        $selects = collect($d['selects'] ?? []);
        $rows = $d['model']::query()
            ->when($r->q, fn ($q, $v) => $q->where(fn ($w) => collect($columns)->each(fn ($c) => $w->orWhere($c, 'like', "%{$v}%"))))
            // filled(): nilai "0" (nonaktif) tetap dipakai, pilihan kosong diabaikan
            ->tap(fn ($q) => $selects->each(function ($s) use ($q, $r) {
                if ($r->filled($s[0])) {
                    $q->where($s[0], $r->input($s[0]));
                }
            }))
            ->orderBy($d['order'])->orderBy('id')->paginate(10)->withQueryString();
        $dates = collect($d['fields'])->where('type', 'date')->pluck('name');
        $rows->getCollection()->transform(function ($m) use ($dates) {
            $a = collect($m->toArray())->except('password', 'remember_token')->all();
            foreach ($dates as $k) {
                $a[$k] = isset($a[$k]) ? substr($a[$k], 0, 10) : null; // untuk <input type=date>
            }

            return $a;
        });

        return Inertia::render('Admin/Resource', [
            'resource' => $resource, 'filters' => $r->only('q', 'by', ...$selects->pluck(0)), 'rows' => $rows,
            'selects' => $selects->all(),
            // Pilihan "cari berdasarkan kolom" tidak dipakai di produk dan di halaman yang punya dropdown penyaring
            'searchBy' => $resource === 'permits' || $selects->isNotEmpty() ? null : collect($d['search'])->map(fn ($c) => [$c, collect($d['fields'])->firstWhere('name', $c)['label'] ?? $c])->all(),
            'matrix' => $resource === 'approvals' ? $this->matrix($r->q) : null,
            // Wajib/opsional di form mengikuti aturan validasi
            'config' => ['title' => $d['title'], 'hint' => $d['hint'] ?? null, 'fields' => array_map(fn ($f) => $f + ['required' => in_array('required', (array) (is_string($rule = $d['rules'][$f['name']] ?? []) ? explode('|', $rule) : $rule), true)], $d['fields']), 'deletable' => $d['deletable'] ?? true],
        ]);
    }

    // Ceklis hak akses per peran
    public function permissions()
    {
        return Inertia::render('Admin/Permissions', [
            'roles' => Permissions::ROLES,
            'permissions' => collect(Permissions::LIST)->map(fn ($p, $key) => ['key' => $key, 'label' => $p[0], 'note' => $p[1], 'roles' => $p[2]])->values(),
            'granted' => DB::table('role_permissions')->get()->groupBy('role')->map(fn ($r) => $r->pluck('permission')),
        ]);
    }

    public function savePermissions(Request $r)
    {
        $granted = $r->validate(['granted' => 'present|array', 'granted.*' => 'array'])['granted'];
        $rows = [];
        foreach (array_keys(Permissions::ROLES) as $role) {
            foreach (Permissions::LIST as $key => [, , $roles]) {
                if (in_array($key, $granted[$role] ?? [], true) && (! $roles || in_array($role, $roles))) {
                    $rows[] = ['role' => $role, 'permission' => $key];
                }
            }
        }
        $old = DB::table('role_permissions')->get()->toArray();
        DB::transaction(function () use ($rows) {
            DB::table('role_permissions')->delete();
            DB::table('role_permissions')->insert($rows);
        });
        AuditLogService::record('MASTER_DATA', 'Ubah hak akses peran', null, $old, $rows);

        return back()->with('success', 'Hak akses disimpan.');
    }

    // Approval matrix dikelompokkan per produk, berurutan sesuai alur dokumen.
    private function matrix(?string $q): array
    {
        $configs = ApprovalConfig::with('user:nik,name')->get()->groupBy('permit_id');
        $today = today();
        $item = fn ($c) => [
            'id' => $c->id, 'type' => $c->type, 'lvl_approval' => $c->lvl_approval, 'nik' => $c->nik, 'email_approval' => $c->email_approval,
            'permit_id' => $c->permit_id, 'valid_fr' => $c->valid_fr?->toDateString(), 'valid_to' => $c->valid_to?->toDateString(),
            'name' => $c->user?->name ?? $c->nik,
            'state' => match (true) {
                $c->valid_to && $c->valid_to->lt($today) => 'expired',
                $c->valid_fr && $c->valid_fr->gt($today) => 'upcoming',
                default => 'active',
            },
        ];

        return MasterPermit::orderBy('permit_id')
            ->when($q, fn ($w, $v) => $w->where(fn ($x) => $x->where('permit_id', 'like', "%{$v}%")->orWhere('permit_desc', 'like', "%{$v}%")))
            ->get()->map(function ($p) use ($configs, $item) {
                $all = $configs->get($p->permit_id, collect());
                $steps = [];
                // level = jabatan orang itu (Checker 1 / Checker 2 / Approval); langkah = urutan giliran approval (hanya Approval)
                $add = function (string $label, string $role, $rows, string $level, ?int $langkah = null) use (&$steps, $item) {
                    $steps[] = ['label' => $label, 'role' => $role, 'level' => $level, 'langkah' => $langkah, 'items' => $rows->sortBy('valid_fr')->map($item)->values()->all()];
                };
                $add('Checker 1', 'Memeriksa dokumen setelah diajukan Initiator', $all->where('type', 'CHECKER1'), 'Level 1');
                $add('Checker 2', 'Memeriksa lanjutan dan memberi paraf sebelum approval', $all->where('type', 'CHECKER2'), 'Level 2');
                foreach ($all->where('type', 'APPROVAL')->groupBy('lvl_approval')->sortKeys() as $lvl => $rows) {
                    $add("Approval langkah {$lvl}", 'Menyetujui dokumen; langkah berikutnya menunggu langkah ini selesai', $rows, 'Level 3', (int) $lvl);
                }

                return ['permit_id' => $p->permit_id, 'permit_desc' => $p->permit_desc, 'steps' => $steps];
            })->all();
    }

    // Tambah data baru lalu catat ke audit log
    public function store(Request $r, string $resource)
    {
        $d = $this->def($resource);
        if ($resource === 'approvals' && $r->has('permit_ids')) {
            return $this->storeApprovals($r, $d);
        }
        $data = $r->validate($d['rules'], $d['messages'] ?? [], $d['attributes'] ?? []);
        $m = $d['model']::create($data);
        AuditLogService::record('MASTER_DATA', "Tambah {$d['title']} #{$m->id}", null, null, collect($data)->except('password')->all());

        return back()->with('success', ($d['noun'] ?? 'Data').' ditambahkan.');
    }

    // Tambah satu orang ke beberapa produk sekaligus; baris yang sudah persis ada dilewati
    private function storeApprovals(Request $r, array $d)
    {
        $rules = collect($d['rules'])->except('permit_id')->all();
        $data = $r->validate($rules + ['permit_ids' => 'required|array|min:1', 'permit_ids.*' => 'distinct|exists:master_permits,permit_id'], $d['messages'], $d['attributes']);
        $row = collect($data)->except('permit_ids')->all();

        $added = 0;
        foreach ($data['permit_ids'] as $permit) {
            $new = ['permit_id' => $permit] + $row;
            $exists = ApprovalConfig::where(collect($new)->only('permit_id', 'type', 'lvl_approval', 'nik')->all())
                ->get()->contains(fn ($c) => $c->valid_fr?->toDateString() === ($new['valid_fr'] ?? null)
                    && $c->valid_to?->toDateString() === ($new['valid_to'] ?? null));
            if ($exists) {
                continue;
            }
            $m = ApprovalConfig::create($new);
            AuditLogService::record('MASTER_DATA', "Tambah {$d['title']} #{$m->id}", null, null, $new);
            $added++;
        }
        $skipped = count($data['permit_ids']) - $added;

        return back()->with('success', "Ditambahkan ke {$added} produk.".($skipped ? " {$skipped} dilewati karena sudah ada." : ''));
    }

    // Ubah data; password kosong berarti tidak diganti
    public function update(Request $r, string $resource, int $id)
    {
        $d = $this->def($resource, $id);
        $m = $d['model']::findOrFail($id);
        $data = $r->validate($d['rules'], $d['messages'] ?? [], $d['attributes'] ?? []);
        if (array_key_exists('password', $data) && ! $data['password']) {
            unset($data['password']); // kosong = tidak diubah
        }
        // Approval matrix bisa sekalian diubah di semua produk: baris dengan orang, level, langkah, dan masa berlaku yang sama
        // (dicari sebelum diubah); produk tiap baris lain tidak berubah
        $rows = collect([$m]);
        if ($resource === 'approvals' && $r->boolean('all_permits')) {
            $rows = ApprovalConfig::where($m->only('nik', 'type', 'lvl_approval'))->get()
                ->filter(fn ($c) => $c->id === $m->id || ($c->valid_fr?->toDateString() === $m->valid_fr?->toDateString()
                    && $c->valid_to?->toDateString() === $m->valid_to?->toDateString()));
        }
        foreach ($rows as $row) {
            $new = $row->id === $m->id ? $data : collect($data)->except('permit_id')->all();
            $old = collect($row->only(array_keys($new)))->except('password')->all();
            $row->update($new);
            AuditLogService::record('MASTER_DATA', "Ubah {$d['title']} #{$row->id}", null, $old, collect($new)->except('password')->all());
        }

        return back()->with('success', $rows->count() > 1 ? "Disimpan di {$rows->count()} produk." : ($d['noun'] ?? 'Data').' disimpan.');
    }

    // Hapus data, kecuali sudah dipakai dokumen atau resource tidak boleh dihapus
    public function destroy(string $resource, int $id)
    {
        $d = $this->def($resource);
        abort_unless($d['deletable'] ?? true, 405);
        $m = $d['model']::findOrFail($id);
        if (isset($d['inUse']) && $d['inUse']($m)) {
            return back()->withErrors(['delete' => $d['inUseMessage'] ?? 'Data sudah dipakai dokumen, tidak bisa dihapus. Untuk produk, nonaktifkan saja.']);
        }
        $rows = collect([$m]);
        // Approval matrix bisa sekalian dihapus di semua produk: orang, level, langkah, dan masa berlaku yang sama
        if ($resource === 'approvals' && request()->boolean('all_permits')) {
            $rows = ApprovalConfig::where($m->only('nik', 'type', 'lvl_approval'))->get()
                ->filter(fn ($c) => $c->valid_fr?->toDateString() === $m->valid_fr?->toDateString()
                    && $c->valid_to?->toDateString() === $m->valid_to?->toDateString());
        }
        foreach ($rows as $row) {
            $row->delete();
            AuditLogService::record('MASTER_DATA', "Hapus {$d['title']} #{$row->id}", null, $row->toArray(), null);
        }

        return back()->with('success', $rows->count() > 1 ? "Dihapus dari {$rows->count()} produk." : ($d['noun'] ?? 'Data').' dihapus.');
    }

    // Hapus sekaligus semua baris approval matrix yang masa berlakunya sudah lewat, di semua produk
    public function destroyExpired()
    {
        $rows = ApprovalConfig::whereDate('valid_to', '<', today())->get();
        foreach ($rows as $m) {
            $m->delete();
            AuditLogService::record('MASTER_DATA', "Hapus Approval matrix #{$m->id}", null, $m->toArray(), null);
        }

        return back()->with('success', "{$rows->count()} delegasi kedaluwarsa dihapus.");
    }

    // Daftar dokumen yang sudah dihapus (soft delete), terbaru di atas
    public function trash()
    {
        return Inertia::render('Admin/Trash', ['docs' => IrrDocument::onlyTrashed()->with('site:site_id,site_name', 'creator:id,name')->latest('deleted_at')->paginate(10)]);
    }

    // Kembalikan dokumen terhapus lalu catat ke audit log
    public function restore(int $id)
    {
        $doc = IrrDocument::onlyTrashed()->findOrFail($id);
        $doc->restore();
        AuditLogService::record('RESTORE_DOC', "Dokumen {$doc->document_no} dikembalikan", $doc);

        return back()->with('success', "Dokumen {$doc->document_no} dikembalikan.");
    }

    // Halaman pengaturan mode alur
    public function settings()
    {
        return Inertia::render('Admin/Settings', ['workflowType' => Setting::workflowType()]);
    }

    // Simpan mode alur setelah reject (1 atau 2)
    public function saveSettings(Request $r)
    {
        $type = $r->validate(['workflow_type' => 'required|in:1,2'])['workflow_type'];
        $old = Setting::workflowType();
        Setting::updateOrCreate(['key' => 'workflow_type'], ['value' => $type]);
        AuditLogService::record('MASTER_DATA', 'Ubah mode alur setelah reject', null, ['workflow_type' => $old], ['workflow_type' => (int) $type]);

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
