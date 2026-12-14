
/* =========================================================
   CAMPUSCARE — STATISTIK LAPORAN
   FINAL JAVASCRIPT

   1. Filter Tahun Akademik
   2. Grafik Horizontal dan Vertikal
   3. Distribusi Unit Akademik
   4. Tab Detail Rekomendasi Sanksi
   5. Aksesibilitas dan Browser Cache
   ========================================================= */


/* =========================================================
   1. INISIALISASI HALAMAN
   ========================================================= */

function initStatistikLaporan() {

    const page = document.getElementById(
        'statistikLaporanPage'
    );

    if (!page) {
        return;
    }

    if (page.dataset.slInitialized === 'true') {
        return;
    }

    page.dataset.slInitialized = 'true';


    /* =====================================================
       2. KONFIGURASI FILTER TAHUN AKADEMIK
       ===================================================== */

    const periodForm = document.getElementById(
        'slPeriodForm'
    );

    const periodSelect = page.querySelector(
        '[data-sl-period]'
    );

    let sedangMemuat = false;

    let periodeAwal = periodSelect?.value ?? '';


    /* =====================================================
       3. FILTER TAHUN AKADEMIK OTOMATIS
       ===================================================== */

    if (periodForm && periodSelect) {

        periodSelect.addEventListener(
            'change',
            function () {

                if (sedangMemuat) {
                    return;
                }

                if (
                    !periodSelect.value ||
                    periodSelect.value === periodeAwal
                ) {
                    return;
                }

                periodForm.requestSubmit();

            }
        );


        // Mencegah pengiriman form berulang.

        periodForm.addEventListener(
            'submit',
            function (event) {

                if (sedangMemuat) {

                    event.preventDefault();

                    return;
                }

                sedangMemuat = true;

                periodForm.setAttribute(
                    'aria-busy',
                    'true'
                );

                // Select tidak dinonaktifkan agar
                // nilai tahun tetap dikirim ke server.

                periodForm.style.cursor = 'progress';

            }
        );

    }


    /* =====================================================
       4. VALIDASI NILAI PERSENTASE GRAFIK
       ===================================================== */

    function normalisasiPersentase(nilai) {

        const angka = Number(nilai);

        if (!Number.isFinite(angka)) {
            return 0;
        }

        return Math.min(
            100,
            Math.max(0, angka)
        );

    }


    /* =====================================================
       5. GRAFIK HORIZONTAL
       ===================================================== */

    function tampilkanGrafikHorizontal() {

        const grafikHorizontal = page.querySelectorAll(
            '[data-sl-width]'
        );

        grafikHorizontal.forEach(function (element) {

            const persentase = normalisasiPersentase(
                element.dataset.slWidth
            );

            element.style.width =
                persentase + '%';

        });

    }


    /* =====================================================
       6. GRAFIK VERTIKAL / LAPORAN BULANAN
       ===================================================== */

    function tampilkanGrafikVertikal() {

        const grafikVertikal = page.querySelectorAll(
            '[data-sl-height]'
        );

        grafikVertikal.forEach(function (element) {

            const persentase = normalisasiPersentase(
                element.dataset.slHeight
            );

            element.style.height =
                persentase + '%';

        });

    }


    /* =====================================================
       7. INISIALISASI SELURUH GRAFIK EXISTING
       ===================================================== */

    function tampilkanSeluruhGrafik() {

        tampilkanGrafikHorizontal();

        tampilkanGrafikVertikal();

    }


    /* =====================================================
       8. ANIMASI GRAFIK
       ===================================================== */

    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    if (reducedMotion) {

        tampilkanSeluruhGrafik();

    } else {

        window.requestAnimationFrame(function () {

            window.requestAnimationFrame(function () {

                tampilkanSeluruhGrafik();

            });

        });

    }


    /* =====================================================
       9. INISIALISASI KOMPONEN INTERAKTIF
       ===================================================== */

    initAcademicUnitCharts(page);

    initSanctionDetailTabs(page);


    /* =====================================================
       10. PEMULIHAN HALAMAN DARI CACHE BROWSER
       ===================================================== */

    window.addEventListener(
        'pageshow',
        function (event) {

            if (!event.persisted) {
                return;
            }

            sedangMemuat = false;

            if (periodForm) {

                periodForm.removeAttribute(
                    'aria-busy'
                );

                periodForm.style.cursor = '';

            }

            if (periodSelect) {

                periodeAwal = periodSelect.value;

            }

            tampilkanSeluruhGrafik();

        }
    );

}


/* =========================================================
   11. HELPER KOMPONEN TAB INTERAKTIF

   Digunakan oleh:
   - Distribusi Unit Akademik
   - Detail Rekomendasi Sanksi

   Setiap grup memiliki state independen.
   ========================================================= */

