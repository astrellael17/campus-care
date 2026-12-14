
/* ============================================================
   CAMPUSCARE - EDIT ANGGOTA TIM KONSELING
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    // ========================================================
    // 1. IDENTIFIKASI FORMULIR
    // ========================================================

    const form = document.getElementById('mkEditAnggotaForm');

    // Jangan menjalankan script pada halaman lain.
    if (!form) {
        return;
    }

    // ========================================================
    // 2. IDENTIFIKASI INPUT DATA ANGGOTA
    // ========================================================

    const namaInput = document.getElementById('mkNamaLengkap');
    const peranInput = document.getElementById('mkPeran');
    const kualifikasiInput = document.getElementById('mkKualifikasi');
    const bidangInput = document.getElementById('mkBidangLayanan');
    const emailInput = document.getElementById('mkEmail');
    const teleponInput = document.getElementById('mkNomorTelepon');
    const catatanInput = document.getElementById('mkCatatan');

    // ========================================================
    // 3. IDENTIFIKASI ELEMEN FOTO
    // ========================================================

    const fotoInput = document.getElementById('mkFotoAnggota');
    const hapusFotoInput = document.getElementById('mkHapusFoto');

    const ubahFotoButton =
        document.getElementById('mkUbahFotoButton');

    const hapusFotoButton =
        document.getElementById('mkHapusFotoButton');

    const fotoImage =
        document.getElementById('mkEditPhotoImage');

    const fotoInitial =
        document.getElementById('mkEditPhotoInitial');

    const previewImage =
        document.getElementById('mkPreviewAvatarImage');

    const previewInitial =
        document.getElementById('mkPreviewAvatarInitial');

    const fileName =
        document.getElementById('mkPhotoFileName');

    const photoError =
        document.getElementById('mkPhotoError');

    const saveButton =
        form.querySelector('.mk-edit-save-button');

    // ========================================================
    // 4. KONFIGURASI FOTO
    // ========================================================

    const MAX_FOTO = 5 * 1024 * 1024;

    const MIME_VALID = [
        'image/jpeg',
        'image/png'
    ];

    const EKSTENSI_VALID = /\.(jpg|jpeg|png)$/i;

    // Foto awal diperoleh dari atribut src
    // pada gambar yang dihasilkan Blade.

    const fotoAwal = fotoImage?.getAttribute('src') || '';

    let objectUrl = null;

    let sedangMenyimpan = false;

    // ========================================================
    // 5. HELPER PRATINJAU TEKS
    // ========================================================

    function setPreview(id, value) {
        const element = document.getElementById(id);

        if (!element) {
            return;
        }

        const hasil = String(value ?? '').trim();

        element.textContent = hasil || 'Belum diisi';
    }

    // ========================================================
    // 6. MEMBUAT INISIAL NAMA ANGGOTA
    // ========================================================

    function buatInisial(nama) {
        const kata = String(nama ?? '')
            .trim()
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2);

        const inisial = kata
            .map(function (item) {
                return item.charAt(0);
            })
            .join('')
            .toUpperCase();

        return inisial || '?';
    }

    // ========================================================
    // 7. MEMPERBARUI PRATINJAU DATA
    // ========================================================

    function updatePreviewData() {
        const nama = namaInput?.value || '';

        setPreview('mkPreviewNama', nama);

        setPreview(
            'mkPreviewKualifikasi',
            kualifikasiInput?.value
        );

        setPreview(
            'mkPreviewBidang',
            bidangInput?.value
        );

        setPreview(
            'mkPreviewEmail',
            emailInput?.value
        );

        setPreview(
            'mkPreviewTelepon',
            teleponInput?.value
        );

        setPreview(
            'mkPreviewCatatan',
            catatanInput?.value
        );

        const labelPeran =
            peranInput?.selectedOptions?.[0]
                ?.textContent?.trim() || '';

        setPreview('mkPreviewPeran', labelPeran);

        const inisial = buatInisial(nama);

        if (fotoInitial) {
            fotoInitial.textContent = inisial;
        }

        if (previewInitial) {
            previewInitial.textContent = inisial;
        }
    }

    // ========================================================
    // 8. EVENT PRATINJAU DATA
    // ========================================================

    [
        namaInput,
        kualifikasiInput,
        bidangInput,
        emailInput,
        teleponInput,
        catatanInput
    ].forEach(function (input) {
        input?.addEventListener(
            'input',
            updatePreviewData
        );
    });

    peranInput?.addEventListener(
        'change',
        updatePreviewData
    );

    // ========================================================
    // 9. MENAMPILKAN PESAN ERROR FOTO
    // ========================================================

    function tampilkanError(pesan) {
        if (photoError) {
            photoError.textContent = pesan || '';
            photoError.hidden = !pesan;
        }

        if (fotoInput) {
            fotoInput.setCustomValidity(pesan || '');
        }
    }

    // ========================================================
    // 10. MEMBERSIHKAN OBJECT URL FOTO
    // ========================================================

    function bersihkanObjectUrl() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
    }

    // ========================================================
    // 11. MENAMPILKAN FOTO PADA DUA AREA
    // ========================================================

    function tampilkanFoto(src) {
        const memilikiFoto = Boolean(src);

        [fotoImage, previewImage].forEach(function (image) {
            if (!image) {
                return;
            }

            image.hidden = !memilikiFoto;

            if (memilikiFoto) {
                image.src = src;
            } else {
                image.removeAttribute('src');
            }
        });

        if (fotoInitial) {
            fotoInitial.hidden = memilikiFoto;
        }

        if (previewInitial) {
            previewInitial.hidden = memilikiFoto;
        }
    }

    // ========================================================
    // 12. VALIDASI FILE FOTO
    // ========================================================

    function validasiFoto(file) {
        if (!file) {
            return 'Pilih foto terlebih dahulu.';
        }

        const ekstensiValid =
            EKSTENSI_VALID.test(file.name);

        const tipeValid =
            MIME_VALID.includes(file.type);

        if (!ekstensiValid || !tipeValid) {
            return (
                'Foto harus berformat JPG, JPEG, atau PNG.'
            );
        }

        if (file.size === 0) {
            return 'File foto tidak boleh kosong.';
        }

        if (file.size > MAX_FOTO) {
            return 'Ukuran foto maksimal 5 MB.';
        }

        return '';
    }

    // ========================================================
    // 13. TOMBOL UBAH FOTO
    // ========================================================

    ubahFotoButton?.addEventListener(
        'click',
        function () {
            if (sedangMenyimpan) {
                return;
            }

            fotoInput?.click();
        }
    );

    // ========================================================
    // 14. PEMILIHAN FOTO BARU
    // ========================================================

    fotoInput?.addEventListener(
        'change',
        function () {
            const file = fotoInput.files?.[0];

            tampilkanError('');

            // Jika pengguna membatalkan dialog
            // pemilihan file, tidak ada perubahan.

            if (!file) {
                return;
            }

            const pesanError = validasiFoto(file);

            if (pesanError) {
                fotoInput.value = '';

                tampilkanError(pesanError);

                return;
            }

            // Hapus URL pratinjau sebelumnya
            // agar tidak terjadi memory leak.

            bersihkanObjectUrl();

            objectUrl = URL.createObjectURL(file);

            tampilkanFoto(objectUrl);

            // Pemilihan foto baru membatalkan
            // permintaan penghapusan foto.

            if (hapusFotoInput) {
                hapusFotoInput.value = '0';
            }

            if (fileName) {
                fileName.textContent = file.name;
            }
        }
    );

    // ========================================================
    // 15. TOMBOL HAPUS FOTO
    // ========================================================

    hapusFotoButton?.addEventListener(
        'click',
        function () {
            if (sedangMenyimpan) {
                return;
            }

            bersihkanObjectUrl();

            // Batalkan file baru yang dipilih.

            if (fotoInput) {
                fotoInput.value = '';
            }

            // Penanda untuk controller Laravel.
            // Penghapusan baru terjadi setelah
            // penyimpanan berhasil di server.

            if (hapusFotoInput) {
                hapusFotoInput.value = '1';
            }

            if (fileName) {
                fileName.textContent =
                    'Foto akan dihapus setelah perubahan berhasil disimpan.';
            }

            tampilkanError('');

            tampilkanFoto(null);
        }
    );

    // ========================================================
    // 16. FALLBACK FOTO GAGAL DIMUAT
    // ========================================================

    fotoImage?.addEventListener(
        'error',
        function () {
            if (fotoImage.getAttribute('src')) {
                tampilkanFoto(null);
            }
        }
    );

    previewImage?.addEventListener(
        'error',
        function () {
            if (previewImage.getAttribute('src')) {
                tampilkanFoto(null);
            }
        }
    );

    // ========================================================
    // 17. VALIDASI DAN PENYIMPANAN FORMULIR
    // ========================================================

    form.addEventListener(
        'submit',
        function (event) {
            // Hindari submit berulang.

            if (sedangMenyimpan) {
                event.preventDefault();
                return;
            }

            const file = fotoInput?.files?.[0];

            // Validasi kembali foto sebelum submit.

            if (file) {
                const pesanError = validasiFoto(file);

                if (pesanError) {
                    event.preventDefault();

                    tampilkanError(pesanError);

                    fotoInput?.reportValidity();

                    return;
                }
            }

            // Pertahankan validasi HTML5
            // untuk seluruh input formulir.

            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
                return;
            }

            // Formulir tetap dikirim secara
            // normal melalui Laravel.
            //
            // Token CSRF dan method PUT
            // sudah tersedia pada Blade.

            sedangMenyimpan = true;

            if (saveButton) {
                saveButton.disabled = true;
                saveButton.setAttribute(
                    'aria-busy',
                    'true'
                );
            }

            if (ubahFotoButton) {
                ubahFotoButton.disabled = true;
            }

            if (hapusFotoButton) {
                hapusFotoButton.disabled = true;
            }
        }
    );

    // ========================================================
    // 18. KONDISI AWAL HALAMAN
    // ========================================================

    updatePreviewData();

    if (hapusFotoInput?.value === '1') {
        tampilkanFoto(null);
    } else {
        tampilkanFoto(fotoAwal);
    }

    // ========================================================
    // 19. MEMBERSIHKAN OBJECT URL
    // ========================================================

    window.addEventListener(
        'pagehide',
        bersihkanObjectUrl
    );

    // ========================================================
    // 20. PULIHKAN TOMBOL SAAT KEMBALI DARI BFCACHE
    // ========================================================

    window.addEventListener(
        'pageshow',
        function (event) {
            if (!event.persisted) {
                return;
            }

            sedangMenyimpan = false;

            if (saveButton) {
                saveButton.disabled = false;
                saveButton.removeAttribute('aria-busy');
            }

            if (ubahFotoButton) {
                ubahFotoButton.disabled = false;
            }

            if (hapusFotoButton) {
                hapusFotoButton.disabled = false;
            }
        }
    );
});
