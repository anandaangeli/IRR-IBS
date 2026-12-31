<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use App\Support\Permissions;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Template Blade utama yang dimuat saat halaman pertama kali dibuka (resources/views/app.blade.php).
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Versi aset saat ini; kalau berubah, browser otomatis memuat ulang halaman.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Data yang otomatis dikirim ke semua halaman Vue.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // Data user login dan pesan sukses dikirim ke semua halaman Vue
            'auth' => ['user' => fn () => ($u = $request->user()) ? $u->only('id', 'nik', 'name', 'email', 'role', 'department', 'salutation') + ['can' => Permissions::of($u)] : null],
            'flash' => fn () => ['success' => $request->session()->get('success')],
        ];
    }
}
