
document.addEventListener("DOMContentLoaded", function () {

    // ==================================================
    // 1. FORM REGISTRASI
    // ==================================================

    const form = document.getElementById("registerForm");

    if (form) {

        form.noValidate = true;

        const fields = {
            name: document.getElementById("name"),
            status_civitas: document.getElementById("status_civitas"),
            identity_number: document.getElementById("identity_number"),
            email: document.getElementById("email"),
            password: document.getElementById("password"),
            password_confirmation: document.getElementById("password_confirmation"),
        };

        const togglePassword = document.getElementById("togglePassword");

        const togglePasswordConfirmation = document.getElementById(
            "togglePasswordConfirmation"
        );

        const submitButton = document.getElementById("registerSubmit");

        const emailPattern = /^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/;

        let isSubmitting = false;


        // ==================================================
        // 2. TAMPILKAN / SEMBUNYIKAN KEDUA KATA SANDI
        // ==================================================

        function setupPasswordToggle(input, button, label) {

            if (!input || !button) return;

            button.addEventListener("click", function () {

                const isHidden = input.type === "password";

                input.type = isHidden ? "text" : "password";

                button.textContent = isHidden
                    ? "Sembunyikan"
                    : "Lihat";

                button.setAttribute(
                    "aria-pressed",
                    String(isHidden)
                );

                button.setAttribute(
                    "aria-label",
                    isHidden
                        ? "Sembunyikan " + label
                        : "Tampilkan " + label
                );

            });

        }

        setupPasswordToggle(
            fields.password,
            togglePassword,
            "kata sandi"
        );

        setupPasswordToggle(
            fields.password_confirmation,
            togglePasswordConfirmation,
            "konfirmasi kata sandi"
        );


        // ==================================================
        // 3. HAPUS PESAN KESALAHAN
        // ==================================================

        function clearError(input) {

            if (!input) return;

            const group = input.closest(".form-group");

            if (!group) return;

            group.querySelectorAll(
                ".login-error.client-validation-error"
            ).forEach(function (element) {
                element.remove();
            });

            input.setAttribute("aria-invalid", "false");

            if (
                input.getAttribute("aria-describedby") ===
                input.id + "-client-error"
            ) {
                input.removeAttribute("aria-describedby");
            }

        }


        // ==================================================
        // 4. TAMPILKAN PESAN KESALAHAN
        // ==================================================

        function showError(input, message) {

            if (!input) return;

            const group = input.closest(".form-group");

            if (!group) return;

            clearError(input);

            const error = document.createElement("div");

            error.className = "login-error client-validation-error";

            error.id = input.id + "-client-error";

            error.setAttribute("role", "alert");

            error.textContent = message;

            group.appendChild(error);

            input.setAttribute("aria-invalid", "true");

            input.setAttribute(
                "aria-describedby",
                error.id
            );

        }


        // ==================================================
        // 5. VALIDASI SETIAP FIELD
        // ==================================================

        function validateField(input) {

            if (!input) return true;

            const value = input.value.trim();

            clearError(input);

            switch (input.id) {

                case "name":

                    if (!value) {
                        showError(
                            input,
                            "Nama lengkap wajib diisi."
                        );
                        return false;
                    }

                    if (value.length > 255) {
                        showError(
                            input,
                            "Nama lengkap maksimal 255 karakter."
                        );
                        return false;
                    }

                    break;


                case "status_civitas":

                    if (!value) {
                        showError(
                            input,
                            "Silakan pilih status civitas."
                        );
                        return false;
                    }

                    if (![
                        "mahasiswa",
                        "dosen",
                        "tenaga_kependidikan"
                    ].includes(value)) {
                        showError(
                            input,
                            "Status civitas yang dipilih tidak valid."
                        );
                        return false;
                    }

                    break;


                case "identity_number":

                    if (!value) {
                        showError(
                            input,
                            "Nomor identitas wajib diisi."
                        );
                        return false;
                    }

                    if (value.length > 50) {
                        showError(
                            input,
                            "Nomor identitas maksimal 50 karakter."
                        );
                        return false;
                    }

                    break;


                case "email":

                if (!value) {
                    showError(
                        input,
                        "Email wajib diisi."
                    );
                    return false;
                }

                if (
                    !emailPattern.test(value) ||
                    value.length > 255
                ) {
                    showError(
                        input,
                        "Masukkan alamat email yang valid, misalnya nama@gmail.com."
                    );
                    return false;
                }

                // Mencegah kesalahan penulisan domain Gmail.
                const emailDomain = value
                    .split("@")
                    .pop()
                    .toLowerCase();

                if (["gail.com", "gmial.com","gial.com", "gmail.cum", "gmail.cam"].includes(emailDomain)) {
                    showError(
                        input,
                        "Domain email salah. Jika menggunakan Gmail, tulis @gmail.com."
                    );
                    return false;
                }

                break;


                case "password":

                    if (!input.value) {
                        showError(
                            input,
                            "Kata sandi wajib diisi."
                        );
                        return false;
                    }

                    if (input.value.length < 10) {
                        showError(
                            input,
                            "Kata sandi minimal 10 karakter."
                        );
                        return false;
                    }

                    break;


                case "password_confirmation":

                    if (!input.value) {
                        showError(
                            input,
                            "Konfirmasi kata sandi wajib diisi."
                        );
                        return false;
                    }

                    if (
                        fields.password &&
                        input.value !== fields.password.value
                    ) {
                        showError(
                            input,
                            "Konfirmasi kata sandi tidak sesuai."
                        );
                        return false;
                    }

                    break;

            }

            return true;

        }


        // ==================================================
        // 6. VALIDASI KETIKA FIELD DIGUNAKAN
        // ==================================================

        Object.values(fields).forEach(function (input) {

            if (!input) return;

            input.addEventListener("blur", function () {
                validateField(input);
            });


            input.addEventListener("input", function () {

                const group = input.closest(".form-group");

                const hasError = group?.querySelector(
                    ".login-error.client-validation-error"
                );

                if (hasError) {
                    validateField(input);
                }


                // Periksa ulang konfirmasi jika password berubah.
                if (
                    input === fields.password &&
                    fields.password_confirmation?.value
                ) {
                    validateField(
                        fields.password_confirmation
                    );
                }

            });


            if (input.tagName === "SELECT") {

                input.addEventListener("change", function () {
                    validateField(input);
                });

            }

        });


        // ==================================================
        // 7. VALIDASI SEBELUM REGISTRASI
        // ==================================================

        form.addEventListener("submit", function (event) {

            if (isSubmitting) {
                event.preventDefault();
                return;
            }

            let isValid = true;

            let firstInvalidInput = null;

            Object.values(fields).forEach(function (input) {

                if (!input) return;

                const fieldIsValid = validateField(input);

                if (!fieldIsValid) {

                    isValid = false;

                    if (!firstInvalidInput) {
                        firstInvalidInput = input;
                    }

                }

            });


            if (!isValid) {

                event.preventDefault();

                if (firstInvalidInput) {
                    firstInvalidInput.focus();
                }

                return;

            }


            // Mencegah pengiriman formulir berulang.
            isSubmitting = true;

            if (submitButton) {

                submitButton.disabled = true;

                submitButton.setAttribute(
                    "aria-disabled",
                    "true"
                );

            }

        });

    }


    // ==================================================
    // 8. AUTO CLOSE POP-UP REGISTRASI BERHASIL
    // ==================================================

    const overlay = document.getElementById(
        "registrationSuccessOverlay"
    );

    if (overlay) {

        setTimeout(function () {

            overlay.classList.add("is-closing");

            setTimeout(function () {

                overlay.remove();

            }, 350);

        }, 4000);

    }

});
