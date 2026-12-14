document.addEventListener('DOMContentLoaded', function () {

    // ==================================================
    // 1. TAMPILKAN / SEMBUNYIKAN KATA SANDI LOGIN
    // ==================================================

    const passwordInput = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');

    if (passwordInput && togglePassword) {

        togglePassword.addEventListener('click', function () {

            const isHidden = passwordInput.type === 'password';

            passwordInput.type = isHidden ? 'text' : 'password';

            togglePassword.textContent = isHidden
                ? 'Sembunyikan'
                : 'Lihat';

            togglePassword.setAttribute(
                'aria-pressed',
                String(isHidden)
            );

            togglePassword.setAttribute(
                'aria-label',
                isHidden
                    ? 'Sembunyikan kata sandi'
                    : 'Tampilkan kata sandi'
            );

        });

    }


    // ==================================================
    // 2. POP-UP REGISTRASI BERHASIL
    // ==================================================

    const successPopup = document.getElementById(
        'registrationSuccessOverlay'
    );

    if (successPopup) {

        // Tampilkan pop-up selama 3 detik.
        setTimeout(function () {

            successPopup.classList.add('is-closing');

            // Hapus pop-up setelah transisi selesai.
            setTimeout(function () {

                successPopup.remove();

            }, 350);

        }, 3000);

    }

});
