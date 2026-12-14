/* ============================================================
   CAMPUSCARE - MANAJEMEN PENDAMPINGAN
   ============================================================ */

import { jsPDF } from 'jspdf';

document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    // ========================================================
    // 1. KONFIGURASI DAN ELEMEN UTAMA
    // ========================================================

    const TOAST_DURATION = 5000;
    const POPUP_DURATION = 3000;

    const formSedangDiproses = new Set();

    const formJadwal = document.getElementById('ccJadwalForm');

    const formKelolaStatus = document.getElementById(
        'ccKelolaStatusForm'
    );

    const halamanJadwal = document.getElementById(
        'ccFormJadwal'
    );

    const halamanKelola = document.getElementById(
        'ccKelolaStatus'
    );

    const panelKonsultasi = document.querySelector(
        '.mk-panel'
    );

    // ========================================================
    // 2. POPUP SUKSES DAN REDIRECT 3 DETIK
    // ========================================================

    const popupBerhasil = document.getElementById(
        'popupBerhasilKonsultasi'
    );

    if (popupBerhasil) {

        const redirectUrl =
            popupBerhasil.dataset.redirectUrl;

        const delay = Number(
            popupBerhasil.dataset.redirectDelay
        );

        const durasi =
            Number.isFinite(delay) && delay > 0
                ? delay
                : POPUP_DURATION;

        if (redirectUrl) {

            try {

                const tujuan = new URL(
                    redirectUrl,
                    window.location.origin
                );

                if (
                    tujuan.origin === window.location.origin
                ) {

                    window.setTimeout(function () {

                        window.location.replace(
                            tujuan.href
                        );

                    }, durasi);

                }

            } catch (error) {

                console.error(
                    'URL redirect pendampingan tidak valid.',
                    error
                );

            }

        } else {

            window.setTimeout(function () {

                popupBerhasil.remove();

            }, durasi);

        }
    }

    // ========================================================
    // 3. INISIALISASI HALAMAN
    // ========================================================

    const halamanAktif =
        halamanJadwal ||
        halamanKelola ||
        panelKonsultasi;

    if (!halamanAktif) {
        return;
    }

    if (
        halamanAktif.dataset.mkInitialized === '1'
    ) {
        return;
    }

    halamanAktif.dataset.mkInitialized = '1';

    // ========================================================
    // 4. HELPER DIALOG DAN FORM
    // ========================================================

    function bukaDialog(dialog) {

        if (
            !dialog ||
            dialog.open ||
            typeof dialog.showModal !== 'function'
        ) {
            return;
        }

        dialog.showModal();
    }

    function tutupDialog(dialog) {

        if (
            dialog &&
            dialog.open &&
            typeof dialog.close === 'function'
        ) {

            dialog.close();

        }
    }

    function pasangTutupBackdrop(dialog) {

        if (!dialog) {
            return;
        }

        dialog.addEventListener(
            'click',
            function (event) {

                if (event.target === dialog) {

                    tutupDialog(dialog);

                }

            }
        );
    }

    function setFormLoading(
        form,
        tombol,
        teksLoading
    ) {

        if (
            !form ||
            formSedangDiproses.has(form)
        ) {
            return false;
        }

        formSedangDiproses.add(form);

        form.setAttribute(
            'aria-busy',
            'true'
        );

        if (tombol) {

            tombol.dataset.originalText =
                tombol.textContent.trim();

            tombol.disabled = true;

            tombol.textContent = teksLoading;

        }

        return true;
    }

    function prosesForm(
        form,
        tombol,
        teksLoading
    ) {

        if (!form) {
            return;
        }

        if (
            !setFormLoading(
                form,
                tombol,
                teksLoading
            )
        ) {
            return;
        }

        HTMLFormElement.prototype.submit.call(
            form
        );
    }

    // ========================================================
    // 5. VALIDASI TAMBAH / EDIT JADWAL
    // ========================================================

    if (formJadwal) {

        const anggotaTim =
            formJadwal.querySelector(
                '[name="tim_konseling_id"]'
            );

        const metode =
            formJadwal.querySelector(
                '[name="metode"]'
            );

        const lokasi =
            formJadwal.querySelector(
                '[name="lokasi"]'
            );

        const linkMeeting =
            formJadwal.querySelector(
                '[name="link_meeting"]'
            );

        const jamMulai =
            formJadwal.querySelector(
                '[name="jam_mulai"]'
            );

        const jamSelesai =
            formJadwal.querySelector(
                '[name="jam_selesai"]'
            );

        const kuota =
            formJadwal.querySelector(
                '[name="kuota"]'
            );

        const tombolSimpan =
            formJadwal.querySelector(
                '[data-jadwal-save]'
            );

        // ====================================================
        // VALIDASI ANGGOTA TIM
        // ====================================================

        function validasiAnggota() {

            if (!anggotaTim) {
                return true;
            }

            anggotaTim.setCustomValidity('');

            if (!anggotaTim.value) {

                anggotaTim.setCustomValidity(
                    'Silakan pilih anggota tim pendampingan.'
                );

                return false;

            }

            return true;
        }

        // ====================================================
        // VALIDASI LOKASI
        // ====================================================

        function validasiLokasi() {

            if (!lokasi) {
                return true;
            }

            lokasi.setCustomValidity('');

            const metodeDipilih =
                metode?.value || 'tatap_muka';

            if (
                metodeDipilih === 'tatap_muka' &&
                !lokasi.value.trim()
            ) {

                lokasi.setCustomValidity(
                    'Lokasi wajib diisi untuk pendampingan tatap muka.'
                );

                return false;

            }

            return true;
        }

        // ====================================================
        // PERBARUI METODE
        // ====================================================

        function perbaruiMetode() {

            const metodeDipilih =
                metode?.value || 'tatap_muka';

            if (lokasi) {

                lokasi.required =
                    metodeDipilih === 'tatap_muka';

            }

            if (linkMeeting) {

                linkMeeting.required = false;

            }

            validasiLokasi();
        }

        // ====================================================
        // VALIDASI JAM PENDAMPINGAN
        // ====================================================

        function validasiJam() {

            if (
                !jamMulai ||
                !jamSelesai
            ) {
                return true;
            }

            jamSelesai.setCustomValidity('');

            if (
                jamMulai.value &&
                jamSelesai.value &&
                jamSelesai.value <= jamMulai.value
            ) {

                jamSelesai.setCustomValidity(
                    'Jam selesai harus lebih besar daripada jam mulai.'
                );

                return false;

            }

            return true;
        }

        // ====================================================
        // VALIDASI KUOTA
        // ====================================================

        function validasiKuota() {

            if (!kuota) {
                return true;
            }

            kuota.setCustomValidity('');

            const nilai = Number(
                kuota.value
            );

            if (
                kuota.value === '' ||
                !Number.isInteger(nilai) ||
                nilai < 1 ||
                nilai > 50
            ) {

                kuota.setCustomValidity(
                    'Kuota peserta harus berupa angka bulat antara 1 sampai 50.'
                );

                return false;

            }

            return true;
        }

        // ====================================================
        // EVENT FORM JADWAL
        // ====================================================

        anggotaTim?.addEventListener(
            'change',
            validasiAnggota
        );

        metode?.addEventListener(
            'change',
            perbaruiMetode
        );

        lokasi?.addEventListener(
            'input',
            validasiLokasi
        );

        jamMulai?.addEventListener(
            'input',
            validasiJam
        );

        jamSelesai?.addEventListener(
            'input',
            validasiJam
        );

        kuota?.addEventListener(
            'input',
            validasiKuota
        );

        // ====================================================
        // SUBMIT FORM JADWAL
        // ====================================================

        formJadwal.addEventListener(
            'submit',
            function (event) {

                if (
                    formSedangDiproses.has(formJadwal)
                ) {

                    event.preventDefault();

                    return;

                }

                const anggotaValid =
                    validasiAnggota();

                const lokasiValid =
                    validasiLokasi();

                const jamValid =
                    validasiJam();

                const kuotaValid =
                    validasiKuota();

                if (
                    !anggotaValid ||
                    !lokasiValid ||
                    !jamValid ||
                    !kuotaValid ||
                    !formJadwal.checkValidity()
                ) {

                    event.preventDefault();

                    formJadwal.reportValidity();

                    return;

                }

                setFormLoading(
                    formJadwal,
                    tombolSimpan,
                    'Menyimpan...'
                );

            }
        );

        perbaruiMetode();

        validasiJam();
    }

    // ========================================================
    // 6. KONFIRMASI HAPUS ANGGOTA
    // ========================================================

    const dialogHapusAnggota =
        document.getElementById(
            'mkDeleteMemberDialog'
        );

    const pesanHapusAnggota =
        document.getElementById(
            'mkDeleteMemberMessage'
        );

    const batalHapusAnggota =
        document.getElementById(
            'mkDeleteMemberCancel'
        );

    const konfirmasiHapusAnggota =
        document.getElementById(
            'mkDeleteMemberConfirm'
        );

    if (
        dialogHapusAnggota &&
        pesanHapusAnggota &&
        batalHapusAnggota &&
        konfirmasiHapusAnggota
    ) {

        let formAnggotaTerpilih = null;

        document.querySelectorAll(
            '.mk-team-delete-form'
        ).forEach(function (form) {

            form.addEventListener(
                'submit',
                function (event) {

                    event.preventDefault();

                    if (
                        formSedangDiproses.has(form)
                    ) {
                        return;
                    }

                    formAnggotaTerpilih = form;

                    const namaAnggota =
                        form.dataset.memberName ||
                        'anggota tim ini';

                    pesanHapusAnggota.textContent =
                        'Apakah Anda yakin ingin menghapus data ' +
                        namaAnggota +
                        '? Data akan dihapus secara permanen ' +
                        'jika anggota belum memiliki jadwal ' +
                        'atau riwayat pendampingan.';

                    bukaDialog(
                        dialogHapusAnggota
                    );

                }
            );

        });

        batalHapusAnggota.addEventListener(
            'click',
            function () {

                formAnggotaTerpilih = null;

                tutupDialog(
                    dialogHapusAnggota
                );

            }
        );

        konfirmasiHapusAnggota.addEventListener(
            'click',
            function () {

                if (!formAnggotaTerpilih) {
                    return;
                }

                const form =
                    formAnggotaTerpilih;

                formAnggotaTerpilih = null;

                prosesForm(
                    form,
                    konfirmasiHapusAnggota,
                    'Menghapus...'
                );

            }
        );

        dialogHapusAnggota.addEventListener(
            'close',
            function () {

                formAnggotaTerpilih = null;

                konfirmasiHapusAnggota.disabled =
                    false;

                konfirmasiHapusAnggota.textContent =
                    'Hapus';

            }
        );

        pasangTutupBackdrop(
            dialogHapusAnggota
        );
    }

    // ========================================================
    // 7. KONFIRMASI AKTIF / NONAKTIF ANGGOTA
    // ========================================================

    const dialogStatus =
        document.getElementById(
            'mkStatusConfirmDialog'
        );

    const judulStatus =
        document.getElementById(
            'mkStatusDialogTitle'
        );

    const pesanStatus =
        document.getElementById(
            'mkStatusDialogMessage'
        );

    const batalStatus =
        document.getElementById(
            'mkStatusDialogCancel'
        );

    const konfirmasiStatus =
        document.getElementById(
            'mkStatusDialogConfirm'
        );

    if (
        dialogStatus &&
        judulStatus &&
        pesanStatus &&
        batalStatus &&
        konfirmasiStatus
    ) {

        let formStatusTerpilih = null;

        document.querySelectorAll(
            '.mk-team-status-form'
        ).forEach(function (form) {

            form.addEventListener(
                'submit',
                function (event) {

                    event.preventDefault();

                    if (
                        formSedangDiproses.has(form)
                    ) {
                        return;
                    }

                    formStatusTerpilih = form;

                    const namaAnggota =
                        form.dataset.memberName ||
                        'anggota tim ini';

                    const nonaktifkan =
                        form.dataset.nextAction ===
                        'menonaktifkan';

                    judulStatus.textContent =
                        nonaktifkan
                            ? 'Nonaktifkan Anggota?'
                            : 'Aktifkan Anggota?';

                    pesanStatus.textContent =
                        nonaktifkan

                            ? 'Apakah Anda yakin ingin menonaktifkan ' +
                              namaAnggota +
                              '? Status anggota akan berubah menjadi Tidak Aktif.'

                            : 'Apakah Anda yakin ingin mengaktifkan ' +
                              namaAnggota +
                              '? Status anggota akan berubah menjadi Aktif.';

                    konfirmasiStatus.textContent =
                        nonaktifkan
                            ? 'Ya, Nonaktifkan'
                            : 'Ya, Aktifkan';

                    konfirmasiStatus.classList.toggle(
                        'is-activate',
                        !nonaktifkan
                    );

                    bukaDialog(
                        dialogStatus
                    );

                }
            );

        });

        batalStatus.addEventListener(
            'click',
            function () {

                formStatusTerpilih = null;

                tutupDialog(
                    dialogStatus
                );

            }
        );

        konfirmasiStatus.addEventListener(
            'click',
            function () {

                if (!formStatusTerpilih) {
                    return;
                }

                const form =
                    formStatusTerpilih;

                formStatusTerpilih = null;

                prosesForm(
                    form,
                    konfirmasiStatus,
                    'Memproses...'
                );

            }
        );

        dialogStatus.addEventListener(
            'close',
            function () {

                formStatusTerpilih = null;

                konfirmasiStatus.disabled =
                    false;

                konfirmasiStatus.textContent =
                    'Ya, Lanjutkan';

                konfirmasiStatus.classList.remove(
                    'is-activate'
                );

            }
        );

        pasangTutupBackdrop(
            dialogStatus
        );
    }

    // ========================================================
    // 8. KONFIRMASI HAPUS JADWAL
    // ========================================================

    const dialogHapusJadwal =
        document.getElementById(
            'mkJadwalDeleteDialog'
        );

    const pesanHapusJadwal =
        document.getElementById(
            'mkJadwalDeleteMessage'
        );

    const batalHapusJadwal =
        document.getElementById(
            'mkJadwalDeleteCancel'
        );

    const konfirmasiHapusJadwal =
        document.getElementById(
            'mkJadwalDeleteConfirm'
        );

    if (
        dialogHapusJadwal &&
        pesanHapusJadwal &&
        batalHapusJadwal &&
        konfirmasiHapusJadwal
    ) {

        let formJadwalTerpilih = null;

        document.querySelectorAll(
            '.mk-jadwal-delete-form'
        ).forEach(function (form) {

            form.addEventListener(
                'submit',
                function (event) {

                    event.preventDefault();

                    if (
                        formSedangDiproses.has(form)
                    ) {
                        return;
                    }

                    formJadwalTerpilih = form;

                    const namaAnggota =
                        form.dataset.jadwalName ||
                        'anggota tim';

                    const tanggalJadwal =
                        form.dataset.jadwalTanggal ||
                        '-';

                    pesanHapusJadwal.textContent =
                        'Apakah Anda yakin ingin menghapus ' +
                        'jadwal pendampingan ' +
                        namaAnggota +
                        ' pada tanggal ' +
                        tanggalJadwal +
                        '? Jadwal yang sudah memiliki ' +
                        'pemesanan atau riwayat pendampingan ' +
                        'tidak dapat dihapus.';

                    bukaDialog(
                        dialogHapusJadwal
                    );

                }
            );

        });

        batalHapusJadwal.addEventListener(
            'click',
            function () {

                formJadwalTerpilih = null;

                tutupDialog(
                    dialogHapusJadwal
                );

            }
        );

        konfirmasiHapusJadwal.addEventListener(
            'click',
            function () {

                if (!formJadwalTerpilih) {
                    return;
                }

                const form =
                    formJadwalTerpilih;

                formJadwalTerpilih = null;

                prosesForm(
                    form,
                    konfirmasiHapusJadwal,
                    'Menghapus...'
                );

            }
        );

        dialogHapusJadwal.addEventListener(
            'close',
            function () {

                formJadwalTerpilih = null;

                konfirmasiHapusJadwal.disabled =
                    false;

                konfirmasiHapusJadwal.textContent =
                    'Hapus';

            }
        );

        pasangTutupBackdrop(
            dialogHapusJadwal
        );
    }

    // ========================================================
    // 9. VALIDASI STATUS PENDAMPINGAN
    // ========================================================

    if (formKelolaStatus) {

        const statusKonsultasi =
            document.getElementById(
                'ccStatusKonsultasi'
            );

        const hasilKonsultasi =
            document.getElementById(
                'ccHasilKonsultasi'
            );

        const tindakLanjut =
            document.getElementById(
                'ccTindakLanjut'
            );

        const catatanTambahan =
            document.getElementById(
                'ccCatatanTambahan'
            );

        const catatanAdmin =
            formKelolaStatus.querySelector(
                '[name="catatan_admin"]'
            );

        const tombolSimpan =
            formKelolaStatus.querySelector(
                '[data-kelola-save]'
            );

        // ====================================================
        // CEK STATUS SEBELUMNYA
        // ====================================================

        const sudahDijadwalkan = Array.from(
            statusKonsultasi?.options || []
        ).some(function (option) {

            return option.value === 'selesai';

        });

        const hanyaBaca = Boolean(
            statusKonsultasi?.disabled
        );

        // ====================================================
        // HELPER PENGATURAN KOLOM FORM
        // ====================================================

        function aturKolom(
            element,
            tampil,
            wajib = false
        ) {

            if (!element) {
                return;
            }

            const row = element.closest(
                '.cc-kelola-form-row'
            );

            if (row) {

                row.hidden = !tampil;

                row.style.display =
                    tampil ? '' : 'none';

            }

            element.disabled =
                !tampil || hanyaBaca;

            element.required =
                tampil &&
                wajib &&
                !hanyaBaca;

            element.setCustomValidity('');

        }

        // ====================================================
        // PERBARUI TAMPILAN FORM
        // ====================================================

        function perbaruiValidasiStatus() {

            if (
                hanyaBaca ||
                !statusKonsultasi
            ) {
                return;
            }

            const statusDipilih =
                statusKonsultasi.value || '';

            const dibatalkan =
                statusDipilih === 'dibatalkan';

            const selesai =
                statusDipilih === 'selesai';

            const tampilkanHasil =
                sudahDijadwalkan &&
                !dibatalkan;

            // ================================================
            // HASIL PENDAMPINGAN
            // ================================================

            aturKolom(
                hasilKonsultasi,
                tampilkanHasil,
                selesai
            );

            // ================================================
            // TINDAK LANJUT
            // ================================================

            aturKolom(
                tindakLanjut,
                tampilkanHasil,
                selesai
            );

            // ================================================
            // CATATAN TAMBAHAN
            // ================================================

            aturKolom(
                catatanTambahan,
                tampilkanHasil,
                false
            );

            // ================================================
            // ALASAN PEMBATALAN
            // ================================================

            aturKolom(
                catatanAdmin,
                dibatalkan,
                dibatalkan
            );

        }

        // ====================================================
        // EVENT PERUBAHAN STATUS
        // ====================================================

        statusKonsultasi?.addEventListener(
            'change',
            perbaruiValidasiStatus
        );

        // Jalankan ketika halaman pertama kali dibuka.

        perbaruiValidasiStatus();

        // ====================================================
        // RESET PESAN VALIDASI
        // ====================================================

        [
            hasilKonsultasi,
            tindakLanjut,
            catatanTambahan,
            catatanAdmin
        ].forEach(function (element) {

            element?.addEventListener(
                'input',
                function () {

                    element.setCustomValidity('');

                }
            );

        });

        // ====================================================
        // SUBMIT FORM KELOLA STATUS
        // ====================================================

        formKelolaStatus.addEventListener(
            'submit',
            function (event) {

                if (hanyaBaca) {

                    event.preventDefault();

                    return;

                }

                if (
                    formSedangDiproses.has(
                        formKelolaStatus
                    )
                ) {

                    event.preventDefault();

                    return;

                }

                perbaruiValidasiStatus();

                const statusDipilih =
                    statusKonsultasi?.value || '';

                // ============================================
                // VALIDASI PILIHAN STATUS
                // ============================================

                if (
                    statusKonsultasi &&
                    !statusDipilih
                ) {

                    statusKonsultasi.setCustomValidity(
                        'Silakan pilih status pendampingan.'
                    );

                }

                // ============================================
                // VALIDASI PENDAMPINGAN SELESAI
                // ============================================

                if (
                    statusDipilih === 'selesai'
                ) {

                    if (
                        hasilKonsultasi &&
                        !hasilKonsultasi.value.trim()
                    ) {

                        hasilKonsultasi.setCustomValidity(
                            'Hasil pendampingan wajib diisi.'
                        );

                    }

                    if (
                        tindakLanjut &&
                        !tindakLanjut.value.trim()
                    ) {

                        tindakLanjut.setCustomValidity(
                            'Tindak lanjut wajib diisi.'
                        );

                    }

                }

                // ============================================
                // VALIDASI PEMBATALAN
                // ============================================

                if (
                    statusDipilih === 'dibatalkan' &&
                    catatanAdmin &&
                    !catatanAdmin.value.trim()
                ) {

                    catatanAdmin.setCustomValidity(
                        'Alasan pembatalan wajib diisi.'
                    );

                }

                // ============================================
                // CEK VALIDITAS FORM
                // ============================================

                if (
                    !formKelolaStatus.checkValidity()
                ) {

                    event.preventDefault();

                    formKelolaStatus.reportValidity();

                    return;

                }

                // ============================================
                // LOADING TOMBOL SIMPAN
                // ============================================

                setFormLoading(
                    formKelolaStatus,
                    tombolSimpan,
                    'Menyimpan...'
                );

            }
        );

        statusKonsultasi?.addEventListener(
            'change',
            function () {

                statusKonsultasi.setCustomValidity('');

            }
        );

    }

        // ========================================================
    // 10. HELPER PDF PENDAMPINGAN
    // ========================================================

    function normalisasiPdf(nilai) {
        return String(nilai ?? '')
            .replace(/\r\n?/g, '\n')
            .replace(/\u00A0/g, ' ')
            .trim();
    }

    function formatTanggalUnduh(waktu = new Date()) {
        return {
            tanggal: waktu.toLocaleDateString('id-ID', {
                timeZone: 'Asia/Jakarta',
                day: '2-digit',
                month: 'long',
                year: 'numeric'
            }),

            jam: waktu.toLocaleTimeString('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            }) + ' WIB'
        };
    }

    function cariDokumenRiwayat(button) {
        const item = button.closest(
            '.cc-kelola-history-item'
        );

        const tombolDetail = item?.querySelector(
            '[popovertarget]'
        );

        const target = tombolDetail?.getAttribute(
            'popovertarget'
        );

        const modal = target
            ? document.getElementById(target)
            : null;

        return modal?.querySelector(
            '.cc-history-report-document'
        ) || null;
    }

    async function muatGambarPdf(src, bulat = false) {

        if (!src) {
            return null;
        }

        const url = new URL(
            src,
            window.location.href
        );

        if (url.origin !== window.location.origin) {
            throw new Error(
                'Sumber gambar dokumen tidak valid.'
            );
        }

        const gambar = new Image();

        await new Promise(function (resolve, reject) {

            gambar.onload = resolve;

            gambar.onerror = function () {
                reject(
                    new Error(
                        'Gambar dokumen tidak dapat dimuat.'
                    )
                );
            };

            gambar.src = url.href;

        });

        const lebar = gambar.naturalWidth;
        const tinggi = gambar.naturalHeight;

        if (!lebar || !tinggi) {
            return null;
        }

        const canvas = document.createElement('canvas');

        const context = canvas.getContext('2d');

        if (!context) {
            throw new Error(
                'Gambar PDF tidak dapat diproses.'
            );
        }

        if (bulat) {

            canvas.width = 256;
            canvas.height = 256;

            const sisi = Math.min(lebar, tinggi);

            const sx = (lebar - sisi) / 2;
            const sy = (tinggi - sisi) / 2;

            context.beginPath();

            context.arc(
                128,
                128,
                128,
                0,
                Math.PI * 2
            );

            context.clip();

            context.drawImage(
                gambar,
                sx,
                sy,
                sisi,
                sisi,
                0,
                0,
                256,
                256
            );

        } else {

            const skala = Math.min(
                1,
                512 / Math.max(lebar, tinggi)
            );

            canvas.width = Math.max(
                1,
                Math.round(lebar * skala)
            );

            canvas.height = Math.max(
                1,
                Math.round(tinggi * skala)
            );

            context.drawImage(
                gambar,
                0,
                0,
                canvas.width,
                canvas.height
            );

        }

        return {
            data: canvas.toDataURL('image/png'),
            width: canvas.width,
            height: canvas.height
        };
    }

    function gambarProporsional(
        pdf,
        gambar,
        x,
        y,
        maxWidth,
        maxHeight
    ) {

        if (!gambar) {
            return;
        }

        const skala = Math.min(
            maxWidth / gambar.width,
            maxHeight / gambar.height
        );

        const width = gambar.width * skala;
        const height = gambar.height * skala;

        pdf.addImage(
            gambar.data,
            'PNG',
            x + (maxWidth - width) / 2,
            y + (maxHeight - height) / 2,
            width,
            height
        );
    }

    // ========================================================
    // HELPER FONT DM SANS
    // ========================================================

    async function muatFontPdf(pdf) {
        return 'helvetica';
    }

    // ========================================================
    // 11. MEMBUAT PDF LAPORAN HASIL PENDAMPINGAN
    // ========================================================

    async function buatPdfKonsultasi(
        data,
        dokumen,
        waktuUnduh = new Date()
    ) {

        if (
            !data ||
            !data.id ||
            !data.nomor_laporan ||
            ![
                'selesai',
                'dibatalkan'
            ].includes(data.status_kode)
        ) {

            throw new Error(
                'Data riwayat pendampingan tidak valid.'
            );

        }

        if (!dokumen) {

            throw new Error(
                'Detail riwayat pendampingan tidak ditemukan.'
            );

        }

        // ====================================================
        // ASET LOGO DAN FOTO PENDAMPING
        // ====================================================

        const logoElement =
            dokumen.querySelector(
                '.cc-history-report-logo img'
            ) ||
            document.querySelector(
                '.dashboard-logo'
            );

        const fotoElement =
            dokumen.querySelector(
                '.cc-history-report-companion-avatar img'
            ) ||
            dokumen.querySelector(
                '.cc-history-report-companion img'
            );

        if (!logoElement?.src) {

            throw new Error(
                'Logo CampusCare tidak ditemukan.'
            );

        }

        const logo = await muatGambarPdf(
            logoElement.src
        );

       let fotoPendamping = null;

        if (fotoElement) {

            const sumberFoto =
                fotoElement.currentSrc ||
                fotoElement.getAttribute('src') ||
                fotoElement.getAttribute('data-src');

            if (sumberFoto) {

                try {

                    fotoPendamping = await muatGambarPdf(
                        sumberFoto,
                        true
                    );

                } catch (error) {

                    console.warn(
                        'Foto pendamping gagal dimuat:',
                        sumberFoto,
                        error
                    );

                }

            }

        }
        // ====================================================
        // KONFIGURASI DOKUMEN A4
        // ====================================================

        const pdf = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4',
            compress: true
        });

        const font = await muatFontPdf(pdf);

        const pageWidth =
            pdf.internal.pageSize.getWidth();

        const pageHeight =
            pdf.internal.pageSize.getHeight();

        const marginX = 15;

        const contentWidth =
            pageWidth - (marginX * 2);

        const bottomLimit =
            pageHeight - 24;

        const colors = {
            primary: [0, 103, 193],
            navy: [0, 49, 91],
            text: [24, 54, 79],
            muted: [86, 114, 138],
            section: [231, 242, 252],
            border: [207, 224, 245],
            field: [244, 248, 251],
            white: [255, 255, 255]
        };

        const audit = formatTanggalUnduh(
            waktuUnduh
        );

        let y = 0;

        // ====================================================
        // HELPER WARNA DAN FONT
        // ====================================================

        function aturTeks(
            ukuran = 9,
            style = 'normal',
            warna = colors.text
        ) {

            pdf.setFont(font, style);

            pdf.setFontSize(ukuran);

            pdf.setTextColor(...warna);

        }

        function kotak(
            x,
            posisiY,
            width,
            height,
            fill,
            border = colors.border
        ) {

            pdf.setFillColor(...fill);

            pdf.setDrawColor(...border);

            pdf.setLineWidth(0.2);

            pdf.roundedRect(
                x,
                posisiY,
                width,
                height,
                1.6,
                1.6,
                'FD'
            );

        }

        // ====================================================
        // HEADER DOKUMEN
        // ====================================================

        function drawHeader(firstPage = false) {

            const logoSize = 12;

            gambarProporsional(
                pdf,
                logo,
                marginX,
                13,
                logoSize,
                logoSize
            );

            const brandX =
                marginX + logoSize + 3;

            aturTeks(
                15,
                'bold',
                colors.navy
            );

            pdf.text(
                'CampusCare',
                brandX,
                18
            );

            aturTeks(
                7.5,
                'normal',
                colors.muted
            );

            pdf.text(
                'Dokumen Internal - Divisi Penanganan',
                brandX,
                23
            );

            aturTeks(
                8,
                'bold',
                colors.primary
            );

            pdf.text(
                'RAHASIA',
                pageWidth - marginX,
                20,
                {
                    align: 'right'
                }
            );

            pdf.setDrawColor(...colors.primary);

            pdf.setLineWidth(0.75);

            pdf.line(
                marginX,
                29,
                marginX + contentWidth / 2,
                29
            );

            pdf.setDrawColor(...colors.navy);

            pdf.line(
                marginX + contentWidth / 2,
                29,
                pageWidth - marginX,
                29
            );

            if (firstPage) {

                aturTeks(
                    15,
                    'bold',
                    colors.navy
                );

                pdf.text(
                    'Laporan Hasil Pendampingan Psikologis',
                    pageWidth / 2,
                    39,
                    {
                        align: 'center'
                    }
                );

                aturTeks(
                    9,
                    'normal',
                    colors.muted
                );

                pdf.text(
                    'Nomor Laporan: ' +
                    normalisasiPdf(
                        data.nomor_laporan
                    ),
                    pageWidth / 2,
                    45,
                    {
                        align: 'center'
                    }
                );

                y = 52;

            } else {

                aturTeks(
                    9,
                    'bold',
                    colors.navy
                );

                pdf.text(
                    'Laporan Hasil Pendampingan Psikologis - Lanjutan',
                    marginX,
                    37
                );

                y = 43;

            }

        }

        // ====================================================
        // PAGINATION OTOMATIS
        // ====================================================

        function newPage() {

            pdf.addPage();

            drawHeader(false);

        }

        function ensureSpace(height) {

            if (y + height > bottomLimit) {

                newPage();

            }

        }

        // ====================================================
        // JUDUL SECTION
        // ====================================================

        function section(title) {

            ensureSpace(24);

            kotak(
                marginX,
                y,
                contentWidth,
                8,
                colors.section
            );

            aturTeks(
                9.5,
                'bold',
                colors.navy
            );

            pdf.text(
                title,
                marginX + 3,
                y + 5.3
            );

            y += 11;

        }

        // ====================================================
        // BARIS INFORMASI
        // ====================================================

        function information(
            label,
            value,
            avatar = null,
            tampilkanAvatar = false
        ) {

            const labelX = marginX + 3;

            const valueX = marginX + 48;

            const avatarSize = 9;

            const offsetAvatar = tampilkanAvatar
                ? avatarSize + 3
                : 0;

            const textX =
                valueX + offsetAvatar;

            const maxValueWidth =
                pageWidth - marginX - textX - 3;

            aturTeks(
                9,
                'bold',
                colors.navy
            );

            const normalized =
                normalisasiPdf(value) || '-';

            const lines = pdf.splitTextToSize(
                normalized,
                maxValueWidth
            );

            const lineHeight = 4.5;

            const rowHeight = Math.max(
                6.5,
                lines.length * lineHeight + 2.5,
                tampilkanAvatar ? 11 : 0
            );

            ensureSpace(rowHeight);

            aturTeks(
                8.5,
                'normal',
                colors.muted
            );

            pdf.text(
                label,
                labelX,
                y + rowHeight / 2 + 1
            );

            if (tampilkanAvatar) {

                const avatarY =
                    y + (rowHeight - avatarSize) / 2;

                if (avatar) {

                    gambarProporsional(
                        pdf,
                        avatar,
                        valueX,
                        avatarY,
                        avatarSize,
                        avatarSize
                    );

                } else {

                    pdf.setFillColor(
                        ...colors.section
                    );

                    pdf.circle(
                        valueX + avatarSize / 2,
                        avatarY + avatarSize / 2,
                        avatarSize / 2,
                        'F'
                    );

                    aturTeks(
                        9,
                        'bold',
                        colors.primary
                    );

                    pdf.text(
                        normalized.charAt(0)
                            .toUpperCase(),
                        valueX + avatarSize / 2,
                        avatarY + avatarSize / 2 + 1,
                        {
                            align: 'center'
                        }
                    );

                }

            }

            aturTeks(
                9,
                'bold',
                colors.navy
            );

            const textY =
                y +
                (rowHeight -
                    lines.length * lineHeight) / 2 +
                3;

            lines.forEach(function (line, index) {

                pdf.text(
                    line,
                    textX,
                    textY + index * lineHeight
                );

            });

            y += rowHeight;

            pdf.setDrawColor(...colors.border);

            pdf.setLineWidth(0.15);

            pdf.line(
                marginX + 3,
                y,
                pageWidth - marginX - 3,
                y
            );

        }

        // ====================================================
        // KOTAK HASIL PENDAMPINGAN
        // ====================================================

        function paragraph(
            label,
            value
        ) {

            const normalized =
                normalisasiPdf(value) || '-';

            aturTeks(
                9,
                'normal',
                colors.text
            );

            const lines = [];

            normalized.split('\n').forEach(
                function (part) {

                    if (!part.trim()) {

                        lines.push('');

                    } else {

                        lines.push(
                            ...pdf.splitTextToSize(
                                part,
                                contentWidth - 8
                            )
                        );

                    }

                }
            );

            const lineHeight = 4.5;

            const padding = 3;

            const labelHeight = 5;

            let cursor = 0;

            while (cursor < lines.length) {

                ensureSpace(
                    labelHeight +
                    padding * 2 +
                    lineHeight
                );

                const available =
                    bottomLimit -
                    y -
                    labelHeight -
                    padding * 2;

                const maxLines = Math.max(
                    1,
                    Math.floor(
                        available / lineHeight
                    )
                );

                const chunk = lines.slice(
                    cursor,
                    cursor + maxLines
                );

                aturTeks(
                    9,
                    'bold',
                    colors.navy
                );

                pdf.text(
                    cursor === 0
                        ? label
                        : label + ' (Lanjutan)',
                    marginX + 3,
                    y + 3
                );

                y += labelHeight;

                const boxHeight =
                    chunk.length * lineHeight +
                    padding * 2;

                kotak(
                    marginX + 2,
                    y,
                    contentWidth - 4,
                    boxHeight,
                    colors.field
                );

                aturTeks(
                    9,
                    'normal',
                    colors.text
                );

                chunk.forEach(
                    function (line, index) {

                        pdf.text(
                            line,
                            marginX + 4,
                            y +
                            padding +
                            3 +
                            index * lineHeight
                        );

                    }
                );

                y += boxHeight + 3;

                cursor += chunk.length;

                if (cursor < lines.length) {

                    newPage();

                }

            }

        }

        // ====================================================
        // PERNYATAAN KERAHASIAAN
        // ====================================================

        function confidentiality() {

            const notice = (
                dokumen.querySelector(
                    '.cc-history-report-privacy'
                )?.textContent ||
                'Dokumen ini bersifat rahasia dan hanya boleh digunakan oleh petugas yang berwenang untuk penanganan dan evaluasi internal CampusCare. Dilarang menyebarluaskan dokumen tanpa persetujuan pihak yang berwenang.'
            )
                .replace(/\s+/g, ' ')
                .trim();

            aturTeks(
                8,
                'italic',
                colors.text
            );

            const lines = pdf.splitTextToSize(
                notice,
                contentWidth - 8
            );

            const lineHeight = 3.5;

            const boxHeight =
                lines.length * lineHeight + 5;

            ensureSpace(boxHeight);

            kotak(
                marginX,
                y,
                contentWidth,
                boxHeight,
                colors.section
            );

            aturTeks(
                8,
                'italic',
                colors.text
            );

            lines.forEach(function (line, index) {

                pdf.text(
                    line,
                    marginX + 4,
                    y + 4 + index * lineHeight,
                    {
                        align: 'left'
                    }
                );

            });

            y += boxHeight + 2;

        }

        // ====================================================
        // SUMBER DATA DARI DETAIL RIWAYAT
        // ====================================================

        function nilaiInformasi(label, fallback) {

            const rows = dokumen.querySelectorAll(
                '.cc-history-report-info-row'
            );

            for (const row of rows) {

                const judul = normalisasiPdf(
                    row.querySelector('dt')
                        ?.textContent
                );

                if (judul === label) {

                    const value =
                        row.querySelector('dd');

                    if (label === 'Pendamping') {

                        return normalisasiPdf(
                            value?.querySelector(
                                '.cc-history-report-companion > span:last-child'
                            )?.textContent
                        ) || fallback || '-';

                    }

                    return normalisasiPdf(
                        value?.textContent
                    ) || '-';

                }

            }

            return fallback || '-';

        }

        function nilaiField(label, fallback) {

            const fields = dokumen.querySelectorAll(
                '.cc-history-report-field'
            );

            for (const field of fields) {

                const judul = normalisasiPdf(
                    field.querySelector('h5')
                        ?.textContent
                );

                if (judul === label) {

                    return normalisasiPdf(
                        field.querySelector(
                            '.cc-history-report-value'
                        )?.textContent
                    ) || fallback || '-';

                }

            }

            return fallback || '-';

        }

        // ====================================================
        // HEADER LAPORAN
        // ====================================================

        drawHeader(true);

        // ====================================================
        // A. INFORMASI PENDAMPINGAN
        // ====================================================

        section(
            'A. Informasi Pendampingan'
        );

        information(
            'Pelapor',
            nilaiInformasi(
                'Pelapor',
                data.pelapor
            )
        );

        information(
            'Pendamping',
            nilaiInformasi(
                'Pendamping',
                data.pendamping
            ),
        );

        information(
            'Tanggal Pendampingan',
            nilaiInformasi(
                'Tanggal Pendampingan',
                data.tanggal
            )
        );

        information(
            'Metode',
            nilaiInformasi(
                'Metode',
                data.metode
            )
        );

        information(
            'Status',
            nilaiInformasi(
                'Status',
                data.status
            )
        );

        y += 5;

        // ====================================================
        // B. HASIL PENDAMPINGAN DAN TINDAK LANJUT
        // ====================================================

        section(
            'B. Hasil Pendampingan dan Tindak Lanjut'
        );

        paragraph(
            'Hasil Pendampingan',
            nilaiField(
                'Hasil Pendampingan',
                data.hasil ||
                'Belum ada hasil pendampingan.'
            )
        );

        paragraph(
            'Tindak Lanjut',
            nilaiField(
                'Tindak Lanjut',
                data.tindak_lanjut ||
                'Belum ada tindak lanjut.'
            )
        );

        paragraph(
            'Catatan Tambahan',
            nilaiField(
                'Catatan Tambahan',
                data.catatan ||
                'Tidak ada catatan tambahan.'
            )
        );

        if (data.status_kode === 'dibatalkan') {

            paragraph(
                'Alasan Pembatalan',
                nilaiField(
                    'Alasan Pembatalan',
                    data.alasan_pembatalan ||
                    'Alasan pembatalan belum dicatat.'
                )
            );

        }

        y += 2;

        // ====================================================
        // C. INFORMASI PENCATATAN
        // ====================================================

        section(
            'C. Informasi Pencatatan'
        );

        information(
            'Dicatat Oleh',
            nilaiInformasi(
                'Dicatat Oleh',
                data.dicatat_oleh
            )
        );

        information(
            'Tanggal Pencatatan',
            nilaiInformasi(
                'Tanggal Pencatatan',
                data.dicatat_pada
            )
        );

        y += 5;

        // ====================================================
        // D. INFORMASI PENGUNDUHAN
        // ====================================================

        section(
            'D. Informasi Pengunduhan'
        );

        information(
            'Diunduh Oleh',
            data.pengunduh || '-'
        );

        information(
            'Tanggal Pengunduhan',
            `${audit.tanggal} pukul ${audit.jam}`
        );

        y += 5;

        // ====================================================
        // KETERANGAN KERAHASIAAN
        // ====================================================

        confidentiality();

        // ====================================================
        // FOOTER SETIAP HALAMAN
        // ====================================================

        const totalPages =
            pdf.getNumberOfPages();

        for (
            let page = 1;
            page <= totalPages;
            page++
        ) {

            pdf.setPage(page);

            pdf.setDrawColor(
                ...colors.border
            );

            pdf.setLineWidth(0.2);

            pdf.line(
                marginX,
                pageHeight - 18,
                pageWidth - marginX,
                pageHeight - 18
            );

            aturTeks(
                7.5,
                'normal',
                colors.muted
            );

            pdf.text(
                'CampusCare | Dokumen Rahasia',
                marginX,
                pageHeight - 12
            );

            pdf.text(
                'Halaman ' +
                page +
                ' dari ' +
                totalPages,
                pageWidth - marginX,
                pageHeight - 12,
                {
                    align: 'right'
                }
            );

        }

        // ====================================================
        // METADATA PDF
        // ====================================================

        pdf.setProperties({

            title:
                'Laporan Hasil Pendampingan Psikologis',

            subject:
                'Dokumen Internal CampusCare',

            author:
                'Divisi Penanganan CampusCare',

            creator:
                'CampusCare'

        });

        // ====================================================
        // NAMA FILE PDF
        // ====================================================

        const safeNumber =
            String(data.nomor_laporan)
                .replace(
                    /[^A-Za-z0-9_-]/g,
                    '_'
                )
                .slice(0, 100);

        pdf.save(
            'Hasil_Pendampingan_' +
            safeNumber +
            '.pdf'
        );

        return true;

    }

    // ========================================================
    // 12. INISIALISASI TOMBOL UNDUH PDF
    // ========================================================

    if (halamanKelola) {

        halamanKelola.querySelectorAll(
            '[data-cc-unduh-pdf]'
        ).forEach(function (button) {

            button.addEventListener(
                'click',
                async function () {

                    if (button.disabled) {
                        return;
                    }

                    const teksAwal =
                        button.innerHTML;

                    const waktuUnduh =
                        new Date();

                    button.disabled = true;

                    button.textContent =
                        'Menyiapkan PDF...';

                    button.setAttribute(
                        'aria-busy',
                        'true'
                    );

                    try {

                        const data = JSON.parse(
                            button.dataset.pdfPayload ||
                            '{}'
                        );

                        const dokumen =
                            cariDokumenRiwayat(
                                button
                            );

                        await buatPdfKonsultasi(
                            data,
                            dokumen,
                            waktuUnduh
                        );

                    } catch (error) {

                        console.error(
                            'Pembuatan PDF pendampingan gagal:',
                            error
                        );

                        alert(

                            error instanceof Error

                                ? 'PDF belum berhasil dibuat: ' +
                                  error.message

                                : 'PDF belum berhasil dibuat. Silakan coba kembali.'

                        );

                    } finally {

                        button.disabled = false;

                        button.innerHTML =
                            teksAwal;

                        button.removeAttribute(
                            'aria-busy'
                        );

                    }

                }
            );

        });

    }

    // ========================================================
    // 13. NOTIFIKASI SUKSES BIASA
    // ========================================================

    const toast =
        document.getElementById(
            'mkSuccessToast'
        );

    if (toast) {

        const tombolTutup =
            toast.querySelector(
                '[data-mk-toast-close]'
            );

        const toastTimer =
            window.setTimeout(

                function () {

                    toast.remove();

                },

                TOAST_DURATION

            );

        tombolTutup?.addEventListener(
            'click',
            function () {

                window.clearTimeout(
                    toastTimer
                );

                toast.remove();

            }
        );

    }

    // ========================================================
    // 14. PEMULIHAN TOMBOL SETELAH BROWSER BACK
    // ========================================================

    window.addEventListener(
        'pageshow',
        function (event) {

            if (!event.persisted) {
                return;
            }

            formSedangDiproses.clear();

            document.querySelectorAll(
                'form[aria-busy="true"]'
            ).forEach(function (form) {

                form.removeAttribute(
                    'aria-busy'
                );

                form.querySelectorAll(
                    'button[type="submit"]'
                ).forEach(function (button) {

                    button.disabled = false;

                    if (
                        button.dataset.originalText
                    ) {

                        button.textContent =
                            button.dataset.originalText;

                    }

                });

            });

            [
                konfirmasiHapusAnggota,
                konfirmasiStatus,
                konfirmasiHapusJadwal
            ].forEach(function (button) {

                if (button) {

                    button.disabled = false;

                }

            });

        }
    );

});
