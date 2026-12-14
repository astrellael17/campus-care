import { jsPDF } from 'jspdf';

document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    // =====================================================
    // 1. INISIALISASI DAN HAK AKSES
    // =====================================================

    const page = document.getElementById('detailPengaduanPage');

    if (!page) return;

    const pengaduanId = page.dataset.pengaduanId;
    const role = page.dataset.role;
    const isSuperAdmin = role === 'super_admin';

    const bolehMenangani =
        role === 'divisi_penanganan' &&
        page.dataset.canManage === '1';

    const bolehUnduhPdf =
        page.dataset.canDownloadPdf === '1';

    const MAX_FILE_SIZE = 10 * 1024 * 1024;
    const TIMEZONE = 'Asia/Jakarta';
    const TOAST_DURATION = 4000;

    // =====================================================
    // 2. MEMBACA DATA JSON DARI BLADE
    // =====================================================

    function ambilDataJson(id, fallback = {}) {
        const element = document.getElementById(id);

        if (!element) return fallback;

        try {
            return JSON.parse(
                element.dataset.payload || '{}'
            ) ?? fallback;
        } catch (error) {
            console.error(
                'Data halaman tidak dapat dibaca:',
                id,
                error
            );
            return fallback;
        }
    }

    const dataPdf = bolehUnduhPdf
        ? ambilDataJson('ccdPdfData')
        : {};

    // =====================================================
    // 3. PAGINATION HALAMAN DETAIL
    // =====================================================

    const daftarHalaman = Array.from(
        page.querySelectorAll('[data-ccd-page]')
    );

    let halamanAktif = 1;

    function tampilkanHalaman(nomorHalaman) {
        const nomor = Math.min(
            2,
            Math.max(1, Number(nomorHalaman) || 1)
        );

        halamanAktif = nomor;

        daftarHalaman.forEach(function (halaman) {
            const aktif =
                Number(halaman.dataset.ccdPage) === nomor;

            halaman.hidden = !aktif;
            halaman.classList.toggle('is-active', aktif);
        });

        page.querySelectorAll('[data-ccd-go]')
            .forEach(function (button) {
                const aktif =
                    Number(button.dataset.ccdGo) === nomor;

                button.classList.toggle(
                    'is-current',
                    aktif
                );

                if (aktif) {
                    button.setAttribute(
                        'aria-current',
                        'page'
                    );
                } else {
                    button.removeAttribute('aria-current');
                }
            });

        page.querySelectorAll('[data-ccd-prev]')
            .forEach(function (button) {
                button.disabled = nomor === 1;
            });

        page.querySelectorAll('[data-ccd-next]')
            .forEach(function (button) {
                button.disabled = nomor === 2;
            });

        page.querySelectorAll('[data-ccd-caption]')
            .forEach(function (caption) {
                caption.textContent =
                    `Halaman ${nomor} dari 2`;
            });
    }

    function scrollKeAtas() {
        const reducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches;

        window.scrollTo({
            top: 0,
            behavior: reducedMotion ? 'auto' : 'smooth',
        });
    }

    function pindahHalaman(nomor) {
        tampilkanHalaman(nomor);
        scrollKeAtas();

        const paginationAktif = page.querySelector(
            `[data-ccd-page="${halamanAktif}"]`
        );

        paginationAktif
            ?.querySelector(
                `[data-ccd-go="${halamanAktif}"]`
            )
            ?.focus({ preventScroll: true });
    }

    page.querySelectorAll('[data-ccd-go]')
        .forEach(function (button) {
            button.addEventListener('click', function () {
                pindahHalaman(button.dataset.ccdGo);
            });
        });

    page.querySelectorAll('[data-ccd-prev]')
        .forEach(function (button) {
            button.addEventListener('click', function () {
                pindahHalaman(halamanAktif - 1);
            });
        });

    page.querySelectorAll('[data-ccd-next]')
        .forEach(function (button) {
            button.addEventListener('click', function () {
                pindahHalaman(halamanAktif + 1);
            });
        });

    tampilkanHalaman(
        page.dataset.initialPage || 1
    );

    // =====================================================
    // 3A. NAVIGASI TAHAPAN PENANGANAN
    // =====================================================

    const workspace = page.querySelector('[data-handling-workspace]');

    if (workspace) {
        const stageButtons = Array.from(
            workspace.querySelectorAll('[data-handling-stage]')
        );
        const stagePanels = Array.from(
            workspace.querySelectorAll('[data-handling-panel]')
        );

        function tampilkanTahapan(jenis) {
            if (!stagePanels.some(panel => panel.dataset.handlingPanel === jenis)) return;

            stagePanels.forEach(panel => {
                panel.hidden = panel.dataset.handlingPanel !== jenis;
            });

            stageButtons.forEach(button => {
                const aktif = button.dataset.handlingStage === jenis;
                button.classList.toggle('is-active', aktif);
                button.setAttribute('aria-expanded', String(aktif));
                if (aktif) {
                    button.setAttribute('aria-current', 'step');
                } else {
                    button.removeAttribute('aria-current');
                }
            });
        }

        stageButtons.forEach(button => {
            button.addEventListener('click', () => {
                tampilkanTahapan(button.dataset.handlingStage);
            });
        });

        const panelError = stagePanels.find(panel =>
            panel.dataset.hasValidationError === '1'
        );
        tampilkanTahapan(
            panelError?.dataset.handlingPanel ||
            workspace.dataset.initialStage ||
            stagePanels[0]?.dataset.handlingPanel
        );

        // Tampilkan panel sebelum browser memfokuskan field tidak valid.
        workspace.addEventListener('invalid', event => {
            const panel = event.target.closest('[data-handling-panel]');
            if (!panel) return;
            if (halamanAktif !== 2) tampilkanHalaman(2);
            tampilkanTahapan(panel.dataset.handlingPanel);
        }, true);
    }

    // =====================================================
    // 4. NOTIFIKASI
    // =====================================================

    function aturToast(toast) {
        if (!toast) return;

        const duration =
            Number(toast.dataset.duration) ||
            TOAST_DURATION;

        let sudahDitutup = false;
        let timeoutId;

        function tutupToast() {
            if (sudahDitutup) return;

            sudahDitutup = true;

            window.clearTimeout(timeoutId);

            toast.style.animation = 'none';
            toast.getBoundingClientRect();
            toast.classList.add('is-hiding');

            window.setTimeout(function () {
                const container = toast.parentElement;

                toast.remove();

                if (
                    container &&
                    container.classList.contains(
                        'ccd-toast-container'
                    ) &&
                    container.children.length === 0
                ) {
                    container.remove();
                }
            }, 250);
        }

        toast.querySelector('[data-ccd-toast-close]')
            ?.addEventListener('click', tutupToast);

        timeoutId = window.setTimeout(
            tutupToast,
            duration
        );
    }

    page.querySelectorAll('[data-ccd-toast]')
        .forEach(aturToast);

    page.querySelectorAll(
        '[data-ccd-alert].ccd-alert-success'
    ).forEach(function (alertElement) {
        window.setTimeout(function () {
            alertElement.remove();
        }, TOAST_DURATION);
    });

    // =====================================================
    // 5. HELPER PDF
    // =====================================================

    let cacheLogoPdf = null;

    async function muatLogoPdf() {
        if (cacheLogoPdf) {
            return cacheLogoPdf;
        }

        const logoNavbar =
            document.querySelector('img.dashboard-logo') ||
            document.querySelector('.dashboard-logo img') ||
            document.querySelector(
                'img[src*="logo_campuscare"]'
            );

        if (!logoNavbar) {
            console.warn('Logo CampusCare tidak ditemukan.');
            return null;
        }

        try {
            const gambar = new Image();

            await new Promise((resolve, reject) => {
                gambar.onload = resolve;
                gambar.onerror = reject;

                gambar.src =
                    logoNavbar.currentSrc ||
                    logoNavbar.src;
            });

            const lebarAsli = gambar.naturalWidth;
            const tinggiAsli = gambar.naturalHeight;

            if (!lebarAsli || !tinggiAsli) {
                return null;
            }

            const canvas = document.createElement('canvas');

            canvas.width = lebarAsli;
            canvas.height = tinggiAsli;

            const context = canvas.getContext('2d');

            if (!context) return null;

            context.clearRect(
                0,
                0,
                lebarAsli,
                tinggiAsli
            );

            context.drawImage(
                gambar,
                0,
                0,
                lebarAsli,
                tinggiAsli
            );

            const ukuranMaksimal = 12;

            const skala = Math.min(
                ukuranMaksimal / lebarAsli,
                ukuranMaksimal / tinggiAsli
            );

            cacheLogoPdf = {
                data: canvas.toDataURL('image/png'),
                lebar: lebarAsli * skala,
                tinggi: tinggiAsli * skala
            };

            return cacheLogoPdf;

        } catch (error) {
            console.warn(
                'Logo CampusCare belum berhasil dimuat.',
                error
            );

            return null;
        }
    }

    function normalisasiPdf(text) {
        return String(text ?? '')
            .replace(/\r\n/g, '\n')
            .replace(/\r/g, '\n')
            .replace(/[\u2018\u2019]/g, "'")
            .replace(/[\u201C\u201D]/g, '"')
            .replace(/[\u2013\u2014]/g, '-')
            .replace(/\u2022/g, '-')
            .replace(/\u00A0/g, ' ')
            .replace(/\t/g, '    ');
    }

    function formatTanggalCetak() {
        return new Date().toLocaleString('id-ID', {
            timeZone: TIMEZONE,
            day: '2-digit',
            month: 'long',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hour12: false,
        }) + ' WIB';
    }

    const konfigurasiPdf = {
        wawancara: {
            judul: 'Laporan Hasil Wawancara Awal',
            judulIsi: 'B. Hasil Wawancara Awal',
            namaFile: 'Hasil_Wawancara_',
        },
        investigasi: {
            judul: 'Laporan Hasil Investigasi',
            judulIsi: 'B. Hasil Investigasi',
            namaFile: 'Hasil_Investigasi_',
        },
        rekomendasi: {
            judul: 'Laporan Rekomendasi Akhir',
            judulIsi: 'B. Rekomendasi Akhir',
            namaFile: 'Rekomendasi_Akhir_',
        },
    };

    // =====================================================
    // 6. MEMBUAT PDF CAMPUSCARE
    // =====================================================

    async function buatPdf(jenis) {
        if (!bolehUnduhPdf) return false;

        if (!Object.prototype.hasOwnProperty.call(
            konfigurasiPdf,
            jenis
        )) {
            return false;
        }

        const konfigurasi = konfigurasiPdf[jenis];
        const data = dataPdf[jenis];

        if (!data) {
            alert('Data laporan tidak tersedia.');
            return false;
        }

        const isi = String(data.isi || '').trim();

        if (!isi) {
            alert(
                'Belum ada catatan tersimpan untuk diunduh.'
            );
            return false;
        }

        const logoPdf = await muatLogoPdf();

        const pdf = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4',
            compress: true,
        });

        const lebar = pdf.internal.pageSize.getWidth();
        const tinggi = pdf.internal.pageSize.getHeight();

        const marginKiri = 20;
        const marginKanan = 20;
        const lebarTeks =
            lebar - marginKiri - marginKanan;
        const batasBawah = tinggi - 28;

        const warnaTeks = [0, 48, 92];
        const warnaSekunder = [51, 75, 107];
        const warnaBiruMuda = [217, 235, 252];
        const warnaAksen = [0, 102, 194];
        const warnaBorder = [207, 224, 245];

        const namaPengunduh =
            dataPdf.pengunduh || '-';

        const rolePengunduh =
            dataPdf.role_pengunduh ||
            (
                isSuperAdmin
                    ? 'Super Admin'
                    : 'Divisi Penanganan'
            );

        const tanggalCetak = formatTanggalCetak();

        let y = 22;


        function header() {
            let posisiNama = marginKiri;

            // LOGO CAMPUSCARE
            if (logoPdf) {
                const posisiLogoX =
                    marginKiri +
                    (12 - logoPdf.lebar) / 2;

                const posisiLogoY =
                    13 + (12 - logoPdf.tinggi) / 2;

                pdf.addImage(
                    logoPdf.data,
                    'PNG',
                    posisiLogoX,
                    posisiLogoY,
                    logoPdf.lebar,
                    logoPdf.tinggi
                );

                posisiNama = marginKiri + 16;
            }

            // NAMA CAMPUSCARE
            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(19);
            pdf.setTextColor(...warnaTeks);

            pdf.text(
                'CampusCare',
                posisiNama,
                18
            );

            // KETERANGAN DOKUMEN
            pdf.setFont('helvetica', 'normal');
            pdf.setFontSize(8);
            pdf.setTextColor(...warnaSekunder);

            pdf.text(
                'Dokumen Internal - Hasil Penanganan',
                posisiNama,
                23
            );

            // LABEL RAHASIA
            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(8);
            pdf.setTextColor(...warnaAksen);

            pdf.text(
                'RAHASIA',
                lebar - marginKanan,
                20,
                { align: 'right' }
            );

            // GARIS PEMBATAS HEADER
            pdf.setDrawColor(...warnaAksen);
            pdf.setLineWidth(0.8);

            pdf.line(
                marginKiri,
                29,
                lebar - marginKanan,
                29
            );

            y = 43;
        }

        function halamanBaru() {
            pdf.addPage();
            header();
        }

        function cekHalaman(tinggiDibutuhkan) {
            if (
                y + tinggiDibutuhkan > batasBawah
            ) {
                halamanBaru();
            }
        }

        function judulBagian(teks) {
            cekHalaman(22);

            pdf.setFillColor(...warnaBiruMuda);

            pdf.roundedRect(
                marginKiri,
                y - 5,
                lebarTeks,
                10,
                2,
                2,
                'F'
            );

            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(10);
            pdf.setTextColor(...warnaTeks);

            pdf.text(
                normalisasiPdf(teks),
                marginKiri + 4,
                y + 1
            );

            y += 13;
        }

        function baris(label, nilai) {
            const nilaiNormal =
                normalisasiPdf(nilai ?? '-').trim() ||
                '-';

            const posisiLabel = marginKiri + 4;
            const posisiTitikDua = marginKiri + 55;
            const posisiNilai = marginKiri + 60;

            const lebarLabel = 48;

            const lebarNilai =
                lebar -
                marginKanan -
                posisiNilai -
                4;

            pdf.setFont('helvetica', 'normal');
            pdf.setFontSize(9);

            const barisLabel = pdf.splitTextToSize(
                normalisasiPdf(label),
                lebarLabel
            );

            const barisNilai = pdf.splitTextToSize(
                nilaiNormal,
                lebarNilai
            );

            const jumlahBaris = Math.max(
                barisLabel.length,
                barisNilai.length
            );

            for (
                let index = 0;
                index < jumlahBaris;
                index++
            ) {
                cekHalaman(7);

                pdf.setFont('helvetica', 'normal');
                pdf.setFontSize(9);
                pdf.setTextColor(...warnaSekunder);

                if (barisLabel[index]) {
                    pdf.text(
                        barisLabel[index],
                        posisiLabel,
                        y
                    );
                }

                if (index === 0) {
                    pdf.setTextColor(...warnaTeks);

                    pdf.text(
                        ':',
                        posisiTitikDua,
                        y
                    );
                }

                pdf.setTextColor(...warnaTeks);

                if (barisNilai[index]) {
                    pdf.text(
                        barisNilai[index],
                        posisiNilai,
                        y
                    );
                }

                y += 5;
            }

            y += 2;
        }

        function paragraf(teks) {
            const daftarParagraf =
                normalisasiPdf(teks).split('\n');

            daftarParagraf.forEach(function (bagian) {
                if (!bagian.trim()) {
                    cekHalaman(5);
                    y += 4;
                    return;
                }

                pdf.setFont('helvetica', 'normal');
                pdf.setFontSize(10);

                const daftarBaris =
                    pdf.splitTextToSize(
                        bagian,
                        lebarTeks - 10
                    );

                daftarBaris.forEach(function (barisTeks) {
                    cekHalaman(6);

                    pdf.setFont('helvetica', 'normal');
                    pdf.setFontSize(10);
                    pdf.setTextColor(...warnaTeks);

                    pdf.text(
                        barisTeks,
                        marginKiri + 5,
                        y
                    );

                    y += 6;
                });
            });

            y += 5;
        }

        // JUDUL UTAMA

        header();

        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(15);
        pdf.setTextColor(...warnaTeks);

        const barisJudul = pdf.splitTextToSize(
            konfigurasi.judul,
            lebarTeks
        );

        pdf.text(
            barisJudul,
            lebar / 2,
            y,
            { align: 'center' }
        );

        y += barisJudul.length * 7 + 2;

        const nomorLaporan = normalisasiPdf(
            dataPdf.nomor_laporan ||
            pengaduanId ||
            '-'
        );

        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(9);
        pdf.setTextColor(...warnaSekunder);

        const nomorBaris = pdf.splitTextToSize(
            'Nomor Laporan: ' + nomorLaporan,
            lebarTeks
        );

        pdf.text(
            nomorBaris,
            lebar / 2,
            y,
            { align: 'center' }
        );

        y += nomorBaris.length * 5 + 12;

        // A. INFORMASI LAPORAN

        judulBagian('A. Informasi Laporan');

        baris(
            'Nomor Laporan',
            nomorLaporan
        );

        baris(
            'Tanggal Pengaduan',
            dataPdf.tanggal_laporan
        );

        baris(
            'Kategori',
            dataPdf.kategori
        );

        baris(
            'Status Penanganan',
            dataPdf.status
        );

        if (
            bolehMenangani &&
            dataPdf.tempat_pelaporan
        ) {
            baris(
                'Tempat Pelaporan',
                dataPdf.tempat_pelaporan
            );
        }

        y += 8;

        // B. HASIL PENANGANAN

        judulBagian(konfigurasi.judulIsi);

        if (jenis === 'rekomendasi') {
            baris(
                'Status Civitas Terlapor',
                dataPdf.civitas_terlapor
            );

            baris(
                'Hasil Penanganan',
                data.hasil_penanganan
            );

            if (
                data.tingkat_sanksi &&
                data.tingkat_sanksi !== '-'
            ) {
                baris(
                    'Tingkat Sanksi',
                    data.tingkat_sanksi
                );

                baris(
                    'Bentuk Sanksi',
                    data.bentuk_sanksi
                );
            }

            y += 5;
            cekHalaman(15);

            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(10);
            pdf.setTextColor(...warnaTeks);

            pdf.text(
                'Isi Rekomendasi Akhir',
                marginKiri + 4,
                y
            );

            y += 7;
        }

        // PDF tetap menggunakan data dari database,
        // bukan nilai textarea yang dikosongkan.

        paragraf(isi);

        if (
            bolehMenangani &&
            jenis === 'rekomendasi' &&
            data.dokumen_pendukung
        ) {
            baris(
                'Dokumen Pendukung',
                data.dokumen_pendukung
            );
        }

        if (jenis === 'rekomendasi') {
            paragraf(
                'Catatan: Rekomendasi akhir merupakan ' +
                'hasil penanganan yang tercatat dan ' +
                'bukan keputusan sanksi resmi.'
            );
        }

        y += 5;

        // C. INFORMASI PENYUSUNAN

        judulBagian('C. Informasi Penyusunan');

        baris(
            'Unit Penyusun',
            'Divisi Penanganan CampusCare'
        );

        if (data.dicatat_pada) {
            baris(
                'Dicatat Pada',
                data.dicatat_pada
            );
        }

        if (data.dicatat_oleh) {
            baris(
                'Dicatat Oleh',
                data.dicatat_oleh
            );
        }

        if (data.diperbarui_pada) {
            baris(
                'Terakhir Diperbarui',
                data.diperbarui_pada
            );
        }

        if (data.diperbarui_oleh) {
            baris(
                'Diperbarui Oleh',
                data.diperbarui_oleh
            );
        }

        y += 5;

        // D. INFORMASI PENGUNDUHAN

        judulBagian('D. Informasi Pengunduhan');

        baris(
            'Diunduh Oleh',
            namaPengunduh
        );

        baris(
            'Hak Akses Pengunduh',
            rolePengunduh
        );

        baris(
            'Tanggal Unduh',
            tanggalCetak
        );

        y += 8;

        // PERNYATAAN KERAHASIAAN

        const pernyataan =
            'Dokumen ini bersifat rahasia dan hanya ' +
            'boleh digunakan oleh pihak yang memiliki ' +
            'kewenangan untuk penanganan, pengawasan, ' +
            'dan evaluasi internal CampusCare. ' +
            'Dilarang menyebarluaskan dokumen tanpa ' +
            'persetujuan pihak yang berwenang.';

        pdf.setFont('helvetica', 'italic');
        pdf.setFontSize(8);

        const pernyataanRahasia =
            pdf.splitTextToSize(
                pernyataan,
                lebarTeks
            );

        pernyataanRahasia.forEach(function (teks) {
            cekHalaman(5);

            pdf.setFont('helvetica', 'italic');
            pdf.setFontSize(8);
            pdf.setTextColor(...warnaSekunder);

            pdf.text(
                teks,
                marginKiri,
                y
            );

            y += 4;
        });

        // FOOTER SEMUA HALAMAN

        const jumlahHalaman =
            pdf.getNumberOfPages();

        for (
            let halaman = 1;
            halaman <= jumlahHalaman;
            halaman++
        ) {
            pdf.setPage(halaman);

            pdf.setDrawColor(...warnaBorder);
            pdf.setLineWidth(0.3);

            pdf.line(
                marginKiri,
                tinggi - 20,
                lebar - marginKanan,
                tinggi - 20
            );

            pdf.setFont('helvetica', 'normal');
            pdf.setFontSize(8);
            pdf.setTextColor(...warnaSekunder);

            pdf.text(
                'CampusCare | Dokumen Rahasia',
                marginKiri,
                tinggi - 14
            );

            pdf.text(
                `Halaman ${halaman} dari ${jumlahHalaman}`,
                lebar - marginKanan,
                tinggi - 14,
                { align: 'right' }
            );
        }

        pdf.setProperties({
            title: konfigurasi.judul,
            subject: 'Dokumen Internal CampusCare',
            author: 'Divisi Penanganan CampusCare',
            creator: 'CampusCare',
        });

        const nomorFile = nomorLaporan
            .replace(/[^A-Za-z0-9_-]/g, '_')
            .slice(0, 100);

        pdf.save(
            konfigurasi.namaFile +
            nomorFile +
            '.pdf'
        );

        return true;
    }

    // =====================================================
    // 7. TOMBOL UNDUH PDF
    // =====================================================

    function inisialisasiUnduhPdf() {
        page.querySelectorAll('[data-pdf]')
            .forEach(function (button) {
                const jenis = button.dataset.pdf;

                const tersedia = Boolean(
                    String(
                        dataPdf[jenis]?.isi || ''
                    ).trim()
                );

                button.disabled =
                    !bolehUnduhPdf || !tersedia;

                if (!bolehUnduhPdf) return;

                button.addEventListener(
                    'click',
                    function () {
                        if (button.disabled) return;

                        const teksAwal =
                            button.textContent.trim();

                        button.disabled = true;
                        button.textContent =
                            'Menyiapkan PDF...';

                        button.classList.add('is-loading');

                        button.setAttribute(
                            'aria-busy',
                            'true'
                        );

                        window.setTimeout(async function () {
                        try {
                            await buatPdf(jenis);
                            } catch (error) {
                                console.error(
                                    'Pembuatan PDF gagal.',
                                    error
                                );

                                alert(
                                    'PDF belum berhasil dibuat. ' +
                                    'Silakan coba kembali.'
                                );
                            } finally {
                                button.disabled =
                                    !bolehUnduhPdf ||
                                    !String(
                                        dataPdf[jenis]?.isi || ''
                                    ).trim();

                                button.textContent =
                                    teksAwal;

                                button.classList.remove(
                                    'is-loading'
                                );

                                button.removeAttribute(
                                    'aria-busy'
                                );
                            }
                        }, 50);
                    }
                );
            });
    }

    inisialisasiUnduhPdf();

    // =====================================================
    // 8. PEMBATASAN AKSES SUPER ADMIN
    // =====================================================

    // Pagination dan PDF tetap tersedia.
    // Super Admin tidak menjalankan pengelolaan form.

    if (!bolehMenangani) return;


