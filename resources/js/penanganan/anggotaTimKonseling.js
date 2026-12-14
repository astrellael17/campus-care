/* ============================================================
   CAMPUSCARE - ANGGOTA TIM KONSELING
   ============================================================ */
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    // ========================================================
    // 1. NOTIFIKASI SUKSES DAN REDIRECT OTOMATIS
    // ========================================================

    const successToast = document.getElementById(
        'taSaveSuccessToast'
    );

    if (successToast) {
        const redirectUrl = successToast.dataset.redirectUrl;

        // Redirect hanya dijalankan setelah server
        // berhasil menyimpan data dan mengirim flash session.
        if (redirectUrl) {
            window.setTimeout(function () {
                window.location.replace(redirectUrl);
            }, 5000);
        }
    }

    // ========================================================
    // 2. NOTIFIKASI UMUM (TANPA REDIRECT)
    // ========================================================

    document.querySelectorAll('[data-ta-toast]').forEach(function (toast) {

        // Popup redirect ditangani secara terpisah.
        if (toast.id === 'taSaveSuccessToast') {
            return;
        }

        const closeButton = toast.querySelector(
            '[data-ta-toast-close]'
        );

        const duration = Number(
            toast.dataset.toastDuration || 5000
        );

        let timer = window.setTimeout(hideToast, duration);

        function hideToast() {
            if (toast.classList.contains('is-hiding')) {
                return;
            }

            toast.classList.add('is-hiding');

            window.setTimeout(function () {
                toast.remove();
            }, 250);
        }

        if (closeButton) {
            closeButton.addEventListener('click', function () {
                window.clearTimeout(timer);
                hideToast();
            });
        }
    });

    // ========================================================
    // 3. INISIALISASI FORM ANGGOTA
    // ========================================================

    const forms = document.querySelectorAll(
        '[data-team-member-form]'
    );

    forms.forEach(function (form) {
        if (form.dataset.initialized === '1') {
            return;
        }

        form.dataset.initialized = '1';

        const namaLengkap = form.querySelector(
            '[name="nama_lengkap"]'
        );

        const peran = form.querySelector(
            '[name="peran"]'
        );

        const email = form.querySelector(
            '[name="email"]'
        );

        const foto = form.querySelector(
            '[name="foto"]'
        );

        const fotoPreview = form.querySelector(
            '[data-photo-preview]'
        );

        const fotoEmpty = form.querySelector(
            '[data-photo-empty]'
        );

        const fotoError = form.querySelector(
            '[data-photo-error]'
        );

        const fotoButtonText = form.querySelector(
            '[data-photo-button-text]'
        );

        const saveButton = form.querySelector(
            '[data-team-member-save]'
        );

        const teksAwal = saveButton
            ? saveButton.textContent.trim()
            : 'Simpan Anggota';

        let sedangMenyimpan = false;
        let previewUrl = null;

        // ====================================================
        // 4. VALIDASI FOTO
        // ====================================================

        function validasiFoto(file) {
            if (!file) {
                return '';
            }

            const formatDiizinkan = [
                'image/jpeg',
                'image/png',
            ];

            if (!formatDiizinkan.includes(file.type)) {
                return 'Foto harus berformat JPG, JPEG, atau PNG.';
            }

            if (file.size > 5 * 1024 * 1024) {
                return 'Ukuran foto maksimal 5 MB.';
            }

            return '';
        }

        function hapusPreviewLama() {
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }
        }

        function tampilkanFoto() {
            if (!foto) {
                return;
            }

            const file = foto.files?.[0] || null;
            const pesanError = validasiFoto(file);

            foto.setCustomValidity(pesanError);

            if (fotoError) {
                fotoError.textContent = pesanError;
            }

            hapusPreviewLama();

            if (pesanError || !file) {
                if (fotoPreview) {
                    fotoPreview.hidden = true;
                    fotoPreview.removeAttribute('src');
                }

                if (fotoEmpty) {
                    fotoEmpty.hidden = false;
                }

                if (fotoButtonText) {
                    fotoButtonText.textContent = 'Pilih Foto';
                }

                return;
            }

            previewUrl = URL.createObjectURL(file);

            if (fotoPreview) {
                fotoPreview.src = previewUrl;
                fotoPreview.hidden = false;
            }

            if (fotoEmpty) {
                fotoEmpty.hidden = true;
            }

            if (fotoButtonText) {
                fotoButtonText.textContent = 'Ganti Foto';
            }
        }

        if (foto) {
            foto.addEventListener('change', tampilkanFoto);
        }

        // ====================================================
        // 5. BERSIHKAN PESAN VALIDASI
        // ====================================================

        form.querySelectorAll(
            'input, select, textarea'
        ).forEach(function (field) {

            if (field === foto) {
                return;
            }

            function bersihkanValidasi() {
                field.setCustomValidity('');
                field.removeAttribute('aria-invalid');
            }

            field.addEventListener(
                'input',
                bersihkanValidasi
            );

            field.addEventListener(
                'change',
                bersihkanValidasi
            );
        });

        // ====================================================
        // 6. VALIDASI DAN SIMPAN FORM
        // ====================================================

        form.addEventListener('submit', function (event) {

            // Cegah pengiriman form ganda.
            if (sedangMenyimpan) {
                event.preventDefault();
                return;
            }

            // Validasi nama lengkap.
            if (!namaLengkap?.value.trim()) {
                event.preventDefault();

                if (namaLengkap) {
                    namaLengkap.setCustomValidity(
                        'Nama lengkap wajib diisi.'
                    );

                    namaLengkap.reportValidity();
                    namaLengkap.focus();
                }

                return;
            }

            // Validasi peran anggota.
            if (!['psikolog', 'pendamping'].includes(
                peran?.value
            )) {
                event.preventDefault();

                if (peran) {
                    peran.setCustomValidity(
                        'Silakan pilih peran anggota tim.'
                    );

                    peran.reportValidity();
                    peran.focus();
                }

                return;
            }

            // Hapus spasi di awal dan akhir input.
            form.querySelectorAll(
                'input[type="text"], ' +
                'input[type="email"], ' +
                'input[type="tel"], ' +
                'textarea'
            ).forEach(function (field) {
                field.value = field.value.trim();
            });

            // Validasi email.
            if (email?.value && !email.checkValidity()) {
                event.preventDefault();

                email.reportValidity();
                email.focus();

                return;
            }

            // Validasi ukuran dan format foto.
            if (foto) {
                const pesanError = validasiFoto(
                    foto.files?.[0] || null
                );

                foto.setCustomValidity(pesanError);

                if (fotoError) {
                    fotoError.textContent = pesanError;
                }

                if (pesanError) {
                    event.preventDefault();

                    foto.reportValidity();
                    foto.focus();

                    return;
                }
            }

            // Validasi HTML keseluruhan.
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();

                return;
            }

            // =================================================
            // 7. LOADING TOMBOL SIMPAN
            // =================================================

            sedangMenyimpan = true;

            form.setAttribute('aria-busy', 'true');

            if (saveButton) {
                saveButton.disabled = true;
                saveButton.textContent = 'Menyimpan...';
                saveButton.classList.add('is-loading');
            }

            // Form dikirim secara normal ke Laravel.
            // Popup hanya akan muncul jika proses berhasil.
        });

        // ====================================================
        // 8. PULIHKAN STATE SAAT KEMBALI KE HALAMAN
        // ====================================================

        window.addEventListener('pageshow', function (event) {

            if (!event.persisted) {
                return;
            }

            sedangMenyimpan = false;

            form.removeAttribute('aria-busy');

            if (saveButton) {
                saveButton.disabled = false;
                saveButton.textContent = teksAwal;
                saveButton.classList.remove('is-loading');
            }
        });

        // ====================================================
        // 9. BERSIHKAN OBJECT URL FOTO
        // ====================================================

        window.addEventListener('pagehide', function () {
            hapusPreviewLama();
        });
    });
});
