<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

// Hak akses tambahan per peran. Giliran periksa/approve tetap diatur approval matrix.
class Permissions
{
    public const ROLES = ['INITIATOR' => 'Building Relation', 'CHECKER1' => 'Corporate Finance', 'CHECKER2' => 'Budget', 'APPROVER' => 'Approver'];

    // kode => [nama, keterangan, peran yang boleh dicentang]
    public const LIST = [
        'create' => ['Buat dokumen', 'Tahap awal alur, hanya untuk BR.', ['INITIATOR']],
        'delete_draft' => ['Hapus draft sendiri', 'Draft yang belum pernah dikirim, hanya untuk BR.', ['INITIATOR']],
        'download' => ['Unduh berkas', 'Tombol Lihat tetap ada.', null],
        'print_pre' => ['Cetak Pre-IRR', 'Saat dokumen ada di gilirannya.', ['CHECKER1', 'CHECKER2', 'APPROVER']],
        'view_history' => ['Lihat riwayat site', 'Saat Renewal: lembar P&L final, Summary, dan berkas IRR terakhir sebuah site.', ['INITIATOR']],
        'replace_files' => ['Ganti berkas pendukung', 'Semua berkas pendukung, saat dokumen ada di gilirannya.', ['CHECKER1', 'CHECKER2', 'APPROVER']],
        'reports' => ['Lihat laporan & export', 'Halaman Laporan Timeline.', null],
    ];

    /** @return string[] hak akses milik user; Admin selalu punya semua */
    public static function of(User $u): array
    {
        return $u->role === 'ADMIN' ? array_keys(self::LIST)
            : DB::table('role_permissions')->where('role', $u->role)->pluck('permission')->all();
    }

    public static function has(User $u, string $permission): bool
    {
        return in_array($permission, self::of($u), true);
    }
}
