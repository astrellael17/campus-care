
/* =====================================================
   CAMPUSCARE - DASS-21
   ===================================================== */

document.addEventListener("DOMContentLoaded", function () {

    "use strict";

    // ==========================================
    // 1. ELEMEN UTAMA
    // ==========================================

    const form = document.getElementById("dass21Form");

    if (!form) {
        return;
    }

    const steps = Array.from(
        form.querySelectorAll(".dass-step")
    );

    const prevButton =
        document.getElementById("prevDassStep");

    const nextButton =
        document.getElementById("nextDassStep");

    const submitButton =
        document.getElementById("submitDass");

    const progressTitle =
        document.getElementById("progressTitle");

    const progressPercent =
        document.getElementById("progressPercent");

    const progressBar =
        document.getElementById("progressBarFill");

    const progressDescription =
        document.getElementById("progressDescription");

    const stepCounter =
        document.getElementById("dassStepCounter");

    const totalSteps = steps.length;

    let currentStep = 0;
    let isSubmitting = false;

    // ==========================================
    // 2. PERIKSA ELEMEN
    // ==========================================

    if (
        totalSteps === 0 ||
        !prevButton ||
        !nextButton ||
        !submitButton
    ) {
        console.error(
            "CampusCare: Elemen navigasi DASS-21 tidak lengkap."
        );

        return;
    }

    // ==========================================
    // 3. AMBIL NOMOR PERTANYAAN
    // ==========================================

    function getQuestionNumber(questionCard) {

        return Number(
            questionCard.dataset.question
        );

    }

    // ==========================================
    // 4. PERBARUI PROGRES
    // ==========================================

    function updateProgress() {

        const stepNumber = currentStep + 1;

        const percentage = Math.round(
            (stepNumber / totalSteps) * 100
        );

        if (progressTitle) {
            progressTitle.textContent =
                `Bagian ${stepNumber} dari ${totalSteps}`;
        }

        if (progressPercent) {
            progressPercent.textContent =
                `${percentage}%`;
        }

        if (progressBar) {

            progressBar.style.width =
                `${percentage}%`;

            progressBar.setAttribute(
                "aria-valuenow",
                String(percentage)
            );

        }

        if (stepCounter) {
            stepCounter.textContent =
                `${stepNumber} / ${totalSteps}`;
        }

        if (progressDescription) {

            const questions = Array.from(
                steps[currentStep].querySelectorAll(
                    ".question-card"
                )
            );

            if (questions.length > 0) {

                const firstNumber =
                    getQuestionNumber(questions[0]);

                const lastNumber =
                    getQuestionNumber(
                        questions[questions.length - 1]
                    );

                const totalQuestions =
                    form.querySelectorAll(
                        ".question-card"
                    ).length;

                progressDescription.textContent =
                    `Pertanyaan ${firstNumber}–${lastNumber} dari ${totalQuestions}`;

            }

        }

    }

    // ==========================================
    // 5. TAMPILKAN TAHAP
    // ==========================================

    function showStep(stepIndex) {

        if (
            stepIndex < 0 ||
            stepIndex >= totalSteps
        ) {
            return;
        }

        currentStep = stepIndex;

        steps.forEach(function (step, index) {

            const isActive =
                index === currentStep;

            step.classList.toggle(
                "active",
                isActive
            );

            step.hidden = !isActive;

            step.setAttribute(
                "aria-hidden",
                isActive ? "false" : "true"
            );

        });

        // Tombol kembali hanya aktif
        // setelah tahap pertama.

        prevButton.disabled =
            currentStep === 0 || isSubmitting;

        // Apakah sedang di tahap terakhir?

        const isLastStep =
            currentStep === totalSteps - 1;

        nextButton.hidden =
            isLastStep;

        // Tampilkan tombol Kirim Jawaban
        // hanya pada tahap terakhir.

        submitButton.hidden =
            !isLastStep;

        // Aktifkan tombol kirim.
        // Validasi tetap dilakukan
        // ketika tombol ditekan.

        submitButton.disabled =
            !isLastStep || isSubmitting;

        updateProgress();

    }

    // ==========================================
    // 6. HAPUS ERROR PERTANYAAN
    // ==========================================

    function clearQuestionError(questionCard) {

        questionCard.classList.remove(
            "has-error"
        );

        const errorMessage =
            questionCard.querySelector(
                ".question-error"
            );

        if (errorMessage) {
            errorMessage.hidden = true;
        }

        const radios =
            questionCard.querySelectorAll(
                'input[type="radio"]'
            );

        radios.forEach(function (radio) {
            radio.removeAttribute("aria-invalid");
        });

    }

    // ==========================================
    // 7. TAMPILKAN ERROR PERTANYAAN
    // ==========================================

    function showQuestionError(questionCard) {

        questionCard.classList.add(
            "has-error"
        );

        const errorMessage =
            questionCard.querySelector(
                ".question-error"
            );

        if (errorMessage) {
            errorMessage.hidden = false;
        }

        const radios =
            questionCard.querySelectorAll(
                'input[type="radio"]'
            );

        radios.forEach(function (radio) {

            radio.setAttribute(
                "aria-invalid",
                "true"
            );

        });

    }

    // ==========================================
    // 8. VALIDASI SATU TAHAP
    // ==========================================

    function validateStep(stepIndex) {

        const step = steps[stepIndex];

        const questions = Array.from(
            step.querySelectorAll(".question-card")
        );

        let firstInvalidQuestion = null;

        questions.forEach(function (questionCard) {

            const selectedAnswer =
                questionCard.querySelector(
                    'input[type="radio"]:checked'
                );

            if (selectedAnswer) {

                clearQuestionError(questionCard);

            } else {

                showQuestionError(questionCard);

                if (!firstInvalidQuestion) {
                    firstInvalidQuestion =
                        questionCard;
                }

            }

        });

        if (firstInvalidQuestion) {

            firstInvalidQuestion.scrollIntoView({
                behavior: "smooth",
                block: "center"
            });

            const firstRadio =
                firstInvalidQuestion.querySelector(
                    'input[type="radio"]'
                );

            if (firstRadio) {

                firstRadio.focus({
                    preventScroll: true
                });

            }

            return false;
        }

        return true;

    }

    // ==========================================
    // 9. VALIDASI SEMUA 21 PERTANYAAN
    // ==========================================

    function validateAllSteps() {

        for (
            let index = 0;
            index < totalSteps;
            index++
        ) {

            const questions =
                steps[index].querySelectorAll(
                    ".question-card"
                );

            const hasMissingAnswer =
                Array.from(questions).some(
                    function (questionCard) {

                        return !questionCard.querySelector(
                            'input[type="radio"]:checked'
                        );

                    }
                );

            if (hasMissingAnswer) {

                // Kembali ke tahap dengan
                // pertanyaan belum dijawab.

                showStep(index);

                validateStep(index);

                return false;
            }

        }

        return true;

    }

    // ==========================================
    // 10. TOMBOL SELANJUTNYA
    // ==========================================

    nextButton.addEventListener(
        "click",
        function () {

            if (isSubmitting) {
                return;
            }

            if (!validateStep(currentStep)) {
                return;
            }

            if (currentStep < totalSteps - 1) {

                showStep(currentStep + 1);

            }

        }
    );

    // ==========================================
    // 11. TOMBOL KEMBALI
    // ==========================================

    prevButton.addEventListener(
        "click",
        function () {

            if (isSubmitting) {
                return;
            }

            if (currentStep > 0) {

                showStep(currentStep - 1);

            }

        }
    );

    // ==========================================
    // 12. PERUBAHAN JAWABAN
    // ==========================================

    form.addEventListener(
        "change",
        function (event) {

            if (!event.target.matches(
                'input[type="radio"]'
            )) {
                return;
            }

            const questionCard =
                event.target.closest(
                    ".question-card"
                );

            if (questionCard) {

                clearQuestionError(questionCard);

            }

        }
    );

    // ==========================================
    // 13. TOMBOL KIRIM JAWABAN
    // ==========================================

    form.addEventListener(
        "submit",
        function (event) {

            // Mencegah pengiriman berulang.

            if (isSubmitting) {

                event.preventDefault();

                return;
            }

            // Pastikan user berada
            // pada tahap terakhir.

            if (currentStep !== totalSteps - 1) {

                event.preventDefault();

                showStep(totalSteps - 1);

                return;
            }

            // Memastikan seluruh 21 jawaban
            // telah dipilih.

            const isValid =
                validateAllSteps();

            if (!isValid) {

                event.preventDefault();

                return;
            }

            // Pastikan URL POST tersedia.

            if (
                !form.action ||
                form.method.toLowerCase() !== "post"
            ) {

                event.preventDefault();

                console.error(
                    "CampusCare: Form DASS-21 belum memiliki method POST."
                );

                return;
            }

            // Semua validasi berhasil.
            // Biarkan browser mengirim form
            // ke Laravel melalui POST.

            isSubmitting = true;

            submitButton.disabled = true;

            submitButton.textContent =
                "Mengirim Jawaban...";

            nextButton.disabled = true;

            prevButton.disabled = true;

        }
    );

    // ==========================================
    // 14. INISIALISASI
    // ==========================================

    showStep(0);

    console.info(
        "CampusCare DASS-21 siap digunakan."
    );

});