// =====================================================
// 9. DATA PENGELOLAAN FORM
// =====================================================

const daftarSanksi = ambilDataJson('ccdSanctionData');

const rekomendasiTersimpan =
    ambilDataJson('ccdSavedRecommendation');

const kartuCatatan = {};


// =====================================================
// 10. KONFIGURASI KARTU CATATAN
// =====================================================

page.querySelectorAll('[data-note]').forEach(card => {
    const jenis = card.dataset.note;

    kartuCatatan[jenis] = {
        card,
        form: card.querySelector('[data-note-form]'),
        textarea: card.querySelector('[data-note-input]'),
        editButton: card.querySelector('[data-edit]'),
        cancelButton: card.querySelector('[data-cancel-edit]'),
        saveButton: card.querySelector('[data-note-save]'),

        saved: card.dataset.saved === '1',
        editing: card.dataset.editing === '1',

        hasValidationError:
            card.dataset.hasValidationError === '1'
    };
});


// =====================================================
// 11. ELEMEN FORM REKOMENDASI
// =====================================================

const formRekomendasi =
    document.getElementById('ccdRecommendationForm');

const hasilPenanganan =
    document.getElementById('hasil_penanganan');

const tingkatSanksi =
    document.getElementById('tingkat_sanksi');

const bentukSanksi =
    document.getElementById('bentuk_sanksi');

