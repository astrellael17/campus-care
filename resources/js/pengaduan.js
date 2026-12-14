document.addEventListener("DOMContentLoaded", () => {
    "use strict";

    /* =========================================================
       CAMPUSCARE - FORMULIR PENGADUAN PELAPOR
       ========================================================= */

    const form = document.getElementById("pengaduanForm");

    if (form) {
        const panels = Array.from(
            form.querySelectorAll(".form-panel[data-step]")
        );

        const indicators = Array.from(
            document.querySelectorAll("[data-step-indicator]")
        );

        const previousButton = document.getElementById("prevStep");
        const nextButton = document.getElementById("nextStep");
        const submitButton = document.getElementById("submitStep");
        const stepCounter = document.getElementById("stepCounter");
        const formCard = document.getElementById("form-card");

        const progressTrack = document.getElementById(
            "pengaduanProgressTrack"
        );

        const progressFill = document.getElementById(
            "pengaduanProgressFill"
        );

        const fileInput = document.getElementById("bukti");
        const fileError = document.getElementById("fileError");

        const categoryInputs = Array.from(
            form.querySelectorAll(
                'input[name="jenis_kekerasan[]"]'
            )
        );

        const otherCategoryGroup = document.getElementById(
            "kategoriLainnyaGroup"
        );

        const otherCategoryInput = document.getElementById(
            "keterangan_lainnya"
        );

        const terlaporRequiredMarks = Array.from(
            form.querySelectorAll(".terlapor-required-mark")
        );

        const totalSteps = panels.length;

        let currentStep = 1;
        let isSubmitting = false;

        /* =====================================================
           1. MEMBACA DATA PROGRAM STUDI
           ===================================================== */

        let daftarProdi = {};

        try {
            const rawData = form.dataset.daftarProdi;

            if (rawData) {
                const parsedData = JSON.parse(rawData);

                if (
                    parsedData &&
                    typeof parsedData === "object" &&
                    !Array.isArray(parsedData)
                ) {
                    daftarProdi = parsedData;
                }
            }
        } catch (error) {
            console.error(
                "Data program studi CampusCare tidak valid:",
                error
            );
        }

        /* =====================================================
           2. MEMBACA KATEGORI PENGADUAN
           ===================================================== */

        function getSelectedCategories() {
            return categoryInputs
                .filter(input => input.checked)
                .map(input => input.value);
        }

        function isOtherCategorySelected() {
            return getSelectedCategories().includes("lainnya");
        }

        /* =====================================================
           3. VISIBILITAS FIELD KONDISIONAL
           ===================================================== */

        function toggleField(
            group,
            visible,
            input,
            required = true
        ) {
            if (!group) {
                return;
            }

            group.hidden = !visible;

            if (!input) {
                return;
            }

            input.disabled = !visible;
            input.required = visible && required;

            input.setAttribute(
                "aria-required",
                String(visible && required)
            );

            if (!visible) {
                input.classList.remove("is-invalid");
                input.setCustomValidity("");
            }
        }

        /* =====================================================
           4. KATEGORI PENGADUAN LAINNYA
           ===================================================== */

        function updateOtherCategory() {
            const selected = isOtherCategorySelected();

            toggleField(
                otherCategoryGroup,
                selected,
                otherCategoryInput,
                true
            );

            if (!selected && otherCategoryInput) {
                otherCategoryInput.value = "";
                otherCategoryInput.setCustomValidity("");
                otherCategoryInput.classList.remove("is-invalid");
            }

            categoryInputs.forEach(input => {
                input.setCustomValidity("");
                input.classList.remove("is-invalid");
            });
        }

        categoryInputs.forEach(input => {
            input.addEventListener("change", updateOtherCategory);
        });

        /* =====================================================
           5. DROPDOWN ASAL DAN PROGRAM STUDI
           ===================================================== */

        function setupDropdown(role) {
            const asal = document.getElementById(
                `fakultas_${role}`
            );

            const prodi = document.getElementById(
                `prodi_${role}`
            );

            const groupProdi = document.getElementById(
                role === "pelapor"
                    ? "prodiPelaporGroup"
                    : "prodiTerlaporGroup"
            );

            const groupLainnya = document.getElementById(
                role === "pelapor"
                    ? "asalPelaporLainnyaGroup"
                    : "asalTerlaporLainnyaGroup"
            );

            const inputLainnya = document.getElementById(
                `asal_${role}_lainnya`
            );

            if (!asal || !prodi) {
                return;
            }

            let previousProdi = prodi.dataset.old || "";

            function refreshDropdown(preserveSelection = true) {
                const selectedOrigin = asal.value;

                const availablePrograms = Array.isArray(
                    daftarProdi[selectedOrigin]
                )
                    ? daftarProdi[selectedOrigin]
                    : [];

                const currentValue = preserveSelection
                    ? prodi.value || previousProdi
                    : "";

                const isFaculty = availablePrograms.length > 0;

                prodi.replaceChildren();

                prodi.add(
                    new Option("Pilih program studi", "")
                );

                availablePrograms.forEach(program => {
                    prodi.add(new Option(program, program));
                });

                if (
                    preserveSelection &&
                    availablePrograms.includes(currentValue)
                ) {
                    prodi.value = currentValue;
                }

                previousProdi = "";

                toggleField(
                    groupProdi,
                    isFaculty,
                    prodi,
                    true
                );

                toggleField(
                    groupLainnya,
                    selectedOrigin === "lainnya",
                    inputLainnya,
                    true
                );

                asal.required = true;
                asal.setAttribute("aria-required", "true");
            }

            asal.addEventListener("change", () => {
                previousProdi = "";
                refreshDropdown(false);
            });

            refreshDropdown(true);
        }

        setupDropdown("pelapor");
        setupDropdown("terlapor");

        /* =====================================================
           6. FIELD RADIO LAINNYA
           ===================================================== */

        function setupOtherRadio(name, groupId, inputId) {
            const radios = Array.from(
                form.querySelectorAll(`input[name="${name}"]`)
            );

            const group = document.getElementById(groupId);
            const input = document.getElementById(inputId);

            if (!group || !input) {
                return;
            }

            function refreshOtherField() {
                const selected = form.querySelector(
                    `input[name="${name}"]:checked`
                );

                const visible = selected?.value === "lainnya";

                toggleField(
                    group,
                    visible,
                    input,
                    true
                );
            }

            radios.forEach(radio => {
                radio.addEventListener(
                    "change",
                    refreshOtherField
                );
            });

            refreshOtherField();
        }

        setupOtherRadio(
            "status_pelapor",
            "statusPelaporLainnyaGroup",
            "status_pelapor_lainnya"
        );

        setupOtherRadio(
            "status_terlapor",
            "statusTerlaporLainnyaGroup",
            "status_terlapor_lainnya"
        );

        setupOtherRadio(
            "hubungan_dengan_korban",
            "hubunganLainnyaGroup",
            "uraian_hubungan_lainnya"
        );

        /* =====================================================
           7. KEWAJIBAN IDENTITAS TERLAPOR
           ===================================================== */

        function updateTerlaporRequirement() {
            const panel = form.querySelector(
                '.form-panel[data-step="3"]'
            );

            if (!panel) {
                return;
            }

            const fields = Array.from(
                panel.querySelectorAll(
                    "input, select, textarea"
                )
            );

            fields.forEach(field => {
                if (
                    field.type === "hidden" ||
                    field.type === "button" ||
                    field.type === "submit"
                ) {
                    return;
                }

                const conditionalGroup = field.closest(
                    "#statusTerlaporLainnyaGroup, " +
                    "#asalTerlaporLainnyaGroup, " +
                    "#prodiTerlaporGroup"
                );

                const required = !(
                    field.disabled ||
                    (
                        conditionalGroup &&
                        conditionalGroup.hidden
                    )
                );

                field.required = required;

                field.setAttribute(
                    "aria-required",
                    String(required)
                );

                if (!required) {
                    field.classList.remove("is-invalid");
                    field.setCustomValidity("");
                }
            });

            terlaporRequiredMarks.forEach(mark => {
                mark.hidden = false;
            });
        }

        /* =====================================================
           8. MENAMPILKAN TAHAP FORMULIR
           ===================================================== */

        function showStep(step, scroll = true) {
            if (step < 1 || step > totalSteps) {
                return;
            }

            currentStep = step;

            panels.forEach((panel, index) => {
                const active = index + 1 === currentStep;

                panel.hidden = !active;
                panel.classList.toggle("active", active);
            });

            indicators.forEach((indicator, index) => {
                const number = index + 1;
                const active = number === currentStep;
                const completed = number < currentStep;

                indicator.classList.toggle("active", active);

                indicator.classList.toggle(
                    "completed",
                    completed
                );

                if (active) {
                    indicator.setAttribute(
                        "aria-current",
                        "step"
                    );
                } else {
                    indicator.removeAttribute("aria-current");
                }

                const circle = indicator.querySelector(
                    ".step-circle"
                );

                if (circle) {
                    circle.textContent = completed
                        ? "✓"
                        : String(number);
                }
            });

            const progress = Math.round(
                (currentStep / totalSteps) * 100
            );

            if (progressFill) {
                progressFill.style.width = `${progress}%`;
            }

            if (progressTrack) {
                progressTrack.setAttribute(
                    "aria-valuenow",
                    String(progress)
                );

                progressTrack.setAttribute(
                    "aria-valuetext",
                    `Langkah ${currentStep} dari ${totalSteps}`
                );
            }

            if (previousButton) {
                previousButton.disabled = currentStep === 1;
            }

            if (nextButton) {
                nextButton.hidden = currentStep === totalSteps;
            }

            if (submitButton) {
                submitButton.hidden = currentStep !== totalSteps;
            }

            if (stepCounter) {
                stepCounter.textContent =
                    `Langkah ${currentStep} dari ${totalSteps}`;
            }

            if (scroll && formCard) {
                const reducedMotion = window.matchMedia(
                    "(prefers-reduced-motion: reduce)"
                ).matches;

                formCard.scrollIntoView({
                    behavior: reducedMotion ? "auto" : "smooth",
                    block: "start"
                });
            }
        }

        /* =====================================================
           9. PESAN VALIDASI BAHASA INDONESIA
           ===================================================== */

        function getIndonesianValidationMessage(field) {
            const validity = field.validity;

            if (validity.valueMissing) {
                if (field === otherCategoryInput) {
                    return "Silakan jelaskan kategori pengaduan lainnya.";
                }

                if (field.type === "checkbox") {
                    return "Silakan centang persetujuan sebelum melanjutkan.";
                }

                if (field.type === "radio") {
                    return "Silakan pilih salah satu pilihan terlebih dahulu.";
                }

                return "Kolom ini wajib diisi. Silakan lengkapi terlebih dahulu.";
            }

            if (validity.typeMismatch) {
                if (field.type === "email") {
                    return "Format alamat email tidak valid. Periksa kembali email yang Anda masukkan.";
                }

                return "Format data yang dimasukkan tidak valid.";
            }

            if (validity.patternMismatch) {
                return "Format data tidak sesuai. Silakan periksa kembali isian Anda.";
            }

            if (validity.rangeOverflow) {
                return "Tanggal tidak boleh melebihi tanggal hari ini.";
            }

            if (validity.rangeUnderflow) {
                return "Tanggal yang dimasukkan tidak sesuai dengan batas minimum.";
            }

            if (validity.tooLong) {
                return "Isian melebihi batas maksimal karakter.";
            }

            if (validity.tooShort) {
                return "Isian belum memenuhi jumlah minimal karakter.";
            }

            if (validity.badInput) {
                return "Data yang dimasukkan tidak valid. Silakan periksa kembali.";
            }

            if (validity.stepMismatch) {
                return "Nilai yang dimasukkan tidak sesuai dengan ketentuan.";
            }

            if (!validity.valid) {
                return "Data belum valid. Silakan periksa kembali isian Anda.";
            }

            return "";
        }

        function setLocalizedValidationMessage(field) {
            if (!field || field.disabled) {
                return;
            }

            field.setCustomValidity("");

            if (
                categoryInputs.includes(field) &&
                getSelectedCategories().length === 0
            ) {
                field.setCustomValidity(
                    "Silakan pilih minimal satu kategori pengaduan."
                );

                return;
            }

            if (
                field === otherCategoryInput &&
                isOtherCategorySelected() &&
                !field.value.trim()
            ) {
                field.setCustomValidity(
                    "Silakan jelaskan kategori pengaduan lainnya."
                );

                return;
            }

            const message = getIndonesianValidationMessage(field);

            if (message) {
                field.setCustomValidity(message);
            }
        }

        function clearFieldValidation(field) {
            if (!field) {
                return;
            }

            if (categoryInputs.includes(field)) {
                categoryInputs.forEach(input => {
                    input.setCustomValidity("");
                    input.classList.remove("is-invalid");
                });

                return;
            }

            if (field.type === "radio" && field.name) {
                const radioGroup = form.querySelectorAll(
                    `input[type="radio"][name="${field.name}"]`
                );

                radioGroup.forEach(radio => {
                    radio.setCustomValidity("");
                    radio.classList.remove("is-invalid");
                });

                return;
            }

            field.setCustomValidity("");
            field.classList.remove("is-invalid");
        }

        form.querySelectorAll(
            "input, select, textarea"
        ).forEach(field => {
            field.addEventListener("input", () => {
                clearFieldValidation(field);
            });

            field.addEventListener("change", () => {
                clearFieldValidation(field);
            });
        });

        /* =====================================================
           10. VALIDASI INPUT FORMULIR
           ===================================================== */

        function isConditionalFieldHidden(field, panel) {
            if (field.disabled || field.type === "hidden") {
                return true;
            }

            const hiddenAncestor = field.closest("[hidden]");

            return Boolean(
                hiddenAncestor &&
                hiddenAncestor !== panel
            );
        }

        function getFirstInvalidField(panel) {
            if (!panel) {
                return null;
            }

            const controls = Array.from(
                panel.querySelectorAll(
                    "input, select, textarea"
                )
            );

            for (const field of controls) {
                if (isConditionalFieldHidden(field, panel)) {
                    continue;
                }

                setLocalizedValidationMessage(field);

                if (!field.checkValidity()) {
                    field.classList.add("is-invalid");
                    return field;
                }

                field.classList.remove("is-invalid");
            }

            return null;
        }

        function validateStep(step = currentStep) {
            const panel = panels[step - 1];

            if (!panel) {
                return {
                    valid: false,
                    field: null
                };
            }

            const invalidField = getFirstInvalidField(panel);

            if (invalidField) {
                return {
                    valid: false,
                    field: invalidField
                };
            }

            if (step === 1) {
                if (categoryInputs.length === 0) {
                    console.error(
                        "Input kategori pengaduan tidak ditemukan."
                    );

                    return {
                        valid: false,
                        field: null
                    };
                }

                if (getSelectedCategories().length === 0) {
                    categoryInputs[0].setCustomValidity(
                        "Silakan pilih minimal satu kategori pengaduan."
                    );

                    return {
                        valid: false,
                        field: categoryInputs[0]
                    };
                }

                if (
                    isOtherCategorySelected() &&
                    (
                        !otherCategoryInput ||
                        !otherCategoryGroup
                    )
                ) {
                    console.error(
                        "Field kategori Lainnya tidak ditemukan."
                    );

                    return {
                        valid: false,
                        field: null
                    };
                }
            }

            if (
                step === totalSteps &&
                !validateUploadedFile()
            ) {
                return {
                    valid: false,
                    field: fileInput
                };
            }

            return {
                valid: true,
                field: null
            };
        }

        /* =====================================================
           11. MENAMPILKAN ERROR VALIDASI
           ===================================================== */

        function focusInvalidField(field) {
            if (!field) {
                return;
            }

            if (field === fileInput) {
                if (
                    addEvidenceButton &&
                    !addEvidenceButton.hidden
                ) {
                    addEvidenceButton.focus();
                } else {
                    fileInput.focus();
                }

                return;
            }

            if (categoryInputs.includes(field)) {
                categoryInputs.forEach(input => {
                    input.classList.add("is-invalid");
                });

                setLocalizedValidationMessage(field);
                field.focus();
                field.reportValidity();

                return;
            }

            if (field.type === "radio") {
                const radioGroup = form.querySelectorAll(
                    `input[name="${field.name}"]`
                );

                radioGroup.forEach(radio => {
                    radio.classList.add("is-invalid");
                    setLocalizedValidationMessage(radio);
                });

                field.focus();

                if (
                    typeof field.reportValidity === "function"
                ) {
                    field.reportValidity();
                }

                return;
            }

            setLocalizedValidationMessage(field);
            field.focus();

            if (
                field.type !== "file" &&
                typeof field.reportValidity === "function"
            ) {
                field.reportValidity();
            }
        }

        /* =====================================================
           12. TOMBOL SELANJUTNYA
           ===================================================== */

        nextButton?.addEventListener("click", () => {
            updateOtherCategory();
            updateTerlaporRequirement();

            const result = validateStep(currentStep);

            if (!result.valid) {
                focusInvalidField(result.field);
                return;
            }

            if (currentStep < totalSteps) {
                showStep(currentStep + 1);
            }
        });

        /* =====================================================
           13. TOMBOL KEMBALI
           ===================================================== */

        previousButton?.addEventListener("click", () => {
            if (currentStep > 1) {
                showStep(currentStep - 1);
            }
        });

        /* =====================================================
           14. MANAJEMEN LAMPIRAN BUKTI
           INCREMENTAL MULTIPLE FILE UPLOAD
           ===================================================== */

        const addEvidenceButton = document.getElementById(
            "addEvidenceButton"
        );

        const evidenceSelection = document.getElementById(
            "evidenceSelection"
        );

        const evidenceFileList = document.getElementById(
            "evidenceFileList"
        );

        const evidenceFileCount = document.getElementById(
            "evidenceFileCount"
        );

        const evidenceTotalSize = document.getElementById(
            "evidenceTotalSize"
        );

        const maxFiles = 10;
        const maxSize = 50 * 1024 * 1024;
        const maxTotalSize = 200 * 1024 * 1024;

        let selectedEvidenceFiles = [];

        let incrementalUploadEnabled = false;
        let pendingFileError = "";

        /* =====================================================
           14.1 FORMAT FILE YANG DIPERBOLEHKAN
           ===================================================== */

        const allowedExtensions = [
            "jpg",
            "jpeg",
            "png",
            "pdf",
            "zip",
            "mp3",
            "wav",
            "m4a",
            "mp4",
            "mov",
            "webm"
        ];

        const allowedMimeTypes = {
            jpg: [
                "image/jpeg"
            ],

            jpeg: [
                "image/jpeg"
            ],

            png: [
                "image/png"
            ],

            pdf: [
                "application/pdf"
            ],

            zip: [
                "application/zip",
                "application/x-zip",
                "application/x-zip-compressed",
                "application/octet-stream"
            ],

            mp3: [
                "audio/mpeg",
                "audio/mp3",
                "audio/x-mp3"
            ],

            wav: [
                "audio/wav",
                "audio/wave",
                "audio/x-wav",
                "audio/vnd.wave"
            ],

            m4a: [
                "audio/mp4",
                "audio/m4a",
                "audio/x-m4a",
                "video/mp4"
            ],

            mp4: [
                "video/mp4"
            ],

            mov: [
                "video/quicktime",
                "video/mov",
                "video/x-quicktime"
            ],

            webm: [
                "video/webm",
                "audio/webm"
            ]
        };

        /* =====================================================
           14.2 MEMBACA EKSTENSI FILE
           ===================================================== */

        function getFileExtension(file) {
            if (!file || !file.name.includes(".")) {
                return "";
            }

            return file.name
                .split(".")
                .pop()
                .toLowerCase();
        }

        /* =====================================================
           14.3 FORMAT UKURAN FILE
           ===================================================== */

        function formatFileSize(bytes) {
            if (bytes === 0) {
                return "0 B";
            }

            if (bytes < 1024) {
                return `${bytes} B`;
            }

            if (bytes < 1024 * 1024) {
                const size = bytes / 1024;

                return `${size.toLocaleString("id-ID", {
                    maximumFractionDigits: 1
                })} KB`;
            }

            const size = bytes / (1024 * 1024);

            return `${size.toLocaleString("id-ID", {
                maximumFractionDigits: 2
            })} MB`;
        }

        function getTotalFileSize(files) {
            return files.reduce(
                (total, file) => total + file.size,
                0
            );
        }

        /* =====================================================
           14.4 IDENTIFIKASI FILE DUPLIKAT
           ===================================================== */

        function getFileIdentity(file) {
            return JSON.stringify([
                file.name,
                file.size,
                file.lastModified
            ]);
        }

        function isDuplicateFile(file, files) {
            const identity = getFileIdentity(file);

            return files.some(existingFile => {
                return (
                    getFileIdentity(existingFile) === identity
                );
            });
        }

        /* =====================================================
           14.5 PESAN VALIDASI LAMPIRAN
           ===================================================== */

        function clearFileError() {
            if (fileError) {
                fileError.hidden = true;
                fileError.textContent = "";
            }

            if (fileInput) {
                fileInput.classList.remove("is-invalid");

                fileInput.removeAttribute("aria-invalid");
            }

            if (addEvidenceButton) {
                addEvidenceButton.removeAttribute("aria-invalid");
            }
        }

        function showFileError(message) {
            if (fileInput) {
                fileInput.classList.add("is-invalid");

                fileInput.setAttribute(
                    "aria-invalid",
                    "true"
                );
            }

            if (addEvidenceButton) {
                addEvidenceButton.setAttribute(
                    "aria-invalid",
                    "true"
                );
            }

            if (fileError) {
                fileError.textContent = message;
                fileError.hidden = false;
            }

            return false;
        }

        function showFileNotice(message) {
            clearFileError();

            if (fileError) {
                fileError.textContent = message;
                fileError.hidden = false;
            }
        }

        /* =====================================================
           14.6 VALIDASI DAFTAR LAMPIRAN
           ===================================================== */

        function validateEvidenceFiles(files) {
            if (files.length > maxFiles) {
                return (
                    "Maksimal 10 file bukti pendukung " +
                    "dalam satu pengaduan."
                );
            }

            let totalSize = 0;

            for (const file of files) {
                const extension = getFileExtension(file);

                const mimeType = (
                    file.type || ""
                ).toLowerCase();

                /* VALIDASI FILE KOSONG */

                if (file.size === 0) {
                    return (
                        `File "${file.name}" kosong. ` +
                        "Silakan pilih file yang valid."
                    );
                }

                /* VALIDASI EKSTENSI FILE */

                if (!allowedExtensions.includes(extension)) {
                    return (
                        `Format file "${file.name}" tidak didukung. ` +
                        "Gunakan JPG, JPEG, PNG, PDF, ZIP, " +
                        "MP3, WAV, M4A, MP4, MOV, atau WEBM."
                    );
                }

                /* VALIDASI MIME TYPE */

                const acceptedMimeTypes =
                    allowedMimeTypes[extension] || [];

                if (
                    mimeType &&
                    mimeType !== "application/octet-stream" &&
                    !acceptedMimeTypes.includes(mimeType)
                ) {
                    return (
                        `Tipe file "${file.name}" tidak sesuai ` +
                        "dengan format yang diperbolehkan."
                    );
                }

                /* VALIDASI UKURAN PER FILE */

                if (file.size > maxSize) {
                    return (
                        `Ukuran file "${file.name}" melebihi ` +
                        "batas maksimal 50 MB per file."
                    );
                }

                totalSize += file.size;
            }

            /* VALIDASI TOTAL UKURAN */

            if (totalSize > maxTotalSize) {
                return (
                    "Total ukuran seluruh lampiran melebihi " +
                    "batas maksimal 200 MB."
                );
            }

            return "";
        }

        /* =====================================================
           14.7 SINKRONISASI FILE DENGAN INPUT ASLI
           ===================================================== */

        function synchronizeEvidenceFiles(
            files = selectedEvidenceFiles
        ) {
            if (!fileInput) {
                return false;
            }

            try {
                const dataTransfer = new DataTransfer();

                files.forEach(file => {
                    dataTransfer.items.add(file);
                });

                fileInput.files = dataTransfer.files;

                const actualFiles = Array.from(
                    fileInput.files || []
                );

                if (actualFiles.length !== files.length) {
                    return false;
                }

                return actualFiles.every((file, index) => {
                    return (
                        getFileIdentity(file) ===
                        getFileIdentity(files[index])
                    );
                });

            } catch (error) {
                console.error(
                    "Gagal menyinkronkan lampiran bukti:",
                    error
                );

                return false;
            }
        }

        /* =====================================================
           14.8 IKON BERDASARKAN JENIS FILE
           ===================================================== */

        function createEvidenceFileIcon(file) {
            const extension = getFileExtension(file);

            const icon = document.createElement("span");

            icon.className = "evidence-file-icon";

            icon.setAttribute("aria-hidden", "true");

            if (
                ["jpg", "jpeg", "png"].includes(extension)
            ) {
                icon.innerHTML = `
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <rect
                            x="3"
                            y="3"
                            width="18"
                            height="18"
                            rx="3"
                        />
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <path d="m21 15-5-5L5 21"/>
                    </svg>
                `;

            } else if (
                ["mp3", "wav", "m4a"].includes(extension)
            ) {
                icon.innerHTML = `
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M9 18V5l12-2v13"/>
                        <ellipse cx="6" cy="18" rx="3" ry="2"/>
                        <ellipse cx="18" cy="16" rx="3" ry="2"/>
                    </svg>
                `;

            } else if (
                ["mp4", "mov", "webm"].includes(extension)
            ) {
                icon.innerHTML = `
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <rect
                            x="3"
                            y="5"
                            width="18"
                            height="14"
                            rx="3"
                        />
                        <path d="m10 9 5 3-5 3z"/>
                    </svg>
                `;

            } else if (extension === "pdf") {
                icon.textContent = "PDF";

            } else if (extension === "zip") {
                icon.textContent = "ZIP";

            } else {
                icon.textContent = (
                    extension || "FILE"
                ).toUpperCase();
            }

            return icon;
        }

        /* =====================================================
           14.9 MEMBUAT TOMBOL HAPUS INDIVIDUAL
           ===================================================== */

        function createRemoveEvidenceButton(file, index) {
            const button = document.createElement("button");

            button.type = "button";

            button.className = "evidence-remove-button";

            button.title = `Hapus ${file.name}`;

            button.setAttribute(
                "aria-label",
                `Hapus lampiran ${file.name}`
            );

            button.setAttribute(
                "aria-haspopup",
                "dialog"
            );

            button.setAttribute(
                "aria-controls",
                "removeEvidenceDialog"
            );

            button.innerHTML = `
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M3 6h18"/>
                    <path d="M8 6V4h8v2"/>
                    <path d="m19 6-1 14H6L5 6"/>
                    <path d="M10 10v6"/>
                    <path d="M14 10v6"/>
                </svg>
            `;

            button.addEventListener("click", () => {
                openRemoveEvidenceDialog(file, button);
            });

            return button;
        }

        /* =====================================================
           14.9.1 ELEMEN MODAL KONFIRMASI PENGHAPUSAN
           ===================================================== */

        const removeEvidenceDialog = document.getElementById(
            "removeEvidenceDialog"
        );

        const removeEvidenceName = document.getElementById(
            "removeEvidenceName"
        );

        const removeEvidenceSize = document.getElementById(
            "removeEvidenceSize"
        );

        const cancelRemoveEvidence = document.getElementById(
            "cancelRemoveEvidence"
        );

        const confirmRemoveEvidence = document.getElementById(
            "confirmRemoveEvidence"
        );

        let pendingRemoveEvidenceFile = null;

        let removeEvidenceTrigger = null;

        let previousEvidenceOverflow = "";

        /* =====================================================
           14.9.2 MEMBUKA MODAL KONFIRMASI
           ===================================================== */

        function openRemoveEvidenceDialog(file, trigger) {
            if (isSubmitting || !file) {
                return;
            }

            if (!selectedEvidenceFiles.includes(file)) {
                return;
            }

            if (
                !removeEvidenceDialog ||
                !removeEvidenceName ||
                !removeEvidenceSize ||
                !cancelRemoveEvidence ||
                !confirmRemoveEvidence ||
                typeof removeEvidenceDialog.showModal !== "function"
            ) {
                showFileError(
                    "Konfirmasi penghapusan tidak tersedia. " +
                    "Lampiran tidak dihapus."
                );

                return;
            }

            if (removeEvidenceDialog.open) {
                return;
            }

            pendingRemoveEvidenceFile = file;

            removeEvidenceTrigger = trigger;

            removeEvidenceName.textContent = file.name;

            removeEvidenceName.title = file.name;

            removeEvidenceSize.textContent = formatFileSize(
                file.size
            );

            previousEvidenceOverflow =
                document.body.style.overflow;

            try {
                removeEvidenceDialog.showModal();

                document.body.style.overflow = "hidden";

                cancelRemoveEvidence.focus();

            } catch (error) {
                console.error(
                    "Gagal membuka konfirmasi penghapusan:",
                    error
                );

                pendingRemoveEvidenceFile = null;

                removeEvidenceTrigger = null;

                document.body.style.overflow =
                    previousEvidenceOverflow;

                showFileError(
                    "Konfirmasi penghapusan gagal ditampilkan. " +
                    "Lampiran tidak dihapus."
                );
            }
        }

        /* =====================================================
           14.9.3 MEMBATALKAN PENGHAPUSAN
           ===================================================== */

        function cancelEvidenceRemoval() {
            pendingRemoveEvidenceFile = null;

            if (removeEvidenceDialog?.open) {
                removeEvidenceDialog.close("cancel");
            }
        }

        cancelRemoveEvidence?.addEventListener(
            "click",
            event => {
                event.preventDefault();

                cancelEvidenceRemoval();
            }
        );

        /* =====================================================
           14.9.4 KONFIRMASI PENGHAPUSAN
           ===================================================== */

        confirmRemoveEvidence?.addEventListener(
            "click",
            event => {
                event.preventDefault();

                if (
                    isSubmitting ||
                    !removeEvidenceDialog?.open ||
                    !pendingRemoveEvidenceFile
                ) {
                    return;
                }

                const fileIndex =
                    selectedEvidenceFiles.indexOf(
                        pendingRemoveEvidenceFile
                    );

                pendingRemoveEvidenceFile = null;

                removeEvidenceDialog.close("confirm");

                if (fileIndex === -1) {
                    return;
                }

                removeEvidenceFile(fileIndex);
            }
        );

        /* =====================================================
           14.9.5 PEMBATALAN MELALUI TOMBOL ESCAPE
           ===================================================== */

        removeEvidenceDialog?.addEventListener(
            "cancel",
            event => {
                event.preventDefault();

                cancelEvidenceRemoval();
            }
        );

        /* =====================================================
           14.9.6 MEMBERSIHKAN STATE MODAL
           ===================================================== */

        removeEvidenceDialog?.addEventListener(
            "close",
            () => {
                pendingRemoveEvidenceFile = null;

                document.body.style.overflow =
                    previousEvidenceOverflow;

                if (
                    removeEvidenceTrigger &&
                    removeEvidenceTrigger.isConnected
                ) {
                    removeEvidenceTrigger.focus();
                }

                removeEvidenceTrigger = null;

                if (removeEvidenceName) {
                    removeEvidenceName.textContent = "";

                    removeEvidenceName.removeAttribute("title");
                }

                if (removeEvidenceSize) {
                    removeEvidenceSize.textContent = "";
                }
            }
        );

        /* =====================================================
           14.10 MENAMPILKAN DAFTAR LAMPIRAN
           ===================================================== */

        function renderEvidenceFiles() {
            if (!evidenceFileList || !evidenceSelection) {
                return;
            }

            evidenceFileList.replaceChildren();

            selectedEvidenceFiles.forEach((file, index) => {
                const item = document.createElement("li");

                item.className = "evidence-file-item";

                const icon = createEvidenceFileIcon(file);

                const info = document.createElement("div");

                info.className = "evidence-file-info";

                const fileName = document.createElement("span");

                fileName.className = "evidence-file-name";

                fileName.textContent = file.name;

                fileName.title = file.name;

                const fileSize = document.createElement("span");

                fileSize.className = "evidence-file-size";

                fileSize.textContent = formatFileSize(
                    file.size
                );

                info.appendChild(fileName);

                info.appendChild(fileSize);

                const removeButton =
                    createRemoveEvidenceButton(file, index);

                item.appendChild(icon);

                item.appendChild(info);

                item.appendChild(removeButton);

                evidenceFileList.appendChild(item);
            });

            const totalFiles = selectedEvidenceFiles.length;

            const totalBytes = getTotalFileSize(
                selectedEvidenceFiles
            );

            const totalMegabytes =
                totalBytes / (1024 * 1024);

            if (evidenceFileCount) {
                evidenceFileCount.textContent =
                    `${totalFiles} dari ${maxFiles} file`;
            }

            if (evidenceTotalSize) {
                evidenceTotalSize.textContent =
                    `${totalMegabytes.toLocaleString("id-ID", {
                        maximumFractionDigits: 2
                    })} MB / 200 MB`;
            }

            evidenceSelection.hidden = totalFiles === 0;

            if (addEvidenceButton) {
                addEvidenceButton.disabled = (
                    totalFiles >= maxFiles ||
                    totalBytes >= maxTotalSize
                );

                addEvidenceButton.title =
                    addEvidenceButton.disabled
                        ? "Batas maksimal lampiran telah tercapai."
                        : "Tambahkan lampiran bukti";
            }
        }

        /* =====================================================
           14.11 MEMULIHKAN DAFTAR FILE SEBELUMNYA
           ===================================================== */

        function restorePreviousEvidenceFiles() {
            const restored = synchronizeEvidenceFiles(
                selectedEvidenceFiles
            );

            if (!restored) {
                pendingFileError =
                    "Lampiran gagal disinkronkan. " +
                    "Silakan hapus atau pilih ulang lampiran.";

                showFileError(pendingFileError);

                return false;
            }

            return true;
        }

        /* =====================================================
           14.12 MENAMBAHKAN FILE SECARA BERTAHAP
           ===================================================== */

        function addEvidenceFiles(newFiles) {
            if (!newFiles.length) {
                return restorePreviousEvidenceFiles();
            }

            clearFileError();

            const candidateFiles = [
                ...selectedEvidenceFiles
            ];

            let duplicateCount = 0;
            let addedCount = 0;

            /* CEGAH FILE DUPLIKAT */

            for (const file of newFiles) {
                if (
                    isDuplicateFile(
                        file,
                        candidateFiles
                    )
                ) {
                    duplicateCount++;

                    continue;
                }

                candidateFiles.push(file);

                addedCount++;
            }

            /* VALIDASI SEBELUM MENAMBAHKAN FILE */

            const validationError = validateEvidenceFiles(
                candidateFiles
            );

            if (validationError) {
                if (!restorePreviousEvidenceFiles()) {
                    return false;
                }

                pendingFileError =
                    validationError +
                    " Lampiran sebelumnya tetap tersimpan. " +
                    "Silakan pilih ulang atau hapus lampiran.";

                renderEvidenceFiles();

                return showFileError(pendingFileError);
            }

            /* SINKRONISASI DENGAN INPUT BUKTI[] */

            if (!synchronizeEvidenceFiles(candidateFiles)) {
                if (!restorePreviousEvidenceFiles()) {
                    return false;
                }

                pendingFileError =
                    "File baru gagal ditambahkan. " +
                    "Lampiran sebelumnya tetap tersimpan.";

                return showFileError(pendingFileError);
            }

            selectedEvidenceFiles = candidateFiles;

            pendingFileError = "";

            renderEvidenceFiles();

            /* INFORMASI FILE DUPLIKAT */

            if (duplicateCount > 0) {
                if (addedCount === 0) {
                    showFileNotice(
                        "File yang dipilih sudah ada dalam " +
                        "daftar lampiran."
                    );

                } else {
                    showFileNotice(
                        `${addedCount} file berhasil ditambahkan. ` +
                        `${duplicateCount} file duplikat diabaikan.`
                    );
                }
            }

            return true;
        }

        /* =====================================================
           14.13 MENGHAPUS SATU FILE
           ===================================================== */

        function removeEvidenceFile(index) {
            if (
                isSubmitting ||
                !Number.isInteger(index) ||
                index < 0 ||
                index >= selectedEvidenceFiles.length
            ) {
                return;
            }

            const remainingFiles =
                selectedEvidenceFiles.filter(
                    (_, fileIndex) => fileIndex !== index
                );

            if (!synchronizeEvidenceFiles(remainingFiles)) {
                if (!restorePreviousEvidenceFiles()) {
                    return;
                }

                pendingFileError =
                    "Lampiran gagal dihapus. " +
                    "Silakan coba kembali.";

                showFileError(pendingFileError);

                return;
            }

            selectedEvidenceFiles = remainingFiles;

            pendingFileError = "";

            clearFileError();

            renderEvidenceFiles();

            /* PERTAHANKAN AKSES KEYBOARD */

            const removeButtons = evidenceFileList
                ?.querySelectorAll(
                    ".evidence-remove-button"
                );

            if (removeButtons?.length) {
                const nextIndex = Math.min(
                    index,
                    removeButtons.length - 1
                );

                removeButtons[nextIndex].focus();

            } else {
                addEvidenceButton?.focus();
            }
        }

        /* =====================================================
           14.14 VALIDASI LAMPIRAN SEBELUM PENGIRIMAN
           ===================================================== */

        function validateUploadedFile() {
            if (!fileInput) {
                return true;
            }

            if (
                incrementalUploadEnabled &&
                pendingFileError
            ) {
                return showFileError(pendingFileError);
            }

            clearFileError();

            const files = incrementalUploadEnabled
                ? selectedEvidenceFiles
                : Array.from(fileInput.files || []);

            const validationError = validateEvidenceFiles(
                files
            );

            if (validationError) {
                return showFileError(validationError);
            }

            if (incrementalUploadEnabled) {
                if (!synchronizeEvidenceFiles(files)) {
                    return showFileError(
                        "Lampiran belum siap dikirim. " +
                        "Silakan pilih ulang lampiran bukti."
                    );
                }
            }

            return true;
        }

        /* =====================================================
           14.15 TOMBOL TAMBAH FILE
           ===================================================== */

        addEvidenceButton?.addEventListener("click", () => {
            if (
                !fileInput ||
                !incrementalUploadEnabled ||
                isSubmitting ||
                removeEvidenceDialog?.open
            ) {
                return;
            }

            fileInput.click();
        });

        /* =====================================================
           14.16 EVENT PEMILIHAN FILE
           ===================================================== */

        fileInput?.addEventListener("change", () => {
            if (!incrementalUploadEnabled) {
                validateUploadedFile();

                return;
            }

            const newFiles = Array.from(
                fileInput.files || []
            );

            if (newFiles.length === 0) {
                restorePreviousEvidenceFiles();

                return;
            }

            addEvidenceFiles(newFiles);
        });

        /* =====================================================
           14.17 EVENT PEMBATALAN PEMILIHAN FILE
           ===================================================== */

        fileInput?.addEventListener("cancel", () => {
            if (!incrementalUploadEnabled) {
                return;
            }

            restorePreviousEvidenceFiles();
        });

        /* =====================================================
           14.18 INISIALISASI SISTEM LAMPIRAN
           ===================================================== */

        function initializeEvidenceUpload() {
            if (
                !fileInput ||
                !addEvidenceButton ||
                !evidenceSelection ||
                !evidenceFileList ||
                !evidenceFileCount ||
                !evidenceTotalSize
            ) {
                return;
            }

            selectedEvidenceFiles = Array.from(
                fileInput.files || []
            );

            /* PERIKSA DUKUNGAN BROWSER */

            if (typeof DataTransfer !== "function") {
                console.warn(
                    "Browser tidak mendukung incremental upload. " +
                    "Input multiple file standar tetap digunakan."
                );

                return;
            }

            if (
                !synchronizeEvidenceFiles(
                    selectedEvidenceFiles
                )
            ) {
                console.warn(
                    "Sinkronisasi FileList tidak didukung. " +
                    "Input multiple file standar tetap digunakan."
                );

                return;
            }

            incrementalUploadEnabled = true;

            /* INPUT ASLI TETAP DIKIRIM KE CONTROLLER */

            fileInput.hidden = true;

            addEvidenceButton.hidden = false;

            addEvidenceButton.setAttribute(
                "aria-describedby",
                "buktiUploadHint fileError"
            );

            const evidenceLabel = form.querySelector(
                'label[for="bukti"]'
            );

            if (evidenceLabel) {
                evidenceLabel.setAttribute(
                    "for",
                    "addEvidenceButton"
                );
            }

            renderEvidenceFiles();

            const initialError = validateEvidenceFiles(
                selectedEvidenceFiles
            );

            if (initialError) {
                pendingFileError = initialError;

                showFileError(initialError);
            }
        }

        /* =====================================================
           14.19 RESET DAFTAR LAMPIRAN
           ===================================================== */

        form.addEventListener("reset", event => {
            queueMicrotask(() => {
                if (
                    event.defaultPrevented ||
                    !incrementalUploadEnabled
                ) {
                    return;
                }

                if (removeEvidenceDialog?.open) {
                    cancelEvidenceRemoval();
                }

                if (!synchronizeEvidenceFiles([])) {
                    pendingFileError =
                        "Daftar lampiran gagal direset. " +
                        "Silakan pilih ulang lampiran.";

                    showFileError(pendingFileError);

                    return;
                }

                selectedEvidenceFiles = [];

                pendingFileError = "";

                clearFileError();

                renderEvidenceFiles();
            });
        });

        /* =====================================================
           15. VALIDASI SEBELUM PENGIRIMAN
           ===================================================== */

        form.addEventListener("submit", event => {
            if (
                isSubmitting ||
                removeEvidenceDialog?.open
            ) {
                event.preventDefault();
                return;
            }

            updateOtherCategory();
            updateTerlaporRequirement();

            for (
                let step = 1;
                step <= totalSteps;
                step++
            ) {
                const result = validateStep(step);

                if (!result.valid) {
                    event.preventDefault();

                    showStep(step);
                    focusInvalidField(result.field);

                    return;
                }
            }

            if (!submitButton || submitButton.disabled) {
                event.preventDefault();
                return;
            }

            isSubmitting = true;
            submitButton.disabled = true;

            submitButton.textContent = "Mengirim Laporan...";
        });

        /* =====================================================
           16. INISIALISASI TAMPILAN
           ===================================================== */

        updateOtherCategory();
        updateTerlaporRequirement();

        initializeEvidenceUpload();

        showStep(1, false);
    }

    /* =========================================================
       17. POPUP LAPORAN BERHASIL
       ========================================================= */

    const modal = document.getElementById("successModal");

    if (modal) {
        const closeButton = document.getElementById(
            "closeSuccessModal"
        );

        const dismissButton = document.getElementById(
            "dismissSuccessModal"
        );

        const copyButton = document.getElementById(
            "copyTrackingNumber"
        );

        const trackingNumber = document.getElementById(
            "successTrackingNumber"
        );

        const dialog = modal.querySelector('[role="dialog"]');

        const requiresAssessment =
            modal.dataset.requiresAssessment === "true";

        const previousFocus = document.activeElement;

        const previousOverflow = document.body.style.overflow;

        /* =====================================================
           18. KUNCI SCROLL SAAT POPUP DITAMPILKAN
           ===================================================== */

        document.body.style.overflow = "hidden";

        dialog?.focus();

        /* =====================================================
           19. FUNGSI MENUTUP POPUP
           ===================================================== */

        function closeModal() {
            if (
                requiresAssessment ||
                !modal.isConnected
            ) {
                return;
            }

            modal.remove();

            document.body.style.overflow = previousOverflow;

            if (previousFocus instanceof HTMLElement) {
                previousFocus.focus();
            }
        }

        closeButton?.addEventListener("click", closeModal);

        dismissButton?.addEventListener("click", closeModal);

        modal.addEventListener("click", event => {
            if (
                event.target === modal &&
                !requiresAssessment
            ) {
                closeModal();
            }
        });

        /* =====================================================
           20. AKSES KEYBOARD POPUP
           ===================================================== */

        document.addEventListener("keydown", event => {
            if (!modal.isConnected) {
                return;
            }

            if (event.key === "Escape") {
                if (requiresAssessment) {
                    event.preventDefault();
                } else {
                    closeModal();
                }

                return;
            }

            if (event.key !== "Tab") {
                return;
            }

            const focusable = Array.from(
                modal.querySelectorAll(
                    'button:not([disabled]):not([hidden]), ' +
                    'a[href]:not([hidden])'
                )
            ).filter(element => {
                return element.getClientRects().length > 0;
            });

            if (focusable.length === 0) {
                event.preventDefault();
                dialog?.focus();
                return;
            }

            const first = focusable[0];

            const last = focusable[focusable.length - 1];

            if (
                event.shiftKey &&
                (
                    document.activeElement === first ||
                    document.activeElement === dialog
                )
            ) {
                event.preventDefault();
                last.focus();

            } else if (
                !event.shiftKey &&
                (
                    document.activeElement === last ||
                    document.activeElement === dialog
                )
            ) {
                event.preventDefault();
                first.focus();
            }
        });

        /* =====================================================
           21. SALIN NOMOR TRACKING
           ===================================================== */

        copyButton?.addEventListener("click", async () => {
            const number = trackingNumber
                ?.textContent
                ?.trim();

            if (!number) {
                return;
            }

            try {
                await navigator.clipboard.writeText(number);

                copyButton.textContent = "✓ Tersalin";

            } catch (error) {
                console.error(
                    "Gagal menyalin nomor tracking:",
                    error
                );

                copyButton.textContent = "Gagal menyalin";
            }
        });
    }
});
