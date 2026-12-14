
/* ============================================================
   CAMPUSCARE - TAMBAH AKUN PETUGAS
   Administrator & Super Admin
   File: resources/js/tambahAkun.js
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    'use strict';


    // =====================================================
    // 1. IDENTIFIKASI HALAMAN DAN FORMULIR
    // =====================================================

    const halaman = document.getElementById(
        'tambahAkunPage'
    );

    if (!halaman) {
        return;
    }

    const form = document.getElementById(
        'tapFormTambahAkun'
    );

    if (!form) {
        return;
    }


    // =====================================================
    // 2. REFERENSI ELEMEN FORMULIR
    // =====================================================

    const password = document.getElementById(
        'tapPassword'
    );

    const passwordConfirm = document.getElementById(
        'tapPasswordConfirm'
    );

    const tombolSimpan = document.getElementById(
        'tapSimpan'
    );

    const pilihanRole = document.getElementById(
        'tapRole'
    );

    const labelSimpan = tombolSimpan?.querySelector('span');

    const tombolPassword = halaman.querySelectorAll(
        '[data-toggle-password]'
    );

    if (
        !password ||
        !passwordConfirm ||
        !tombolSimpan ||
        !pilihanRole
    ) {
        return;
    }


    // Simpan kondisi awal tombol.

    const labelAwal =
        labelSimpan?.textContent.trim() || 'Simpan Akun';

    const tombolAwalDisabled = tombolSimpan.disabled;

    let sedangMenyimpan = false;


    // =====================================================
    // 3. TAMPILKAN / SEMBUNYIKAN PASSWORD
    // =====================================================

    tombolPassword.forEach(function (tombol) {

        tombol.addEventListener('click', function () {

            const idInput = tombol.dataset.togglePassword;

            const input = document.getElementById(idInput);

            if (!input || !form.contains(input)) {
                return;
            }


            // Tentukan kondisi password saat ini.

            const sedangTersembunyi =
                input.type === 'password';


            // Ubah tipe input.

            input.type = sedangTersembunyi
                ? 'text'
                : 'password';


            // Bedakan password dan konfirmasi password.

            const namaInput =
                idInput === 'tapPasswordConfirm'
                    ? 'konfirmasi password'
                    : 'password';


            // Perbarui atribut aksesibilitas.

            tombol.setAttribute(
                'aria-pressed',
                sedangTersembunyi ? 'true' : 'false'
            );

            tombol.setAttribute(
                'aria-label',
                sedangTersembunyi
                    ? 'Sembunyikan ' + namaInput
                    : 'Tampilkan ' + namaInput
            );

        });

    });


    // =====================================================
    // 4. VALIDASI KONFIRMASI PASSWORD
    // =====================================================

    function validasiKonfirmasiPassword() {

        // Reset pesan validasi sebelumnya.

        passwordConfirm.setCustomValidity('');


        // Jika belum diisi, validasi required
        // akan ditangani oleh browser.

        if (passwordConfirm.value === '') {
            return true;
        }


        // Pastikan kedua password sama.

        if (password.value !== passwordConfirm.value) {

            passwordConfirm.setCustomValidity(
                'Konfirmasi password tidak sesuai dengan password.'
            );

            passwordConfirm.setAttribute(
                'aria-invalid',
                'true'
            );

            return false;

        }


        // Hapus status error jika sudah sesuai.

        passwordConfirm.removeAttribute(
            'aria-invalid'
        );

        return true;

    }


    // Validasi ulang saat password diubah.

    password.addEventListener(
        'input',
        validasiKonfirmasiPassword
    );

    passwordConfirm.addEventListener(
        'input',
        validasiKonfirmasiPassword
    );


    // =====================================================
    // 5. VALIDASI KETERSEDIAAN ROLE PETUGAS
    // =====================================================

    function roleTersedia() {

        return Array.from(pilihanRole.options)
            .some(function (option) {

                return option.value !== ''
                    && !option.disabled;

            });

    }


    // Nonaktifkan tombol simpan jika tidak ada role.

    if (!roleTersedia()) {

        tombolSimpan.disabled = true;

    }


    // =====================================================
    // 6. PROSES SUBMIT FORMULIR
    // =====================================================

    form.addEventListener('submit', function (event) {

        // Cegah pengiriman formulir berulang.

        if (sedangMenyimpan) {

            event.preventDefault();

            return;

        }


        // ==============================================
        // A. VALIDASI ROLE PETUGAS
        // ==============================================

        if (!roleTersedia()) {

            event.preventDefault();

            return;

        }


        // ==============================================
        // B. VALIDASI KONFIRMASI PASSWORD
        // ==============================================

        if (!validasiKonfirmasiPassword()) {

            event.preventDefault();

            passwordConfirm.reportValidity();

            passwordConfirm.focus();

            return;

        }


        // ==============================================
        // C. VALIDASI SELURUH FORMULIR
        // ==============================================

        if (!form.checkValidity()) {

            event.preventDefault();

            form.reportValidity();

            return;

        }


        // ==============================================
        // D. AKTIFKAN STATUS PENYIMPANAN
        // ==============================================

        sedangMenyimpan = true;

        form.setAttribute(
            'aria-busy',
            'true'
        );


        // Nonaktifkan tombol simpan agar
        // tidak terjadi double submit.

        tombolSimpan.disabled = true;


        // Nonaktifkan tombol tampilkan password
        // selama proses penyimpanan.

        tombolPassword.forEach(function (tombol) {

            tombol.disabled = true;

        });


        // Sembunyikan kembali password.

        password.type = 'password';

        passwordConfirm.type = 'password';


        // Ubah label tombol simpan.

        if (labelSimpan) {

            labelSimpan.textContent = 'Menyimpan...';

        }


        // Formulir diteruskan secara normal ke Laravel.
        //
        // Validasi data, hak akses, pemeriksaan role,
        // dan penyimpanan akun ditangani oleh controller.

    });


    // =====================================================
    // 7. PULIHKAN KONDISI FORMULIR
    // =====================================================

    // Menangani kondisi ketika pengguna kembali
    // melalui tombol Back pada browser.

    window.addEventListener('pageshow', function () {

        sedangMenyimpan = false;


        // Hapus status loading.

        form.removeAttribute(
            'aria-busy'
        );


        // Pulihkan kondisi tombol simpan.

        tombolSimpan.disabled =
            tombolAwalDisabled || !roleTersedia();


        // Pulihkan label tombol simpan.

        if (labelSimpan) {

            labelSimpan.textContent = labelAwal;

        }


        // Sembunyikan kembali password.

        password.type = 'password';

        passwordConfirm.type = 'password';


        // Pulihkan tombol tampilkan password.

        tombolPassword.forEach(function (tombol) {

            tombol.disabled = false;

            tombol.setAttribute(
                'aria-pressed',
                'false'
            );

            const namaInput =
                tombol.dataset.togglePassword === 'tapPasswordConfirm'
                    ? 'konfirmasi password'
                    : 'password';

            tombol.setAttribute(
                'aria-label',
                'Tampilkan ' + namaInput
            );

        });


        // Reset dan periksa kembali validasi password.

        validasiKonfirmasiPassword();

    });

});