const sanctionHelp =
    document.getElementById('ccdSanctionHelp');

const sanctionFields = Array.from(
    page.querySelectorAll('[data-sanction-field]')
);


// =====================================================
// 12. HELPER KONFIGURASI SANKSI
// =====================================================

function sedangEditRekomendasi() {
    return (
        bolehMenangani &&
        kartuCatatan.rekomendasi?.editing === true
    );
}

function daftarBentukPadaTingkat(tingkat) {
    const pilihan = daftarSanksi?.[tingkat];

    return (
        pilihan &&
        typeof pilihan === 'object' &&
        !Array.isArray(pilihan)
    ) ? pilihan : {};
}

function tersediaTingkatSanksi() {
    return Object.keys(daftarSanksi || {}).some(
        tingkat =>
            Object.keys(
                daftarBentukPadaTingkat(tingkat)
            ).length > 0
    );
}


// =====================================================
// 13. DROPDOWN BENTUK SANKSI DINAMIS
// =====================================================

function perbaruiBentukSanksi(nilaiTerpilih = '') {
    if (!tingkatSanksi || !bentukSanksi) return;

    const tingkat = tingkatSanksi.value;
    const daftarBentuk = daftarBentukPadaTingkat(tingkat);

    const pilihanBentuk = Object.entries(daftarBentuk);

    bentukSanksi.setCustomValidity('');
    bentukSanksi.replaceChildren();

    bentukSanksi.add(
        new Option('Pilih bentuk sanksi', '')
    );

    pilihanBentuk.forEach(([kode, label]) => {
        bentukSanksi.add(
            new Option(String(label), String(kode))
        );
    });

    const pilihanValid = Object.prototype.hasOwnProperty.call(
        daftarBentuk,
        nilaiTerpilih
    );

    bentukSanksi.value = pilihanValid
        ? nilaiTerpilih
        : '';

    if (sanctionHelp) {
        const tidakAdaPilihan =
            Boolean(tingkat) &&
            pilihanBentuk.length === 0;

        sanctionHelp.hidden = !tidakAdaPilihan;

        sanctionHelp.textContent = tidakAdaPilihan
            ? 'Bentuk sanksi untuk tingkat ini belum tersedia.'
            : '';
    }
}


