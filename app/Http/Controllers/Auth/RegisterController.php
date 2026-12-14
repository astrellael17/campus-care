<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    // ==========================================
    // MENAMPILKAN HALAMAN REGISTRASI
    // ==========================================

    public function create()
    {
        return view('auth.register');
    }


    // ==========================================
    // MEMPROSES PENDAFTARAN AKUN
    // ==========================================

    public function store(Request $request)
    {
        // ==========================================
        // 1. VALIDASI DATA REGISTRASI
        // ==========================================

        $validated = $request->validate(
            [
                'name' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'status_civitas' => [
                    'required',
                    Rule::in([
                        'mahasiswa',
                        'dosen',
                        'tenaga_kependidikan',
                    ]),
                ],

                'identity_number' => [
                    'required',
                    'string',
                    'max:50',
                    'unique:users,identity_number',
                ],

                'email' => [
                    'required',
                    'email',
                    'max:255',
                    'regex:/^[^\s@]+@[^\s@.]+(?:\.[^\s@.]+)*\.[A-Za-z]{2,}$/',
                    'not_regex:/@(gail\.com|gmial\.com|gial\.com|gmail\.cum|gmail\.cam|)$/i',
                    'unique:users,email',
                ],

                'password' => [
                    'required',
                    'string',
                    Password::min(10),
                ],

                'password_confirmation' => [
                    'required',
                    'same:password',
                ],
            ],
            [
                // NAMA LENGKAP

                'name.required' =>
                    'Nama lengkap wajib diisi.',

                'name.string' =>
                    'Nama lengkap harus berupa teks.',

                'name.max' =>
                    'Nama lengkap maksimal 255 karakter.',

                'email.not_regex' =>
                    'Domain email tidak sesuai. Jika menggunakan Gmail, gunakan @gmail.com.',

                // STATUS CIVITAS

                'status_civitas.required' =>
                    'Silakan pilih status civitas.',

                'status_civitas.in' =>
                    'Status civitas yang dipilih tidak valid.',


                // NOMOR IDENTITAS

                'identity_number.required' =>
                    'Nomor identitas wajib diisi.',

                'identity_number.string' =>
                    'Nomor identitas harus berupa teks.',

                'identity_number.max' =>
                    'Nomor identitas maksimal 50 karakter.',

                'identity_number.unique' =>
                    'Nomor identitas sudah terdaftar.',


                // EMAIL

                'email.required' =>
                    'Email wajib diisi.',

                'email.email' =>
                    'Masukkan alamat email yang valid, misalnya nama@gmail.com.',

                'email.regex' =>
                    'Masukkan alamat email yang valid, misalnya nama@gmail.com.',

                'email.max' =>
                    'Email maksimal 255 karakter.',

                'email.unique' =>
                    'Email sudah terdaftar.',


                // KATA SANDI

                'password.required' =>
                    'Kata sandi wajib diisi.',

                'password.string' =>
                    'Kata sandi harus berupa teks.',

                'password.min' =>
                    'Kata sandi minimal 10 karakter.',


                // KONFIRMASI KATA SANDI

                'password_confirmation.required' =>
                    'Konfirmasi kata sandi wajib diisi.',

                'password_confirmation.same' =>
                    'Konfirmasi kata sandi tidak sesuai.',
            ]
        );


        // ==========================================
        // 2. MENENTUKAN ROLE PENGGUNA
        // ==========================================

        // Registrasi publik hanya diperuntukkan
        // bagi pengguna layanan CampusCare.
        //
        // Akun Administrator, Divisi Penanganan,
        // dan Divisi Riset dikelola secara internal
        // melalui Manajemen Akun Administrator.
        //
        // Role tidak diambil dari input pengguna.

        $role = Role::where('name', 'pengguna')
            ->firstOrFail();


        // ==========================================
        // 3. MENYIMPAN AKUN KE DATABASE
        // ==========================================

        User::create([
            'name' => $validated['name'],

            'email' => $validated['email'],

            'status_civitas' =>
                $validated['status_civitas'],

            'identity_number' =>
                $validated['identity_number'],

            'password' => Hash::make(
                $validated['password']
            ),

            'role_id' => $role->id,
        ]);


        // ==========================================
        // 4. REDIRECT KE HALAMAN LOGIN
        // ==========================================

        return redirect()
            ->route('login')
            ->with(
                'registration_success',
                'Akun CampusCare kamu berhasil dibuat. Silakan masuk menggunakan email dan kata sandi yang telah didaftarkan.'
            );
    }
}
