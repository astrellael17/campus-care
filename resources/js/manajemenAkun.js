/* ============================================================
   CAMPUSCARE - MANAJEMEN AKUN
   Administrator & Super Admin
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    'use strict';

    // =====================================================
    // 1. IDENTIFIKASI HALAMAN
    // =====================================================

    const halaman = document.getElementById(
        'manajemenAkunPage'
    );

    if (!halaman) {
        return;
    }


    // =====================================================
    // 2. NOTIFIKASI
    // =====================================================

    halaman.querySelectorAll(
        '[data-ma-alert-close]'
    ).forEach(function (tombol) {

        tombol.addEventListener('click', function () {

            const notifikasi = tombol.closest('.ma-alert');

            if (notifikasi) {
                notifikasi.remove();
            }

        });

    });


    // =====================================================
    // 3. REFERENSI ELEMEN MODAL
    // =====================================================

    const overlay = document.getElementById(
        'maConfirmOverlay'
    );

    const dialog = overlay?.querySelector(
        '.ma-confirm-dialog'
    );

    const form = document.getElementById(
        'maConfirmForm'
    );

    const title = document.getElementById(
        'maConfirmTitle'
    );

    const description = document.getElementById(
        'maConfirmDescription'
    );

    const userName = document.getElementById(
        'maConfirmUserName'
    );

    const note = document.getElementById(
        'maConfirmNote'
    );

    const icon = document.getElementById(
        'maConfirmIcon'
    );

    const cancelButton = document.getElementById(
        'maConfirmCancel'
    );

    const submitButton = document.getElementById(
        'maConfirmSubmit'
    );


    // Pastikan seluruh elemen modal tersedia.

    if (
        !overlay ||
        !dialog ||
        !form ||
        !title ||
        !description ||
        !userName ||
        !note ||
        !icon ||
        !cancelButton ||
        !submitButton
    ) {
        return;
    }


    // =====================================================
    // 4. STATUS MODAL DAN FORMULIR
    // =====================================================

    let lastTrigger = null;

    let sedangSubmit = false;

    let statusUrlAktif = null;


    // =====================================================
    // 5. MEMBUKA MODAL KONFIRMASI
    // =====================================================

    function bukaKonfirmasi(tombol) {

        if (sedangSubmit) {
            return;
        }


        // Ambil informasi akun dari Blade.

        const nama =
            tombol.dataset.userName || 'Pengguna';

        const sedangAktif =
            tombol.dataset.userActive === '1';

        const statusUrl =
            tombol.dataset.statusUrl;


        // Pastikan endpoint perubahan status tersedia.

        if (!statusUrl) {
            return;
        }


        // Simpan tombol yang membuka modal.

        lastTrigger = tombol;

        statusUrlAktif = statusUrl;


        // Tentukan endpoint formulir.

        form.action = statusUrlAktif;


        // Tampilkan nama akun.

        userName.textContent = nama;


        // Reset tampilan modal sebelumnya.

        icon.classList.remove('is-activate');

        submitButton.classList.remove('is-activate');

        submitButton.disabled = false;

        cancelButton.disabled = false;


        // ==============================================
        // A. KONFIRMASI NONAKTIFKAN AKUN
        // ==============================================

        if (sedangAktif) {

            title.textContent =
                'Nonaktifkan Akun?';

            description.textContent =
                'Apakah Anda yakin ingin menonaktifkan akun pengguna berikut?';

            note.textContent =
                'Pengguna tidak dapat mengakses CampusCare selama akun berstatus nonaktif. Data dan riwayat akun tetap tersimpan.';

            submitButton.textContent =
                'Ya, Nonaktifkan';

        } else {

            // ==========================================
            // B. KONFIRMASI AKTIFKAN AKUN
            // ==========================================

            title.textContent =
                'Aktifkan Akun?';

            description.textContent =
                'Apakah Anda yakin ingin mengaktifkan kembali akun pengguna berikut?';

            note.textContent =
                'Setelah diaktifkan, pengguna dapat kembali mengakses CampusCare sesuai hak akses yang dimilikinya.';

            submitButton.textContent =
                'Ya, Aktifkan';


            // Gunakan warna hijau untuk aktivasi akun.

            icon.classList.add(
                'is-activate'
            );

            submitButton.classList.add(
                'is-activate'
            );

        }


        // Tampilkan modal.

        overlay.hidden = false;


        // Cegah halaman belakang ikut bergulir.

        document.body.classList.add(
            'ma-confirm-open'
        );


        // Fokus awal pada tombol Batal.

        cancelButton.focus();

    }


    // =====================================================
    // 6. MENUTUP MODAL KONFIRMASI
    // =====================================================

    function tutupKonfirmasi() {

        // Modal tidak dapat ditutup ketika
        // perubahan status sedang diproses.

        if (sedangSubmit) {
            return;
        }


        overlay.hidden = true;


        // Aktifkan kembali scroll halaman.

        document.body.classList.remove(
            'ma-confirm-open'
        );


        // Reset endpoint formulir.

        statusUrlAktif = null;

        form.removeAttribute('action');


        // Kembalikan fokus ke tombol sebelumnya.

        if (
            lastTrigger &&
            lastTrigger.isConnected &&
            typeof lastTrigger.focus === 'function'
        ) {
            lastTrigger.focus();
        }


        lastTrigger = null;

    }


    // =====================================================
    // 7. TOMBOL AKTIFKAN / NONAKTIFKAN AKUN
    // =====================================================

    halaman.querySelectorAll(
        '[data-ma-status-button]'
    ).forEach(function (tombol) {

        tombol.addEventListener(
            'click',
            function () {

                bukaKonfirmasi(tombol);

            }
        );

    });


    // =====================================================
    // 8. TOMBOL BATAL
    // =====================================================

    cancelButton.addEventListener(
        'click',
        function () {

            tutupKonfirmasi();

        }
    );


    // =====================================================
    // 9. KLIK DI LUAR MODAL
    // =====================================================

    overlay.addEventListener(
        'click',
        function (event) {

            if (event.target === overlay) {

                tutupKonfirmasi();

            }

        }
    );


    // =====================================================
    // 10. AKSESIBILITAS KEYBOARD
    // =====================================================

    document.addEventListener(
        'keydown',
        function (event) {

            // Abaikan ketika modal tidak ditampilkan.

            if (overlay.hidden) {
                return;
            }


            // ==========================================
            // A. TOMBOL ESCAPE
            // ==========================================

            if (event.key === 'Escape') {

                event.preventDefault();

                tutupKonfirmasi();

                return;

            }


            // ==========================================
            // B. PENGELOLAAN FOKUS TOMBOL TAB
            // ==========================================

            if (event.key === 'Tab') {

                const fokusElemen = Array.from(

                    dialog.querySelectorAll(
                        'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href]'
                    )

                ).filter(function (elemen) {

                    return elemen.getClientRects().length > 0
                        && elemen.tabIndex >= 0;

                });


                // Jika tidak ada elemen yang dapat difokuskan.

                if (fokusElemen.length === 0) {

                    event.preventDefault();

                    dialog.focus();

                    return;

                }


                const pertama = fokusElemen[0];

                const terakhir = fokusElemen[
                    fokusElemen.length - 1
                ];


                // Pastikan fokus tetap berada dalam modal.

                if (!fokusElemen.includes(document.activeElement)) {

                    event.preventDefault();

                    if (event.shiftKey) {
                        terakhir.focus();
                    } else {
                        pertama.focus();
                    }

                    return;

                }


                // Shift + Tab dari elemen pertama.

                if (
                    event.shiftKey &&
                    document.activeElement === pertama
                ) {

                    event.preventDefault();

                    terakhir.focus();

                } else if (
                    !event.shiftKey &&
                    document.activeElement === terakhir
                ) {

                    // Tab dari elemen terakhir.

                    event.preventDefault();

                    pertama.focus();

                }

            }

        }
    );


    // =====================================================
    // 11. PROSES PENYIMPANAN STATUS AKUN
    // =====================================================

    form.addEventListener(
        'submit',
        function (event) {

            // Cegah pengiriman formulir berulang.

            if (sedangSubmit) {

                event.preventDefault();

                return;

            }


            // Pastikan endpoint tujuan tersedia.

            if (!statusUrlAktif || overlay.hidden) {

                event.preventDefault();

                return;

            }


            // Pastikan CSRF token Laravel tersedia.

            const tokenInput = form.querySelector(
                'input[name="_token"]'
            );

            if (!tokenInput || !tokenInput.value) {

                event.preventDefault();

                title.textContent =
                    'Sesi Formulir Tidak Valid';

                description.textContent =
                    'Token keamanan tidak tersedia. Silakan tutup jendela ini dan muat ulang halaman.';

                submitButton.disabled = true;

                cancelButton.focus();

                return;

            }


            // ==========================================
            // AKTIFKAN STATUS LOADING
            // ==========================================

            sedangSubmit = true;


            // Nonaktifkan tombol untuk mencegah
            // pengiriman ganda.

            submitButton.disabled = true;

            cancelButton.disabled = true;


            // Ubah label tombol.

            submitButton.textContent =
                'Memproses...';


            // Pindahkan fokus ketika tombol dinonaktifkan.

            dialog.focus();


            // Form diteruskan secara normal ke Laravel
            // menggunakan POST dengan method PATCH.
            //
            // Seluruh proses validasi dan otorisasi
            // tetap ditangani oleh controller.

        }
    );


    // =====================================================
    // 12. PULIHKAN KONDISI HALAMAN
    // =====================================================

    // Menangani kondisi ketika pengguna kembali
    // ke halaman melalui tombol Back browser.

    window.addEventListener(
        'pageshow',
        function () {

            sedangSubmit = false;

            statusUrlAktif = null;

            lastTrigger = null;


            // Kembalikan kondisi tombol.

            submitButton.disabled = false;

            cancelButton.disabled = false;

            submitButton.textContent =
                'Konfirmasi';


            // Reset tampilan modal.

            icon.classList.remove(
                'is-activate'
            );

            submitButton.classList.remove(
                'is-activate'
            );


            // Sembunyikan modal.

            overlay.hidden = true;


            // Reset endpoint formulir.

            form.removeAttribute('action');


            // Pulihkan scroll halaman.

            document.body.classList.remove(
                'ma-confirm-open'
            );

        }
    );

});