// =====================================================
// 14. SINKRONISASI FIELD SANKSI
// =====================================================

function sinkronisasiSanksi({ reset = false } = {}) {
    if (
        !hasilPenanganan ||
        !tingkatSanksi ||
        !bentukSanksi
    ) return;

    const membutuhkanSanksi =
        hasilPenanganan.value === 'sanksi';

    const editing = sedangEditRekomendasi();

    sanctionFields.forEach(field => {
        field.hidden = !membutuhkanSanksi;
    });

    if (!membutuhkanSanksi) {
        tingkatSanksi.setCustomValidity('');
        bentukSanksi.setCustomValidity('');
        if (reset) {
            tingkatSanksi.value = '';
            perbaruiBentukSanksi('');
        }

        tingkatSanksi.required = false;
        tingkatSanksi.disabled = true;

        bentukSanksi.required = false;
        bentukSanksi.disabled = true;

        if (sanctionHelp) {
            sanctionHelp.hidden = true;
        }

        return;
    }

    Array.from(tingkatSanksi.options).forEach(option => {
        if (!option.value) {
            option.disabled = false;
            return;
        }

        option.disabled =
            Object.keys(
                daftarBentukPadaTingkat(option.value)
            ).length === 0;
    });

    const daftarBentuk =
        daftarBentukPadaTingkat(tingkatSanksi.value);

    tingkatSanksi.required = editing;

    tingkatSanksi.disabled =
        !editing || !tersediaTingkatSanksi();

    bentukSanksi.required = editing;

    bentukSanksi.disabled =
        !editing ||
        Object.keys(daftarBentuk).length === 0;
}


// =====================================================
// 15. EVENT PERUBAHAN HASIL PENANGANAN
// =====================================================

