<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ManajemenAkunController extends Controller
{
    // ==========================================
    // 1. KONFIGURASI ROLE CAMPUSCARE
    // ==========================================

    private const ROLE_PETUGAS = [
        'admin',
        'divisi_penanganan',
        'divisi_riset',
    ];

    private const ROLE_DIKELOLA = [
        'pengguna',
        'admin',
        'divisi_penanganan',
        'divisi_riset',
    ];


    // ==========================================
    // 2. PEMERIKSAAN HAK AKSES ADMINISTRATOR
    // ==========================================

    private function pastikanAdmin(): void
    {
        $user = auth()->user();

        abort_unless(
            $user &&
            $user->is_active &&
            $user->role?->name === 'admin',
            403,
            'Anda tidak memiliki akses ke halaman ini.'
        );
    }


    // ==========================================
    // 3. PEMERIKSAAN KEWENANGAN PENGELOLAAN AKUN
    // ==========================================

    private function pastikanBolehMengelola(
        User $user
    ): void {

        $this->pastikanAdmin();

        $roleAkun = $user->role?->name;

        abort_unless(
            in_array(
                $roleAkun,
                $this->namaRoleDiizinkan(),
                true
            ),
            403,
            'Anda tidak memiliki izin untuk mengelola akun tersebut.'
        );
    }


    // ==========================================
    // 4. DAFTAR ROLE YANG DIIZINKAN
    // ==========================================

    private function namaRoleDiizinkan(
        bool $termasukPengguna = true
    ): array {

        return $termasukPengguna
            ? self::ROLE_DIKELOLA
            : self::ROLE_PETUGAS;
    }


    private function daftarRole()
    {
        return Role::query()
            ->whereIn(
                'name',
                $this->namaRoleDiizinkan()
            )
            ->orderBy('display_name')
            ->get();
    }


    // ==========================================
    // 5. PERLINDUNGAN ADMINISTRATOR AKTIF TERAKHIR
    // ==========================================

    private function lindungiPengelolaTerakhir(
        User $akun,
        string $kolom
    ): void {

        $role = $akun->role?->name;

        // Perlindungan hanya berlaku untuk
        // Administrator aktif terakhir.

        if (
            !$akun->is_active ||
            $role !== 'admin'
        ) {
            return;
        }

        $jumlahAktif = User::query()
            ->where('role_id', $akun->role_id)
            ->where('is_active', true)
            ->count();

        if ($jumlahAktif <= 1) {

            throw ValidationException::withMessages([
                $kolom =>
                    'Administrator aktif terakhir harus tetap dipertahankan.',
            ]);
        }
    }


    // ==========================================
    // 6. HALAMAN UTAMA MANAJEMEN AKUN
    // ==========================================

    public function index(Request $request): View
    {
        $this->pastikanAdmin();


        // ======================================
        // A. INPUT PENCARIAN DAN FILTER
        // ======================================

        $search = $request->query('search', '');

        $search = is_scalar($search)
            ? trim((string) $search)
            : '';

        $roleId = $request->query('role_id');

        $status = $request->query('status');

        $roleId = is_scalar($roleId)
            && ctype_digit((string) $roleId)
                ? (string) $roleId
                : null;

        $status = in_array(
            $status,
            ['aktif', 'nonaktif'],
            true
        ) ? $status : null;

        $rolesDiizinkan = $this->namaRoleDiizinkan();


        // ======================================
        // B. QUERY DAFTAR PENGGUNA
        // ======================================

        $query = User::query()
            ->with('role')
            ->whereHas(
                'role',
                fn ($q) => $q->whereIn(
                    'name',
                    $rolesDiizinkan
                )
            );


        // ======================================
        // C. PENCARIAN AKUN
        // ======================================

        if ($search !== '') {

            $query->where(function ($q) use ($search) {

                $q->where(
                    'name',
                    'like',
                    "%{$search}%"
                )

                ->orWhere(
                    'email',
                    'like',
                    "%{$search}%"
                )

                ->orWhere(
                    'identity_number',
                    'like',
                    "%{$search}%"
                );

            });
        }


        // ======================================
        // D. FILTER BERDASARKAN ROLE
        // ======================================

        if ($roleId !== null) {

            $query->where(
                'role_id',
                (int) $roleId
            );

        }


        // ======================================
        // E. FILTER STATUS AKUN
        // ======================================

        if ($status === 'aktif') {

            $query->where(
                'is_active',
                true
            );

        }

        if ($status === 'nonaktif') {

            $query->where(
                'is_active',
                false
            );

        }


        // ======================================
        // F. DATA PENGGUNA DAN PAGINATION
        // ======================================

        $pengguna = $query
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();


        // ======================================
        // G. STATISTIK AKUN
        // ======================================

        $queryStatistik = User::query()
            ->whereHas(
                'role',
                fn ($q) => $q->whereIn(
                    'name',
                    $rolesDiizinkan
                )
            );


        // Total seluruh akun yang dapat dikelola.

        $totalAkun = (clone $queryStatistik)
            ->count();


        // Total akun pengguna layanan CampusCare.

        $totalPengguna = (clone $queryStatistik)
            ->whereHas(
                'role',
                fn ($q) => $q->where(
                    'name',
                    'pengguna'
                )
            )
            ->count();


        // Total akun petugas internal.
        // Administrator, Divisi Penanganan,
        // dan Divisi Riset.

        $totalPetugas = (clone $queryStatistik)
            ->whereHas(
                'role',
                fn ($q) => $q->whereIn(
                    'name',
                    self::ROLE_PETUGAS
                )
            )
            ->count();


        // Total akun tidak aktif.

        $totalNonaktif = (clone $queryStatistik)
            ->where('is_active', false)
            ->count();


        // ======================================
        // H. DAFTAR ROLE UNTUK FILTER
        // ======================================

        $roles = $this->daftarRole();


        // ======================================
        // I. ROLE UNTUK TAMBAH AKUN PETUGAS
        // ======================================

        // Akun pengguna dibuat melalui
        // halaman registrasi publik.

        $rolesPetugas = $roles
            ->whereIn(
                'name',
                self::ROLE_PETUGAS
            )
            ->values();


        // ======================================
        // J. TAMPILKAN HALAMAN MANAJEMEN AKUN
        // ======================================

        return view(
            'dashboard.manajemen-akun',
            compact(
                'pengguna',
                'roles',
                'rolesPetugas',
                'totalAkun',
                'totalPengguna',
                'totalPetugas',
                'totalNonaktif',
                'search',
                'roleId',
                'status'
            )
        );
    }


    // ==========================================
    // 7. MELIHAT DETAIL AKUN
    // ==========================================

    public function show(User $user): JsonResponse
    {
        $this->pastikanBolehMengelola($user);

        $user->load('role');

        return response()->json([

            'success' => true,

            'message' => 'Detail akun berhasil dimuat.',

            'data' => [

                'id' => $user->id,

                'name' => $user->name,

                'email' => $user->email,

                'identity_number' =>
                    $user->identity_number,

                'status_civitas' =>
                    $user->status_civitas,

                'role_id' =>
                    $user->role_id,

                'role_name' =>
                    $user->role?->name,

                'role_display_name' =>
                    $user->role?->display_name
                    ?? $user->role?->name
                    ?? 'Belum memiliki role',

                'is_active' =>
                    (bool) $user->is_active,

                'created_at' =>
                    $user->created_at?->format('d-m-Y H:i'),

                'updated_at' =>
                    $user->updated_at?->format('d-m-Y H:i'),

            ],

        ]);
    }


    // ==========================================
    // 8. MENAMBAHKAN AKUN PETUGAS
    // ==========================================

    public function store(
        Request $request
    ): RedirectResponse {

        $this->pastikanAdmin();

        // Role yang dapat dibuat Administrator:
        // - Administrator
        // - Divisi Penanganan
        // - Divisi Riset

        $rolesDiizinkan = $this->namaRoleDiizinkan(
            false
        );


        // ======================================
        // A. VALIDASI DATA AKUN
        // ======================================

        $validated = $request->validate([

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],

            'identity_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique(
                    'users',
                    'identity_number'
                ),
            ],

            'status_civitas' => [
                'nullable',
                'string',
                'max:50',
            ],

            'role_id' => [
                'required',
                'integer',

                Rule::exists(
                    'roles',
                    'id'
                )->where(
                    fn ($query) => $query->whereIn(
                        'name',
                        $rolesDiizinkan
                    )
                ),
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],

        ]);


        // ======================================
        // B. SIMPAN AKUN PETUGAS
        // ======================================

        User::create([

            'name' =>
                $validated['name'],

            'email' =>
                $validated['email'],

            'identity_number' =>
                $validated['identity_number'] ?? null,

            'status_civitas' =>
                $validated['status_civitas'] ?? null,

            'role_id' =>
                $validated['role_id'],

            'password' =>
                Hash::make($validated['password']),

            'is_active' => true,

        ]);


        return redirect()
            ->route('admin.manajemen-akun.index')
            ->with(
                'success',
                'Akun petugas berhasil ditambahkan.'
            );
    }


    // ==========================================
    // 9. MENGEDIT DATA AKUN
    // ==========================================

    public function update(
        Request $request,
        User $user
    ): RedirectResponse {

        $this->pastikanBolehMengelola($user);


        // ======================================
        // A. VALIDASI PERUBAHAN DATA
        // ======================================

        $validated = $request->validate([

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',

                Rule::unique(
                    'users',
                    'email'
                )->ignore($user->id),
            ],

            'identity_number' => [
                'nullable',
                'string',
                'max:50',

                Rule::unique(
                    'users',
                    'identity_number'
                )->ignore($user->id),
            ],

            'status_civitas' => [
                'nullable',
                'string',
                'max:50',
            ],

        ]);


        // ======================================
        // B. SIMPAN PERUBAHAN DATA
        // ======================================

        DB::transaction(function () use (
            $user,
            $validated
        ) {

            $akun = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);


            // Periksa kembali kewenangan
            // setelah data akun dikunci.

            $this->pastikanBolehMengelola($akun);


            // Perbarui profil tanpa mengubah
            // role dan status aktif akun.

            $akun->update([

                'name' =>
                    $validated['name'],

                'email' =>
                    $validated['email'],

                'identity_number' =>
                    $validated['identity_number'] ?? null,

                'status_civitas' =>
                    $validated['status_civitas'] ?? null,

            ]);

        });


        return redirect()
            ->route('admin.manajemen-akun.index')
            ->with(
                'success',
                'Data akun berhasil diperbarui.'
            );
    }


    // ==========================================
    // 10. MENGUBAH ROLE AKUN
    // ==========================================

    public function updateRole(
        Request $request,
        User $user
    ): RedirectResponse {

        $this->pastikanBolehMengelola($user);


        // ======================================
        // A. LINDUNGI ROLE AKUN SENDIRI
        // ======================================

        if ((int) $user->id === (int) auth()->id()) {

            throw ValidationException::withMessages([
                'role_id' =>
                    'Anda tidak dapat mengubah role akun sendiri.',
            ]);

        }


        // Daftar role tujuan sesuai kewenangan.

        $rolesDiizinkan = $this->namaRoleDiizinkan();


        // ======================================
        // B. VALIDASI ROLE TUJUAN
        // ======================================

        $validated = $request->validate([

            'role_id' => [

                'required',

                'integer',

                Rule::exists(
                    'roles',
                    'id'
                )->where(
                    fn ($query) => $query->whereIn(
                        'name',
                        $rolesDiizinkan
                    )
                ),

            ],

        ]);


        // ======================================
        // C. PROSES PERUBAHAN ROLE
        // ======================================

        DB::transaction(function () use (
            $user,
            $validated
        ) {

            // Kunci role Administrator terlebih dahulu
            // untuk melindungi Administrator aktif terakhir.

            Role::query()
                ->where('name', 'admin')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();


            // Kunci data akun yang akan diubah.

            $akun = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);


            // Periksa kembali kewenangan pengelola.

            $this->pastikanBolehMengelola($akun);


            // Ambil role lama dan role tujuan.

            $roleLama = $akun->role;

            $roleBaru = Role::query()
                ->findOrFail($validated['role_id']);


            // Pastikan role tujuan sesuai
            // dengan kewenangan Administrator.

            abort_unless(
                in_array(
                    $roleBaru->name,
                    $this->namaRoleDiizinkan(),
                    true
                ),
                403,
                'Anda tidak memiliki izin memberikan role tersebut.'
            );


            // Lindungi Administrator aktif terakhir.

            if ($roleLama?->name !== $roleBaru->name) {

                $this->lindungiPengelolaTerakhir(
                    $akun,
                    'role_id'
                );

            }


            // Simpan role baru.

            $akun->update([
                'role_id' => $roleBaru->id,
            ]);

        });


        return redirect()
            ->route('admin.manajemen-akun.index')
            ->with(
                'success',
                'Role pengguna berhasil diubah.'
            );
    }


    // ==========================================
    // 11. AKTIFKAN / NONAKTIFKAN AKUN
    // ==========================================

    public function toggleStatus(
        User $user
    ): RedirectResponse {

        $this->pastikanBolehMengelola($user);


        // ======================================
        // A. LINDUNGI STATUS AKUN SENDIRI
        // ======================================

        if ((int) $user->id === (int) auth()->id()) {

            throw ValidationException::withMessages([
                'is_active' =>
                    'Anda tidak dapat mengubah status akun sendiri.',
            ]);

        }


        // ======================================
        // B. PROSES PERUBAHAN STATUS
        // ======================================

        $statusBaru = DB::transaction(
            function () use ($user) {

                // Kunci role Administrator.

                Role::query()
                    ->where('name', 'admin')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();


                // Ambil data pengguna terbaru.

                $akun = User::query()
                    ->lockForUpdate()
                    ->findOrFail($user->id);

                $akun->load('role');


                // Periksa kembali kewenangan.

                $this->pastikanBolehMengelola($akun);


                // Tentukan status akun baru.

                $statusBaru = !(bool) $akun->is_active;


                // Lindungi Administrator aktif terakhir.

                if (!$statusBaru) {

                    $this->lindungiPengelolaTerakhir(
                        $akun,
                        'is_active'
                    );

                }


                // Simpan status akun.

                $akun->update([
                    'is_active' => $statusBaru,
                ]);

                return $statusBaru;

            }
        );


        // ======================================
        // C. PESAN HASIL PERUBAHAN STATUS
        // ======================================

        $pesan = $statusBaru

            ? 'Akun pengguna berhasil diaktifkan.'

            : 'Akun pengguna berhasil dinonaktifkan.';


        return redirect()
            ->route('admin.manajemen-akun.index')
            ->with(
                'success',
                $pesan
            );
    }
}