function initStatistikTabs(
    root,
    configuration
) {

    if (!root) {
        return;
    }

    const {
        tabSelector,
        panelSelector,
        tabKey,
        panelKey,
        initializationKey
    } = configuration;


    // Mencegah inisialisasi dan listener ganda.

    if (
        root.dataset[initializationKey] === 'true'
    ) {
        return;
    }


    const tabs = Array.from(
        root.querySelectorAll(tabSelector)
    );

    const panels = Array.from(
        root.querySelectorAll(panelSelector)
    );


    if (!tabs.length || !panels.length) {
        return;
    }


    /* =====================================================
       A. AKTIVASI TAB
       ===================================================== */

    function activateTab(kode) {

        const activeTab = tabs.find(
            (tab) => tab.dataset[tabKey] === kode
        );

        const activePanel = panels.find(
            (panel) => panel.dataset[panelKey] === kode
        );


        if (!activeTab || !activePanel) {
            return;
        }


        // Mengatur seluruh tombol tab.

        tabs.forEach(function (tab) {

            const isActive =
                tab.dataset[tabKey] === kode;

            tab.classList.toggle(
                'is-active',
                isActive
            );

            tab.setAttribute(
                'aria-selected',
                String(isActive)
            );

            tab.setAttribute(
                'tabindex',
                isActive ? '0' : '-1'
            );

        });


        // Menampilkan panel sesuai pilihan.

        panels.forEach(function (panel) {

            const isActive =
                panel.dataset[panelKey] === kode;

            panel.hidden = !isActive;

        });

    }


    /* =====================================================
       B. EVENT KLIK DAN NAVIGASI KEYBOARD
       ===================================================== */

    tabs.forEach(function (tab, index) {

        tab.addEventListener(
            'click',
            function () {

                activateTab(
                    tab.dataset[tabKey]
                );

            }
        );


        tab.addEventListener(
            'keydown',
            function (event) {

                let nextIndex = index;


                switch (event.key) {

                    case 'ArrowRight':

                        nextIndex =
                            (index + 1) % tabs.length;

                        break;


                    case 'ArrowLeft':

                        nextIndex =
                            (index - 1 + tabs.length)
                            % tabs.length;

                        break;


                    case 'Home':

                        nextIndex = 0;

                        break;


                    case 'End':

                        nextIndex =
                            tabs.length - 1;

                        break;


                    default:

                        return;

                }


                event.preventDefault();


                const nextTab = tabs[nextIndex];

                if (!nextTab) {
                    return;
                }


                activateTab(
                    nextTab.dataset[tabKey]
                );

                nextTab.focus();

            }
        );

    });


    /* =====================================================
       C. TAB DEFAULT
       ===================================================== */

    const initialTab = tabs.find(
        function (tab) {

            return tab.getAttribute(
                'aria-selected'
            ) === 'true';

        }
    ) || tabs[0];


    activateTab(
        initialTab.dataset[tabKey]
    );


    root.dataset[initializationKey] = 'true';

}


/* =========================================================
   12. DISTRIBUSI PENGADUAN BERDASARKAN UNIT AKADEMIK
   ========================================================= */

function initAcademicUnitCharts(page) {

    const section = page.querySelector(
        '[data-sl-unit-section]'
    );


    if (!section) {
        return;
    }


    if (
        section.dataset.slUnitInitialized === 'true'
    ) {
        return;
    }


    /* =====================================================
       A. SUMBER DATA PELAPOR DAN TERLAPOR
       ===================================================== */

    const sourceSelect = section.querySelector(
        '[data-sl-unit-source]'
    );

    const sourcePanels = Array.from(
        section.querySelectorAll(
            '[data-sl-unit-source-panel]'
        )
    );


    /* =====================================================
       B. PERGANTIAN SUMBER DATA
       ===================================================== */

    function activateSource(source) {

        const sumberValid = [
            'pelapor',
            'terlapor'
        ];


        if (!sumberValid.includes(source)) {
            source = 'pelapor';
        }


        sourcePanels.forEach(function (panel) {

            const isActive =
                panel.dataset.slUnitSourcePanel
                === source;

            panel.hidden = !isActive;

        });


        if (
            sourceSelect &&
            sourceSelect.value !== source
        ) {

            sourceSelect.value = source;

        }

    }


    /* =====================================================
       C. EVENT PERGANTIAN SUMBER DATA
       ===================================================== */

    if (sourceSelect && sourcePanels.length) {

        sourceSelect.addEventListener(
            'change',
            function () {

                activateSource(
                    sourceSelect.value
                );

            }
        );


        activateSource(
            sourceSelect.value || 'pelapor'
        );

    }


    /* =====================================================
       D. INISIALISASI TAB SETIAP CARD

       Card Mahasiswa:
       Fakultas | Program Studi

       Card Dosen dan Tenaga Kependidikan:
       Biro/Unit Kerja | Dosen
       ===================================================== */

    const academicCards = section.querySelectorAll(
        '[data-sl-unit-card]'
    );


    academicCards.forEach(function (card) {

        initStatistikTabs(
            card,
            {
                tabSelector:
                    '[data-sl-unit-tab]',

                panelSelector:
                    '[data-sl-unit-panel]',

                tabKey:
                    'slUnitTab',

                panelKey:
                    'slUnitPanel',

                initializationKey:
                    'slUnitTabsInitialized'
            }
        );

    });


    /* =====================================================
       E. PENANDA INISIALISASI
       ===================================================== */

    section.dataset.slUnitInitialized = 'true';

}


/* =========================================================
   13. TAB DETAIL REKOMENDASI SANKSI

   Mempertahankan fitur existing:
   Mahasiswa | Dosen dan Tendik
   ========================================================= */

function initSanctionDetailTabs(page) {

    if (!page) {
        return;
    }


    initStatistikTabs(
        page,
        {
            tabSelector:
                '[data-sl-sanction-tab]',

            panelSelector:
                '[data-sl-sanction-panel]',

            tabKey:
                'slSanctionTab',

            panelKey:
                'slSanctionPanel',

            initializationKey:
                'slTabsInitialized'
        }
    );

}


/* =========================================================
   14. BOOTSTRAP STATISTIK LAPORAN
   ========================================================= */

if (document.readyState === 'loading') {

    document.addEventListener(
        'DOMContentLoaded',
        initStatistikLaporan,
        {
            once: true
        }
    );

} else {

    initStatistikLaporan();

}