hasilPenanganan?.addEventListener('change', () => {
    if (!sedangEditRekomendasi()) return;

    tingkatSanksi.value = '';

    perbaruiBentukSanksi('');

    sinkronisasiSanksi({ reset: true });
});


// =====================================================
// 16. EVENT PERUBAHAN TINGKAT SANKSI
// =====================================================

tingkatSanksi?.addEventListener('change', () => {
    if (!sedangEditRekomendasi()) return;

    // Bentuk sanksi sebelumnya tidak boleh
    // terbawa ketika tingkat sanksi berubah.

    perbaruiBentukSanksi('');

    sinkronisasiSanksi();
});


// =====================================================
// 17. KONDISI AWAL DROPDOWN
// =====================================================

perbaruiBentukSanksi(
    bentukSanksi?.value || ''
);

sinkronisasiSanksi();


    // =====================================================
    //  ELEMEN DOKUMEN PENDUKUNG
    // =====================================================

    const fileInput =
        document.getElementById(
            'dokumen_rekomendasi'
        );

    const uploadWrapper =
        document.getElementById(
            'ccdUploadWrapper'
        );

    const uploadZone =
        document.getElementById(
            'ccdUploadZone'
        );

    const existingDocument =
        document.getElementById(
            'ccdExistingDocument'
        );

    const documentPreview =
        document.getElementById(
            'ccdDocumentPreview'
        );

    const documentRemoval =
        document.getElementById(
            'ccdDocumentRemoval'
        );

    const documentEmpty =
        document.getElementById(
            'ccdDocumentEmpty'
        );

    const documentError =
        document.getElementById(
            'ccdDocumentError'
        );

    const selectedFileName =
        document.getElementById(
            'ccdSelectedFileName'
        );

    const selectedFileSize =
        document.getElementById(
            'ccdSelectedFileSize'
        );

    const hapusDokumenInput =
        document.getElementById(
            'ccdHapusDokumen'
        );

    const tombolHapusDokumen = Array.from(
        page.querySelectorAll(
            '[data-remove-document]'
        )
    );

    // =====================================================
    // FORMAT UKURAN FILE
    // =====================================================

    function formatUkuranFile(bytes) {
        const ukuran = Number(bytes) || 0;

        const satuan =
            ukuran >= 1024 * 1024
                ? 'MB'
                : 'KB';

        const nilai =
            satuan === 'MB'
                ? ukuran / (1024 * 1024)
                : ukuran / 1024;

        return nilai.toLocaleString('id-ID', {
            minimumFractionDigits: 1,
            maximumFractionDigits: 1,
        }) + ' ' + satuan;
    }

    // =====================================================
    // VALIDASI DOKUMEN PDF
    // =====================================================

    function tampilkanErrorDokumen(
        pesan = ''
    ) {
        if (documentError) {
            documentError.textContent = pesan;
            documentError.hidden = pesan === '';
        }

        if (fileInput) {
            fileInput.setCustomValidity(pesan);

            if (pesan) {
                fileInput.setAttribute(
                    'aria-invalid',
                    'true'
                );
            } else {
                fileInput.removeAttribute(
                    'aria-invalid'
                );
            }
        }
    }

    function validasiDokumen(file) {
        if (!file) return '';

        const namaFile =
            String(file.name || '').toLowerCase();

        const tipeFile =
            String(file.type || '').toLowerCase();

        const ekstensiPdf =
            namaFile.endsWith('.pdf');

        const tipePdf =
            tipeFile === 'application/pdf' ||
            tipeFile === '' ||
            tipeFile === 'application/octet-stream';

        if (!ekstensiPdf || !tipePdf) {
            return 'Dokumen pendukung harus berformat PDF.';
        }

        if (file.size <= 0) {
            return 'File PDF kosong atau tidak dapat dibaca.';
        }

        if (file.size > MAX_FILE_SIZE) {
            return 'Ukuran dokumen tidak boleh melebihi 10 MB.';
        }

        return '';
    }

    // =====================================================
    // SINKRONISASI DOKUMEN
    // =====================================================

    function sinkronisasiDokumen() {
        const editing =
            sedangEditRekomendasi();

        const dokumenAkanDihapus =
            hapusDokumenInput?.value === '1';

        const adaDokumenTersimpan =
            rekomendasiTersimpan.dokumen_tersedia === true;

        const adaReferensiDokumen =
            rekomendasiTersimpan.ada_referensi_dokumen === true;

        const fileBaru =
            fileInput?.files?.[0] || null;

        if (uploadWrapper) {
            uploadWrapper.hidden = !editing;
        }

        if (fileInput) {
            fileInput.disabled = !editing;
        }

        if (existingDocument) {
            existingDocument.hidden =
                !adaDokumenTersimpan ||
                dokumenAkanDihapus;
        }

        if (documentRemoval) {
            documentRemoval.hidden =
                !editing ||
                !dokumenAkanDihapus;
        }

        if (documentPreview) {
            documentPreview.hidden =
                !editing ||
                !fileBaru;
        }

        if (documentEmpty) {
            documentEmpty.hidden =
                editing ||
                (
                    adaReferensiDokumen &&
                    !dokumenAkanDihapus
                ) ||
                Boolean(fileBaru);
        }

        tombolHapusDokumen.forEach(function (button) {
            button.disabled =
                !editing ||
                dokumenAkanDihapus;
        });
    }

    // =====================================================
    // 18. PREVIEW FILE
    // =====================================================

    function bersihkanPilihanFile() {
        if (fileInput) {
            fileInput.value = '';
        }

        if (selectedFileName) {
            selectedFileName.textContent = '';
        }

        if (selectedFileSize) {
            selectedFileSize.textContent = '';
        }

        if (documentPreview) {
            documentPreview.hidden = true;
        }

        tampilkanErrorDokumen('');
        sinkronisasiDokumen();
    }

    function prosesFileTerpilih() {
        if (
            !fileInput ||
            !sedangEditRekomendasi()
        ) {
            return;
        }

        const file = fileInput.files?.[0];

        tampilkanErrorDokumen('');

        if (!file) {
            bersihkanPilihanFile();
            return;
        }

        const pesanError =
            validasiDokumen(file);

        if (pesanError) {
            bersihkanPilihanFile();
            tampilkanErrorDokumen(pesanError);
            return;
        }

        if (hapusDokumenInput) {
            hapusDokumenInput.value = '0';
        }

        if (selectedFileName) {
            selectedFileName.textContent = file.name;
        }

        if (selectedFileSize) {
            selectedFileSize.textContent =
                formatUkuranFile(file.size);
        }

        sinkronisasiDokumen();
    }

    fileInput?.addEventListener(
        'change',
        prosesFileTerpilih
    );

    page.querySelectorAll('[data-clear-file]')
        .forEach(function (button) {
            button.addEventListener(
                'click',
                function () {
                    if (!sedangEditRekomendasi()) {
                        return;
                    }

                    bersihkanPilihanFile();
                }
            );
        });


// =====================================================
// 19. DRAG AND DROP DOKUMEN
// =====================================================

