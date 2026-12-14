/* ========================================================
   CAMPUSCARE - EDIT AKUN PENGGUNA
   ======================================================== */

document.addEventListener('DOMContentLoaded', function () {

    'use strict';


    // ==========================================
    // 1. IDENTIFIKASI ELEMEN HALAMAN
    // ==========================================

    const form = document.getElementById('eaFormEdit');

    const roleSelect = document.getElementById('eaRole');

    const saveButton = document.getElementById('eaSimpan');

    const alertBox = document.getElementById('eaDynamicAlert');


    // Pastikan JavaScript hanya berjalan
    // pada halaman Edit Akun.

    if (!form || !roleSelect || !saveButton) {

        return;

    }


    // Mencegah pengiriman formulir berulang.

    let sedangMenyimpan = false;


    // ==========================================
    // 2. TAMPILKAN PESAN ERROR
    // ==========================================

    function tampilkanPesan(pesan) {

        if (!alertBox) {

            window.alert(pesan);

            return;

        }


        alertBox.textContent = pesan;

        alertBox.hidden = false;


        alertBox.classList.remove(
            'ea-alert-success'
        );


        alertBox.classList.add(
            'ea-alert-error'
        );


        alertBox.scrollIntoView({

            behavior: 'smooth',

            block: 'nearest'

        });

    }


    // ==========================================
    // 3. STATUS LOADING TOMBOL SIMPAN
    // ==========================================

    function ubahLoading(aktif) {

        saveButton.disabled = aktif;


        const label = saveButton.querySelector('span');


        if (label) {

            label.textContent = aktif

                ? 'Menyimpan...'

                : 'Simpan Perubahan';

        }

    }


    // ==========================================
    // 4. KIRIM PERMINTAAN KE SERVER
    // ==========================================

    async function kirimPermintaan(url, data) {

        const response = await fetch(url, {

            method: 'POST',

            headers: {

                'Accept': 'application/json',

                'X-Requested-With': 'XMLHttpRequest'

            },

            credentials: 'same-origin',

            body: data

        });


        // ======================================
        // VALIDASI RESPON SERVER
        // ======================================

        if (!response.ok) {

            let pesan = 'Perubahan gagal disimpan.';


            try {

                const hasil = await response.json();


                if (hasil.message) {

                    pesan = hasil.message;

                }


                // Ambil seluruh pesan validasi Laravel.

                if (hasil.errors) {

                    const semuaError = Object.values(
                        hasil.errors
                    ).flat();


                    if (semuaError.length > 0) {

                        pesan = semuaError.join(' ');

                    }

                }

            } catch (error) {

                // Gunakan pesan bawaan apabila
                // respons server bukan JSON.

            }


            // ==================================
            // SESI LOGIN BERAKHIR
            // ==================================

            if (response.status === 401) {

                pesan =
                    'Sesi login telah berakhir. Silakan login kembali.';

            }


            // ==================================
            // AKSES TIDAK DIIZINKAN
            // ==================================

            if (response.status === 403) {

                pesan =
                    'Anda tidak memiliki izin untuk melakukan perubahan ini.';

            }


            // ==================================
            // CSRF TOKEN KEDALUWARSA
            // ==================================

            if (response.status === 419) {

                pesan =
                    'Sesi formulir telah kedaluwarsa. Muat ulang halaman.';

            }


            throw new Error(pesan);

        }


        return response;

    }


    // ==========================================
    // 5. PROSES PENYIMPANAN FORMULIR
    // ==========================================

    form.addEventListener('submit', async function (event) {


        // ======================================
        // CEGAH PENGIRIMAN GANDA
        // ======================================

        if (sedangMenyimpan) {

            event.preventDefault();

            return;

        }


        // ======================================
        // IDENTIFIKASI PERUBAHAN ROLE
        // ======================================

        const roleAwal = String(

            roleSelect.dataset.originalRole || ''

        );


        const roleBaru = roleSelect.disabled

            ? roleAwal

            : String(roleSelect.value || '');


        const roleBerubah =

            roleBaru !== roleAwal;


        // ======================================
        // ROLE TIDAK BERUBAH
        // ======================================

        // Jika hanya memperbarui profil,
        // gunakan pengiriman formulir Laravel
        // secara normal.

        if (!roleBerubah) {

            sedangMenyimpan = true;

            ubahLoading(true);

            return;

        }


        // ======================================
        // ROLE BERUBAH
        // ======================================

        event.preventDefault();


        // Validasi formulir sebelum dikirim.

        if (!form.reportValidity()) {

            return;

        }


        // Ambil endpoint perubahan role
        // dari atribut data-role-url pada Blade.

        const roleUrl = form.dataset.roleUrl;


        if (!roleUrl) {

            tampilkanPesan(

                'Endpoint perubahan role tidak tersedia.'

            );

            return;

        }


        // ======================================
        // VALIDASI CSRF TOKEN
        // ======================================

        const tokenInput = form.querySelector(

            'input[name="_token"]'

        );


        if (!tokenInput || !tokenInput.value) {

            tampilkanPesan(

                'Token keamanan tidak tersedia. Silakan muat ulang halaman.'

            );

            return;

        }


        // ======================================
        // AKTIFKAN STATUS LOADING
        // ======================================

        sedangMenyimpan = true;

        ubahLoading(true);


        // Sembunyikan notifikasi sebelumnya.

        if (alertBox) {

            alertBox.hidden = true;

        }


        let dataUtamaTersimpan = false;


        try {

            // ==================================
            // 6. SIMPAN DATA PENGGUNA
            // ==================================

            const dataPengguna = new FormData(form);


            // Role tidak dikirim ke endpoint
            // pembaruan profil karena proses
            // perubahan role menggunakan
            // endpoint tersendiri.

            dataPengguna.delete('role_id');


            await kirimPermintaan(

                form.action,

                dataPengguna

            );


            dataUtamaTersimpan = true;


            // ==================================
            // 7. SIMPAN ROLE PENGGUNA
            // ==================================

            const dataRole = new FormData();


            // CSRF token Laravel.

            dataRole.append(

                '_token',

                tokenInput.value

            );


            // HTTP method PATCH.

            dataRole.append(

                '_method',

                'PATCH'

            );


            // Role baru yang dipilih.

            dataRole.append(

                'role_id',

                roleBaru

            );


            // Kirim perubahan role.

            await kirimPermintaan(

                roleUrl,

                dataRole

            );


            // ==================================
            // 8. TAMPILKAN DATA TERBARU
            // ==================================

            window.location.reload();


        } catch (error) {


            // ==================================
            // 9. PENANGANAN GAGAL SIMPAN
            // ==================================

            const pesan = dataUtamaTersimpan

                ? 'Data pengguna telah disimpan, tetapi perubahan role gagal. ' +
                  error.message +
                  ' Periksa kembali role sebelum mencoba lagi.'

                : error.message;


            tampilkanPesan(pesan);


            // Aktifkan kembali tombol simpan
            // agar pengguna dapat mencoba ulang.

            sedangMenyimpan = false;

            ubahLoading(false);

        }

    });

});
