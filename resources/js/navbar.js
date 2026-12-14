
document.addEventListener("DOMContentLoaded", () => {
    "use strict";

    /* ========================================================
       1. NAVBAR RESPONSIVE
       ======================================================== */

    const menuToggle = document.getElementById("ccNavbarToggle");
    const navbarMenu = document.getElementById("ccNavbarMenu");

    function closeMobileMenu() {
        if (!menuToggle || !navbarMenu) return;

        navbarMenu.classList.remove("is-open");
        menuToggle.classList.remove("is-active");

        menuToggle.setAttribute("aria-expanded", "false");
        menuToggle.setAttribute(
            "aria-label",
            "Buka menu navigasi"
        );
    }

    if (menuToggle && navbarMenu) {
        menuToggle.addEventListener("click", (event) => {
            event.stopPropagation();

            const isOpen = navbarMenu.classList.toggle("is-open");

            menuToggle.classList.toggle("is-active", isOpen);

            menuToggle.setAttribute(
                "aria-expanded",
                String(isOpen)
            );

            menuToggle.setAttribute(
                "aria-label",
                isOpen
                    ? "Tutup menu navigasi"
                    : "Buka menu navigasi"
            );
        });

        navbarMenu.querySelectorAll("a").forEach((link) => {
            link.addEventListener("click", closeMobileMenu);
        });

        document.addEventListener("click", (event) => {
            if (
                navbarMenu.classList.contains("is-open") &&
                !navbarMenu.contains(event.target) &&
                !menuToggle.contains(event.target)
            ) {
                closeMobileMenu();
            }
        });

        window.addEventListener("resize", () => {
            if (window.innerWidth > 900) {
                closeMobileMenu();
            }
        });
    }

    /* ========================================================
       2. ELEMEN NOTIFIKASI
       ======================================================== */

    const notificationWrapper = document.getElementById(
        "notificationWrapper"
    );

    const notificationBell = document.getElementById(
        "notificationBell"
    );

    const notificationDropdown = document.getElementById(
        "notificationDropdown"
    );

    const notificationCount = document.getElementById(
        "notificationCount"
    );

    const notificationUnreadLabel = document.getElementById(
        "notificationUnreadLabel"
    );

    const notificationList = document.getElementById(
        "notificationList"
    );

    const toastContainer = document.getElementById(
        "notificationToastContainer"
    );

    // URL polling diberikan melalui atribut data-poll-url
    // pada notificationWrapper di navbar.blade.php.

    const pollingUrl = notificationWrapper?.dataset.pollUrl || "";

    // Interval pemeriksaan notifikasi: 10 detik.

    const POLLING_INTERVAL = 10000;

    // Menyimpan ID notifikasi yang sudah diketahui.

    const knownNotificationIds = new Set();

    // Mencegah permintaan polling berjalan bersamaan.

    let pollingInProgress = false;

    /* ========================================================
       3. DROPDOWN NOTIFIKASI
       ======================================================== */

    function closeNotificationDropdown() {
        if (!notificationBell || !notificationDropdown) {
            return;
        }

        notificationDropdown.hidden = true;

        notificationBell.setAttribute(
            "aria-expanded",
            "false"
        );
    }

    if (
        notificationWrapper &&
        notificationBell &&
        notificationDropdown
    ) {
        notificationBell.addEventListener("click", (event) => {
            event.stopPropagation();

            const isOpening = notificationDropdown.hidden;

            notificationDropdown.hidden = !isOpening;

            notificationBell.setAttribute(
                "aria-expanded",
                String(isOpening)
            );

            if (isOpening) {
                closeMobileMenu();
            }
        });

        document.addEventListener("click", (event) => {
            if (
                !notificationDropdown.hidden &&
                !notificationWrapper.contains(event.target)
            ) {
                closeNotificationDropdown();
            }
        });
    }

    /* ========================================================
       4. TOMBOL ESCAPE
       ======================================================== */

    document.addEventListener("keydown", (event) => {
        if (event.key !== "Escape") return;

        if (
            notificationDropdown &&
            !notificationDropdown.hidden
        ) {
            closeNotificationDropdown();
            notificationBell?.focus();
        }

        if (
            navbarMenu &&
            navbarMenu.classList.contains("is-open")
        ) {
            closeMobileMenu();
            menuToggle?.focus();
        }
    });

    /* ========================================================
       5. HELPER DATA NOTIFIKASI
       ======================================================== */

    function getNotificationItems() {
        if (!notificationList) return [];

        return Array.from(
            notificationList.querySelectorAll(
                ".cc-notification-item"
            )
        );
    }

    function getNotificationData(item) {
        if (!item) return null;

        const notificationForm = item.closest(
            ".cc-notification-item-form"
        );

        return {
            id: item.dataset.notificationId || "",

            title:
                item.querySelector(
                    ".cc-notification-item-content h4"
                )?.textContent.trim() || "",

            message:
                item.querySelector(
                    ".cc-notification-item-content p"
                )?.textContent.trim() || "",

            time:
                item.querySelector(
                    ".cc-notification-item-content time"
                )?.textContent.trim() || "",

            read:
                item.dataset.notificationRead === "true",

            // REVISI:
            // Simpan URL tujuan agar popup tetap dapat
            // membuka notifikasi setelah polling mengganti
            // elemen form pada dropdown.

            open_url: notificationForm?.action || "",

            form: notificationForm
        };
    }

    /* ========================================================
       6. SESSION STORAGE TOAST
       ======================================================== */

    function hasToastBeenShown(notificationId) {
        if (!notificationId) return false;

        try {
            return sessionStorage.getItem(
                "campuscare_toast_" + notificationId
            ) === "shown";
        } catch {
            return false;
        }
    }

    function rememberShownToast(notificationId) {
        if (!notificationId) return;

        try {
            sessionStorage.setItem(
                "campuscare_toast_" + notificationId,
                "shown"
            );
        } catch {
            // Toast tetap dapat berjalan tanpa sessionStorage.
        }
    }

    /* ========================================================
       7. HELPER FORM POST NOTIFIKASI
       ======================================================== */

    function getCsrfToken() {
        // REVISI:
        // Prioritaskan CSRF token yang disediakan langsung
        // oleh navbar.blade.php melalui notificationWrapper.
        //
        // Meta tag dan token dari form tetap digunakan
        // sebagai fallback agar kompatibilitas terjaga.

        return notificationWrapper?.dataset.csrfToken

            || document.querySelector(
                'meta[name="csrf-token"]'
            )?.getAttribute("content")

            || notificationList?.querySelector(
                'input[name="_token"]'
            )?.value

            || "";
    }

    function createNotificationForm(notification) {
        if (!notification?.open_url) return null;

        const csrfToken = getCsrfToken();

        if (!csrfToken) return null;

        const form = document.createElement("form");

        form.method = "POST";

        form.action = notification.open_url;

        form.className = "cc-notification-item-form";

        const token = document.createElement("input");

        token.type = "hidden";

        token.name = "_token";

        token.value = csrfToken;

        form.appendChild(token);

        return form;
    }

    /* ========================================================
       8. MEMBUAT ITEM NOTIFIKASI
       ======================================================== */

    function createNotificationItem(notification) {
        const form = createNotificationForm(notification);

        if (!form) return null;

        const isUnread = !notification.sudah_dibaca;

        const button = document.createElement("button");

        button.type = "submit";

        button.className =
            "cc-notification-item " +
            (isUnread ? "unread" : "read");

        button.dataset.notificationId = notification.id;

        button.dataset.notificationRead = String(!isUnread);

        button.setAttribute(
            "aria-label",
            "Buka notifikasi: " + notification.judul
        );

        // Ikon notifikasi.

        const icon = document.createElement("div");

        icon.className = "cc-notification-item-icon";

        icon.setAttribute("aria-hidden", "true");

        icon.innerHTML = `
            <svg
                width="19"
                height="19"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                <path d="M10 21h4"/>
            </svg>
        `;

        // Konten notifikasi.

        const content = document.createElement("div");

        content.className = "cc-notification-item-content";

        const title = document.createElement("h4");

        title.textContent =
            notification.judul || "Pembaruan Pengaduan";

        const message = document.createElement("p");

        message.textContent =
            notification.pesan || "Terdapat informasi terbaru.";

        const time = document.createElement("time");

        time.textContent = notification.waktu_tampil || "-";

        if (notification.created_at) {
            time.dateTime = notification.created_at;
        }

        content.appendChild(title);
        content.appendChild(message);
        content.appendChild(time);

        button.appendChild(icon);
        button.appendChild(content);

        // Titik penanda notifikasi belum dibaca.

        if (isUnread) {
            const unreadDot = document.createElement("span");

            unreadDot.className =
                "cc-notification-unread-dot";

            unreadDot.setAttribute(
                "aria-label",
                "Belum dibaca"
            );

            button.appendChild(unreadDot);
        }

        form.appendChild(button);

        return form;
    }

    /* ========================================================
       9. RENDER ULANG DAFTAR NOTIFIKASI
       ======================================================== */

    function renderNotificationList(notifications) {
        if (!notificationList) return;

        const fragment = document.createDocumentFragment();

        let berhasilDirender = 0;

        notifications.forEach((notification) => {
            const form = createNotificationItem(notification);

            if (!form) return;

            fragment.appendChild(form);

            berhasilDirender++;
        });

        if (berhasilDirender === 0) {
            const empty = document.createElement("div");

            empty.className = "cc-notification-empty";

            empty.id = "notificationEmpty";

            const icon = document.createElement("div");

            icon.className = "cc-notification-empty-icon";

            icon.setAttribute("aria-hidden", "true");

            icon.innerHTML = `
                <svg
                    width="23"
                    height="23"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                    <path d="M10 21h4"/>
                </svg>
            `;

            const title = document.createElement("strong");

            title.textContent = "Belum Ada Notifikasi";

            const message = document.createElement("p");

            message.textContent =
                "Pembaruan status pengaduan akan ditampilkan di sini.";

            empty.appendChild(icon);
            empty.appendChild(title);
            empty.appendChild(message);

            fragment.appendChild(empty);
        }

        notificationList.replaceChildren(fragment);
    }

    /* ========================================================
       10. UPDATE BADGE LONCENG
       ======================================================== */

    function updateUnreadCount(count) {
        if (!notificationCount) return;

        const jumlah = Math.max(
            0,
            Number(count) || 0
        );

        notificationCount.textContent =
            jumlah > 99 ? "99+" : String(jumlah);

        notificationCount.hidden = jumlah === 0;

        if (notificationUnreadLabel) {
            notificationUnreadLabel.textContent =
                jumlah + " belum dibaca";
        }

        notificationBell?.setAttribute(
            "aria-label",
            jumlah > 0
                ? "Buka notifikasi, " + jumlah + " belum dibaca"
                : "Buka notifikasi"
        );
    }

    /* ========================================================
       11. TUTUP TOAST
       ======================================================== */

    function closeToast(toast) {
        if (
            !toast ||
            toast.classList.contains("is-closing")
        ) {
            return;
        }

        toast.classList.add("is-closing");

        const reducedMotion = window.matchMedia(
            "(prefers-reduced-motion: reduce)"
        ).matches;

        window.setTimeout(() => {
            toast.remove();
        }, reducedMotion ? 0 : 200);
    }

    /* ========================================================
       12. TAMPILKAN TOAST NOTIFIKASI
       ======================================================== */

    function showNotificationToast(notification) {
        if (!toastContainer || !notification) return;

        const duration = Number(
            toastContainer.dataset.toastDuration
        );

        const toastDuration =
            Number.isFinite(duration) && duration > 0
                ? duration
                : 5000;

        const toast = document.createElement("div");

        toast.className = "cc-toast";

        toast.setAttribute("role", "status");

        // Ikon.

        const icon = document.createElement("div");

        icon.className = "cc-toast-icon";

        icon.setAttribute("aria-hidden", "true");

        icon.innerHTML = `
            <svg
                width="21"
                height="21"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                <path d="M10 21h4"/>
            </svg>
        `;

        // Konten.

        const content = document.createElement("div");

        content.className = "cc-toast-content";

        const title = document.createElement("h3");

        title.className = "cc-toast-title";

        title.textContent =
            notification.title ||
            "Pembaruan Status Pengaduan";

        const message = document.createElement("p");

        message.className = "cc-toast-message";

        message.textContent =
            notification.message ||
            "Terdapat pembaruan pada laporan Anda.";

        const time = document.createElement("span");

        time.className = "cc-toast-time";

        time.textContent = notification.time || "";

        // Tombol Lihat Detail.

        const action = document.createElement("button");

        action.type = "button";

        action.className = "cc-toast-action";

        action.textContent = "Lihat Detail";

        action.addEventListener("click", () => {
            // Gunakan form asli selama masih terhubung
            // dengan halaman dan dapat dikirim.

            if (
                notification.form &&
                notification.form.isConnected
            ) {
                notification.form.requestSubmit();

                return;
            }

            // Jika form sudah diganti oleh polling,
            // buat form POST baru menggunakan open_url
            // yang tersimpan pada data popup.

            const form = createNotificationForm({
                open_url: notification.open_url
            });

            if (form) {
                document.body.appendChild(form);

                form.requestSubmit();
            }
        });

        // Tombol tutup.

        const closeButton = document.createElement("button");

        closeButton.type = "button";

        closeButton.className = "cc-toast-close";

        closeButton.textContent = "×";

        closeButton.setAttribute(
            "aria-label",
            "Tutup notifikasi"
        );

        closeButton.addEventListener("click", () => {
            closeToast(toast);
        });

        // Gabungkan elemen.

        content.appendChild(title);
        content.appendChild(message);

        if (notification.time) {
            content.appendChild(time);
        }

        content.appendChild(action);

        toast.appendChild(icon);
        toast.appendChild(content);
        toast.appendChild(closeButton);

        // Tampilkan toast.

        toastContainer.appendChild(toast);

        // Hilang otomatis.

        window.setTimeout(() => {
            closeToast(toast);
        }, toastDuration);
    }

    /* ========================================================
       13. TOAST NOTIFIKASI AWAL
       ======================================================== */

    function initializeNotificationToast() {
        if (!toastContainer || !notificationDropdown) {
            return;
        }

        const latestUnread = getNotificationItems().find(
            (item) => {
                return (
                    item.dataset.notificationRead === "false" &&
                    !hasToastBeenShown(
                        item.dataset.notificationId
                    )
                );
            }
        );

        if (!latestUnread) return;

        const notification = getNotificationData(latestUnread);

        if (!notification) return;

        rememberShownToast(notification.id);

        showNotificationToast({
            id: notification.id,

            title: notification.title,

            message: notification.message,

            time: notification.time,

            // REVISI:
            // URL pembuka notifikasi wajib disertakan
            // agar tombol Lihat Detail tetap bekerja
            // ketika form asli diganti oleh polling.

            open_url: notification.open_url,

            form: notification.form
        });
    }

    /* ========================================================
       14. CATAT NOTIFIKASI YANG SUDAH ADA
       ======================================================== */

    function registerInitialNotifications() {
        getNotificationItems().forEach((item) => {
            const id = item.dataset.notificationId;

            if (id) {
                knownNotificationIds.add(id);
            }
        });
    }

    /* ========================================================
       15. PROSES NOTIFIKASI BARU
       ======================================================== */

    function processNewNotifications(notifications) {
        const newUnreadNotifications = [];

        notifications.forEach((notification) => {
            const id = String(notification.id || "");

            if (!id) return;

            // Notifikasi baru yang belum pernah
            // ditemukan pada halaman ini.

            if (!knownNotificationIds.has(id)) {
                if (!notification.sudah_dibaca) {
                    newUnreadNotifications.push(notification);
                }

                knownNotificationIds.add(id);
            }
        });

        // Jika beberapa notifikasi masuk dalam
        // satu interval, tampilkan yang terbaru saja.

        if (newUnreadNotifications.length > 0) {
            const latest = newUnreadNotifications[0];

            if (!hasToastBeenShown(latest.id)) {
                rememberShownToast(latest.id);

                const item = getNotificationItems().find(
                    (element) =>
                        element.dataset.notificationId ===
                        String(latest.id)
                );

                const notificationData = item
                    ? getNotificationData(item)
                    : null;

                showNotificationToast({
                    id: latest.id,

                    title: latest.judul,

                    message: latest.pesan,

                    time: latest.waktu_tampil,

                    open_url: latest.open_url,

                    form: notificationData?.form || null
                });
            }
        }
    }

    /* ========================================================
       16. POLLING NOTIFIKASI DARI DATABASE
       ======================================================== */

    async function pollNotifications() {
        if (
            !pollingUrl ||
            !notificationWrapper ||
            !notificationList ||
            pollingInProgress ||
            document.hidden
        ) {
            return;
        }

        pollingInProgress = true;

        try {
            const response = await fetch(pollingUrl, {
                method: "GET",

                headers: {
                    "Accept": "application/json",

                    "X-Requested-With": "XMLHttpRequest"
                },

                credentials: "same-origin",

                cache: "no-store"
            });

            if (!response.ok) {
                if (
                    response.status === 401 ||
                    response.status === 403
                ) {
                    return;
                }

                throw new Error(
                    "Gagal mengambil notifikasi. HTTP " +
                    response.status
                );
            }

            const result = await response.json();

            if (
                !result.success ||
                !Array.isArray(result.notifications)
            ) {
                return;
            }

            // Identifikasi notifikasi baru
            // sebelum daftar dirender ulang.

            const notifications = result.notifications;

            // Render dropdown terbaru.

            renderNotificationList(notifications);

            // Perbarui badge lonceng.

            updateUnreadCount(result.unread_count);

            // Tampilkan popup jika ada notifikasi baru.

            processNewNotifications(notifications);
        } catch (error) {
            console.error(
                "CampusCare notification polling:",
                error
            );
        } finally {
            pollingInProgress = false;
        }
    }

    /* ========================================================
       17. INISIALISASI NOTIFIKASI
       ======================================================== */

    if (
        notificationWrapper &&
        notificationList &&
        notificationBell &&
        notificationCount
    ) {
        // Catat notifikasi yang sudah ada dari Blade.

        registerInitialNotifications();

        // Pertahankan toast awal.

        initializeNotificationToast();

        // Pemeriksaan pertama setelah halaman siap.

        pollNotifications();

        // Periksa ulang setiap 10 detik.

        if (pollingUrl) {
            window.setInterval(
                pollNotifications,
                POLLING_INTERVAL
            );
        } else {
            console.warn(
                "CampusCare: URL polling belum tersedia. " +
                "Tambahkan data-poll-url pada notificationWrapper."
            );
        }
    }
});