if (uploadZone && fileInput) {
    ['dragenter', 'dragover'].forEach(function (eventName) {
        uploadZone.addEventListener(eventName, function (event) {
            event.preventDefault();

            if (!sedangEditRekomendasi()) return;

            uploadZone.classList.add('is-dragover');

            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'copy';
            }
        });
    });

    uploadZone.addEventListener('dragleave', function (event) {
        if (
            event.relatedTarget &&
            uploadZone.contains(event.relatedTarget)
        ) {
            return;
        }

        uploadZone.classList.remove('is-dragover');
    });

    uploadZone.addEventListener('drop', function (event) {
        event.preventDefault();
        uploadZone.classList.remove('is-dragover');

        if (!sedangEditRekomendasi()) return;

        const files = event.dataTransfer?.files;

        if (!files?.length) return;

        // Pastikan hanya satu file diproses.
        if (files.length !== 1) {
            bersihkanPilihanFile();

            tampilkanErrorDokumen(
                'Unggah satu dokumen PDF dalam satu waktu.'
            );

            return;
        }

        const file = files[0];
        const pesanError = validasiDokumen(file);

        // Bersihkan file sebelumnya jika file baru tidak valid.
        if (pesanError) {
            bersihkanPilihanFile();
            tampilkanErrorDokumen(pesanError);
            return;
        }

        try {
            const transfer = new DataTransfer();

            transfer.items.add(file);
            fileInput.files = transfer.files;

            prosesFileTerpilih();

        } catch (error) {
            bersihkanPilihanFile();

            tampilkanErrorDokumen(
                'Silakan pilih dokumen melalui tombol unggah.'
            );
        }
    });
}


    // =====================================================
    // 20. HAPUS DAN URUNGKAN DOKUMEN
    // =====================================================

    tombolHapusDokumen.forEach(function (button) {
        button.addEventListener('click', function () {
            if (
                !sedangEditRekomendasi() ||
                !hapusDokumenInput
            ) {
                return;
            }

            bersihkanPilihanFile();

            hapusDokumenInput.value = '1';

            sinkronisasiDokumen();
        });
    });

    page.querySelectorAll(
        '[data-undo-remove-document]'
    ).forEach(function (button) {
        button.addEventListener('click', function () {
            if (
                !sedangEditRekomendasi() ||
                !hapusDokumenInput
            ) {
                return;
            }

            hapusDokumenInput.value = '0';

            tampilkanErrorDokumen('');
            sinkronisasiDokumen();
        });
    });

    // =====================================================
    // 21. HELPER DATA TERSIMPAN DAN RESET TAMPILAN
    // =====================================================

    function ambilIsiTersimpan(jenis, konfigurasi) {
        if (jenis === 'rekomendasi') {
            return String(
                rekomendasiTersimpan.rekomendasi_akhir ??
                ''
            );
        }

        return String(
            dataPdf[jenis]?.isi ??
            konfigurasi?.textarea?.dataset.savedValue ??
            konfigurasi?.textarea?.defaultValue ??
            ''
        );
    }

    function kosongkanRekomendasiTampilan() {
        // Hanya membersihkan field di browser.
        // Tidak mengirim perubahan ke server.

        if (hasilPenanganan) {
            hasilPenanganan.value = '';
        }

        if (tingkatSanksi) {
            tingkatSanksi.value = '';
        }

        perbaruiBentukSanksi('');

        const textarea =
            kartuCatatan.rekomendasi?.textarea;

        if (textarea) {
            textarea.value = '';
            textarea.setCustomValidity('');
        }

        if (hapusDokumenInput) {
            hapusDokumenInput.value = '0';
        }

        if (fileInput) {
            fileInput.value = '';
        }

        sinkronisasiSanksi();
        sinkronisasiDokumen();
    }

    // =====================================================
    // 22. MODE EDIT DAN READ-ONLY
    // =====================================================

    function aturModeEdit(jenis, aktif) {
        if (!bolehMenangani) return;

        const konfigurasi = kartuCatatan[jenis];

        if (!konfigurasi || !konfigurasi.form) {
            return;
        }

        konfigurasi.editing = Boolean(aktif);

        konfigurasi.card.dataset.editing =
            aktif ? '1' : '0';

        if (konfigurasi.textarea) {
            konfigurasi.textarea.readOnly = !aktif;
            konfigurasi.textarea.setCustomValidity('');
        }

        if (konfigurasi.editButton) {
            konfigurasi.editButton.disabled = aktif;
        }

        if (konfigurasi.cancelButton) {
            konfigurasi.cancelButton.hidden =
                !aktif ||
                !konfigurasi.saved;
        }

        if (konfigurasi.saveButton) {
            konfigurasi.saveButton.disabled = !aktif;
        }

        if (jenis === 'rekomendasi') {
            if (hasilPenanganan) {
                hasilPenanganan.disabled = !aktif;
                hasilPenanganan.setCustomValidity('');
                tingkatSanksi?.setCustomValidity('');
                bentukSanksi?.setCustomValidity('');
            }

            sinkronisasiSanksi();
            sinkronisasiDokumen();
        }

        // Jika form berada dalam mode baca,
        // tampilannya dikosongkan tanpa
        // mengubah data tersimpan.

        if (!aktif) {
            if (jenis === 'rekomendasi') {
                kosongkanRekomendasiTampilan();
            } else if (konfigurasi.textarea) {
                konfigurasi.textarea.value = '';
            }
        }
    }

    // =====================================================
    // 23. MEMUAT KEMBALI DATA SAAT KLIK EDIT
    // =====================================================

    Object.entries(kartuCatatan)
        .forEach(function ([jenis, konfigurasi]) {
            konfigurasi.editButton?.addEventListener(
                'click',
                function () {
                    if (!bolehMenangani) {
                        return;
                    }

                    // Data diambil dari snapshot database
                    // yang disiapkan oleh Blade.

                    if (jenis === 'rekomendasi') {
                        resetRekomendasi();
                    } else if (konfigurasi.textarea) {
                        konfigurasi.textarea.value =
                            ambilIsiTersimpan(
                                jenis,
                                konfigurasi
                            );
                    }

                    aturModeEdit(jenis, true);

                    if (jenis === 'rekomendasi') {
                        hasilPenanganan?.focus();
                        return;
                    }

                    const textarea =
                        konfigurasi.textarea;

                    if (!textarea) return;

                    textarea.focus();

                    textarea.setSelectionRange(
                        textarea.value.length,
                        textarea.value.length
                    );
                }
            );
        });

    // =====================================================
    // 24. RESET REKOMENDASI KE DATA TERSIMPAN
    // =====================================================

    function resetRekomendasi() {
        if (hasilPenanganan) {
            hasilPenanganan.value =
                rekomendasiTersimpan.hasil_penanganan ||
                '';
        }

        if (tingkatSanksi) {
            tingkatSanksi.value =
                rekomendasiTersimpan.tingkat_sanksi ||
                '';
        }

        perbaruiBentukSanksi(
            rekomendasiTersimpan.bentuk_sanksi ||
            ''
        );

        const textarea =
            kartuCatatan.rekomendasi?.textarea;

        if (textarea) {
            textarea.value =
                rekomendasiTersimpan.rekomendasi_akhir ||
                '';

            textarea.setCustomValidity('');
        }

        if (hapusDokumenInput) {
            hapusDokumenInput.value = '0';
        }

        bersihkanPilihanFile();

        sinkronisasiSanksi();
        sinkronisasiDokumen();
    }

    // =====================================================
    // 25. TOMBOL BATAL EDIT
    // REVISI TAHAP 2
    // =====================================================

    Object.entries(kartuCatatan)
        .forEach(function ([jenis, konfigurasi]) {
            konfigurasi.cancelButton?.addEventListener(
                'click',
                function () {
                    if (!bolehMenangani) {
                        return;
                    }

                    // Buang perubahan yang belum disimpan.
                    // Nilai database tetap dipertahankan.

                    if (jenis === 'rekomendasi') {
                        kosongkanRekomendasiTampilan();
                        bersihkanPilihanFile();
                    } else if (konfigurasi.textarea) {
                        konfigurasi.textarea.value = '';
                        konfigurasi.textarea.setCustomValidity('');
                    }

                    konfigurasi.form
                        ?.querySelectorAll(
                            '.ccd-field-error'
                        )
                        .forEach(function (element) {
                            element.hidden = true;
                        });

                    konfigurasi.card.dataset.hasValidationError =
                        '0';

                    aturModeEdit(jenis, false);

                    konfigurasi.editButton?.focus();
                }
            );
        });

    // =====================================================
    // 26. KONDISI AWAL FORM SETELAH HALAMAN DIMUAT
    // REVISI TAHAP 2
    // =====================================================

    Object.entries(kartuCatatan)
        .forEach(function ([jenis, konfigurasi]) {
            // Pertahankan input dari old() jika
            // validasi Laravel mengalami kegagalan.

            const sedangMemulihkanError =
                konfigurasi.hasValidationError ||
                (
                    page.dataset.hasError === '1' &&
                    konfigurasi.editing
                );

            aturModeEdit(
                jenis,
                konfigurasi.editing
            );

            if (
                sedangMemulihkanError &&
                konfigurasi.editing
            ) {
                // Tidak melakukan reset pada input.
                // Nilainya sudah dipulihkan oleh Blade.
                return;
            }

            if (!konfigurasi.editing) {
                // Form selesai disimpan sebelumnya,
                // sehingga tampil kosong.
                // Data tetap tersedia melalui Edit.
                return;
            }

            // Form baru tetap dapat digunakan
            // untuk menginput hasil penanganan.
        });

    if (bentukSanksi && sedangEditRekomendasi()) {
        const bentukAktif = bentukSanksi.value;

        perbaruiBentukSanksi(bentukAktif);
    }

    sinkronisasiSanksi();
    sinkronisasiDokumen();



    function validasiRekomendasi() {
        const textarea = kartuCatatan.rekomendasi?.textarea;
        if (!hasilPenanganan || !textarea) return false;

        if (!hasilPenanganan.value) {
            hasilPenanganan.reportValidity();
            return false;
        }

        if (hasilPenanganan.value === 'sanksi') {
            const tingkat = tingkatSanksi?.value || '';
            const bentuk = bentukSanksi?.value || '';
            const daftarBentuk = daftarBentukPadaTingkat(tingkat);

            if (!tingkat || !tersediaTingkatSanksi() ||
                Object.keys(daftarBentuk).length === 0) {
                if (sanctionHelp) {
                    sanctionHelp.textContent =
                        'Silakan pilih tingkat sanksi yang tersedia.';
                    sanctionHelp.hidden = false;
                }
                tingkatSanksi?.focus();
                tingkatSanksi?.reportValidity();
                return false;
            }

            if (!bentuk || !Object.prototype.hasOwnProperty.call(daftarBentuk, bentuk)) {
                bentukSanksi?.focus();
                bentukSanksi?.reportValidity();
                return false;
            }
        }

        if (!textarea.value.trim()) {
            textarea.setCustomValidity('Silakan isi rekomendasi akhir.');
            textarea.reportValidity();
            return false;
        }

        const pesanDokumen = validasiDokumen(fileInput?.files?.[0]);
        if (pesanDokumen) {
            tampilkanErrorDokumen(pesanDokumen);
            fileInput?.reportValidity();
            return false;
        }
        return true;
    }

    // Validasi bawaan browser dalam bahasa Indonesia.
    const pesanWajib = {
        hasil_penanganan: 'Silakan pilih hasil penanganan.',
        tingkat_sanksi: 'Silakan pilih tingkat sanksi.',
        bentuk_sanksi: 'Silakan pilih bentuk sanksi.',
        rekomendasi_akhir: 'Silakan isi rekomendasi akhir.',
        status_laporan: 'Silakan pilih status penanganan.',
        deskripsi: 'Silakan isi catatan penanganan.',
    };

    page.addEventListener('invalid', function (event) {
        const field = event.target;
        if (!field.willValidate || !field.validity) return;
        if (field.validity.customError) return;
        if (field.validity.valueMissing) {
            const jenis = field.closest('[data-note]')?.dataset.note;
            const pesanCatatan = field.tagName === 'TEXTAREA'
                ? ({ wawancara: 'Silakan isi catatan hasil wawancara.',
                     investigasi: 'Silakan isi catatan hasil investigasi.' })[jenis]
                : null;
            field.setCustomValidity(pesanWajib[field.name] || pesanCatatan ||
                (field.tagName === 'SELECT' ? 'Bagian ini wajib dipilih.' : 'Bagian ini wajib diisi.'));
            field.dataset.ccdLocalizedError = '1';
        }
    }, true);

    function bersihkanValidasiLokal(event) {
        const field = event.target;
        if (field.dataset?.ccdLocalizedError === '1') {
            field.setCustomValidity('');
            delete field.dataset.ccdLocalizedError;
        }
    }

    page.addEventListener('input', bersihkanValidasiLokal, true);
    page.addEventListener('change', bersihkanValidasiLokal, true);

    // =====================================================
    // 28. BERSIHKAN ERROR SAAT INPUT BERUBAH
    // =====================================================

    page.querySelectorAll(
        'textarea.ccd-control'
    ).forEach(function (textarea) {
        textarea.addEventListener(
            'input',
            function () {
                textarea.setCustomValidity('');

                textarea.removeAttribute(
                    'aria-invalid'
                );
            }
        );
    });

    // =====================================================
    // 29. CEGAH SUBMIT GANDA
    // =====================================================

    const formSedangDiproses = new Set();

    page.querySelectorAll('[data-ccd-form]')
        .forEach(function (form) {
            form.addEventListener(
                'submit',
                function (event) {
                    if (!bolehMenangani) {
                        event.preventDefault();
                        return;
                    }

                    if (formSedangDiproses.has(form)) {
                        event.preventDefault();
                        return;
                    }

                    const jenis =
                        form.dataset.noteForm;

                    if (
                        jenis &&
                        !kartuCatatan[jenis]?.editing
                    ) {
                        event.preventDefault();
                        return;
                    }

                    // VALIDASI REKOMENDASI

                    if (
                        jenis === 'rekomendasi' &&
                        !validasiRekomendasi()
                    ) {
                        event.preventDefault();
                        return;
                    }

                    // VALIDASI WAWANCARA DAN INVESTIGASI

                    if (
                        jenis === 'wawancara' ||
                        jenis === 'investigasi'
                    ) {
                        const textarea =
                            kartuCatatan[jenis]?.textarea;

                        if (!textarea?.value.trim()) {
                            event.preventDefault();

                            textarea?.setCustomValidity(
                                'Isi catatan tidak boleh kosong.'
                            );

                            textarea?.reportValidity();
                            textarea?.focus();

                            return;
                        }
                    }

                    // VALIDASI TRACKING

                    if (!jenis) {
                        const deskripsi =
                            form.querySelector(
                                '[name="deskripsi"]'
                            );

                        const status =
                            form.querySelector(
                                '[name="status_laporan"]'
                            );

                        if (
                            status?.disabled ||
                            !status?.value
                        ) {
                            event.preventDefault();
                            return;
                        }

                        if (
                            deskripsi &&
                            !deskripsi.value.trim()
                        ) {
                            event.preventDefault();

                            deskripsi.setCustomValidity(
                                'Catatan penanganan tidak boleh kosong.'
                            );

                            deskripsi.reportValidity();
                            deskripsi.focus();

                            return;
                        }
                    }

                    if (!form.checkValidity()) {
                        event.preventDefault();
                        form.reportValidity();
                        return;
                    }

                    // Tunggu respons server sebelum
                    // menganggap penyimpanan berhasil.
                    // Jangan reset input sebelum submit.

                    formSedangDiproses.add(form);

                    form.setAttribute(
                        'aria-busy',
                        'true'
                    );

                    const submitButton =
                        event.submitter ||
                        form.querySelector(
                            'button[type="submit"]'
                        );

                    if (submitButton) {
                        submitButton.dataset.originalText =
                            submitButton.textContent.trim();

                        submitButton.disabled = true;
                        submitButton.classList.add(
                            'is-loading'
                        );

                        submitButton.textContent =
                            'Menyimpan...';
                    }
                }
            );
        });

    // =====================================================
    // 30. PEMULIHAN SETELAH BROWSER BACK
    // =====================================================

    window.addEventListener(
        'pageshow',
        function (event) {
            if (!event.persisted) {
                return;
            }

            formSedangDiproses.clear();

            page.querySelectorAll(
                'form[aria-busy="true"]'
            ).forEach(function (form) {
                form.removeAttribute('aria-busy');

                form.querySelectorAll(
                    '.is-loading'
                ).forEach(function (button) {
                    button.classList.remove(
                        'is-loading'
                    );

                    button.disabled = false;

                    button.textContent =
                        button.dataset.originalText ||
                        'Simpan';
                });
            });

            Object.entries(kartuCatatan)
                .forEach(function ([jenis, konfigurasi]) {
                    aturModeEdit(
                        jenis,
                        konfigurasi.editing
                    );
                });

            sinkronisasiSanksi();
            sinkronisasiDokumen();
        }
    );

});
// =====================================================
// KATEGORI HASIL INVESTIGASI
// =====================================================

