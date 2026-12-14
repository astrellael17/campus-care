/* ============================================================
   CAMPUSCARE - DASHBOARD DIVISI RISET
   File: resources/js/divisiRiset/divisiRiset.js
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const dashboard = document.getElementById(
        'divisiRisetDashboard'
    );

    if (!dashboard) {
        return;
    }

    const filterPeriode = dashboard.querySelector(
        '[data-riset-period-select]'
    );

    if (!filterPeriode) {
        return;
    }

    let sedangMemproses = false;

    filterPeriode.addEventListener('change', function () {
        if (sedangMemproses) {
            return;
        }

        const form = filterPeriode.form;

        if (!form) {
            return;
        }

        const periode = String(filterPeriode.value);

        const periodeDiizinkan = [
            'semua',
            '1',
            '2',
            '3',
            '4',
            '5',
            '6',
            '7',
            '8',
            '9',
            '10',
            '11',
            '12'
        ];

        if (!periodeDiizinkan.includes(periode)) {
            return;
        }

        if (!form.reportValidity()) {
            return;
        }

        sedangMemproses = true;

        dashboard.setAttribute(
            'aria-busy',
            'true'
        );

        form.requestSubmit();
    });

    window.addEventListener('pageshow', function () {
        sedangMemproses = false;

        dashboard.removeAttribute('aria-busy');
    });
});