(() => {
    function initInvestigationCategories() {
        const page = document.getElementById('detailPengaduanPage');
        const card = page?.querySelector('[data-note="investigasi"]');
        const root = card?.querySelector('[data-investigation-categories]');
        const form = card?.querySelector('[data-note-form="investigasi"]');

        if (!root || !form || root.dataset.initialized === '1') return;

        root.dataset.initialized = '1';

        const fieldset = root.querySelector('[data-category-fieldset]');
        const checkboxes = [...root.querySelectorAll('[data-category-checkbox]')];
        const otherGroup = root.querySelector('[data-category-other-group]');
        const other = root.querySelector('[data-category-other]');
        const reasonGroup = root.querySelector('[data-category-reason-group]');
        const reason = root.querySelector('[data-category-reason]');
        const error = root.querySelector('[data-category-error]');

        let baseline;

        try {
            baseline = JSON.parse(root.dataset.baselineCodes || '[]');

            if (!Array.isArray(baseline)) {
                throw new Error('Baseline kategori tidak valid.');
            }

            baseline = baseline.map(String).sort();
        } catch (exception) {
            console.error(exception);
            fieldset.disabled = true;
            form.addEventListener('submit', event => {
                event.preventDefault();
                event.stopImmediatePropagation();
            }, true);

            if (error) {
                error.textContent = 'Data kategori gagal dimuat. Muat ulang halaman.';
                error.hidden = false;
            }

            return;
        }

        const baselineOther = String(
            root.dataset.baselineOther || ''
        ).trim();

        function isEditing() {
            return page.dataset.canManage === '1'
                && card.dataset.editing === '1'
                && card.dataset.readOnly !== '1';
        }

        function selectedCategories() {
            return checkboxes
                .filter(checkbox => checkbox.checked)
                .map(checkbox => checkbox.value)
                .sort();
        }

        function hasChanges() {
            const selected = selectedCategories();

            return JSON.stringify(selected) !== JSON.stringify(baseline)
                || (
                    selected.includes('lainnya')
                    && other.value.trim() !== baselineOther
                );
        }

        function showError(message = '') {
            if (!error) return;

            error.textContent = message;
            error.hidden = !message;
        }

        function synchronize() {
            const editing = isEditing();
            const selected = selectedCategories();
            const hasOther = selected.includes('lainnya');
            const changed = hasChanges();

            fieldset.disabled = !editing;

            checkboxes.forEach(checkbox => {
                checkbox.disabled = !editing;
            });

            otherGroup.hidden = !hasOther;
            other.disabled = !editing || !hasOther;
            other.required = editing && hasOther;

            if (!hasOther) {
                other.value = '';
                other.setCustomValidity('');
            }

            reasonGroup.hidden = !editing || !changed;
            reason.disabled = !editing || !changed;
            reason.required = editing && changed;

            if (!changed || !editing) {
                reason.value = '';
                reason.setCustomValidity('');
            }
        }

        function restoreSavedCategories() {
            checkboxes.forEach(checkbox => {
                checkbox.checked = baseline.includes(checkbox.value);
                checkbox.setCustomValidity('');
            });

            other.value = baselineOther;
            other.setCustomValidity('');

            reason.value = '';
            reason.setCustomValidity('');

            showError();
            synchronize();
        }

        function validateCategories() {
            showError();

            const selected = selectedCategories();

            if (!selected.length) {
                showError('Silakan pilih minimal satu kategori pengaduan.');
                checkboxes[0]?.focus();
                return false;
            }

            if (
                selected.includes('lainnya')
                && !other.value.trim()
            ) {
                showError('Penjelasan kategori pengaduan lainnya wajib diisi.');
                other.focus();
                return false;
            }

            if (other.value.length > 1000) {
                showError('Penjelasan kategori lainnya maksimal 1000 karakter.');
                other.focus();
                return false;
            }

            if (hasChanges() && !reason.value.trim()) {
                showError('Alasan perubahan kategori wajib diisi.');
                reason.focus();
                return false;
            }

            if (reason.value.length > 2000) {
                showError('Alasan perubahan kategori maksimal 2000 karakter.');
                reason.focus();
                return false;
            }

            return true;
        }

        // Perubahan checkbox kategori.

        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', () => {
                if (!isEditing()) return;

                showError();
                synchronize();
            });
        });

        // Penjelasan kategori lainnya.

        other.addEventListener('input', () => {
            other.setCustomValidity('');
            showError();
            synchronize();
        });

        // Alasan perubahan kategori.

        reason.addEventListener('input', () => {
            reason.setCustomValidity('');
            showError();
        });

        // Sinkronisasi tombol Edit.

        card.querySelector('[data-edit="investigasi"]')
            ?.addEventListener('click', () => {
                queueMicrotask(synchronize);
            });

        // Sinkronisasi tombol Batal.

        card.querySelector('[data-cancel-edit="investigasi"]')
            ?.addEventListener('click', () => {
                queueMicrotask(restoreSavedCategories);
            });

        // Mengikuti perubahan mode edit dari JavaScript utama.

        const observer = new MutationObserver(() => {
            synchronize();
        });

        observer.observe(card, {
            attributes: true,
            attributeFilter: [
                'data-editing',
                'data-read-only'
            ]
        });

        // Validasi sebelum submit form investigasi.

        form.addEventListener('submit', event => {
            synchronize();

            if (!isEditing() || !validateCategories()) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);

        // Sinkronisasi ketika halaman kembali dari browser cache.

        window.addEventListener('pageshow', () => {
            synchronize();
        });

        // Pertahankan input lama ketika validasi Laravel gagal.

        synchronize();
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initInvestigationCategories,
            { once: true }
        );
    } else {
        initInvestigationCategories();
    }
})();
