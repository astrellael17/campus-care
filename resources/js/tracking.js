document.addEventListener("DOMContentLoaded", function () {

    "use strict";

    // ========================================================
    // 1. AMBIL ELEMEN NOTIFIKASI
    // ========================================================

    const notificationWrapper = document.getElementById(
        "notificationWrapper"
    );

    const notificationBell = document.getElementById(
        "notificationBell"
    );

    const notificationDropdown = document.getElementById(
        "notificationDropdown"
    );

    const toastContainer = document.getElementById(
        "notificationToastContainer"
    );

    if (
        !notificationWrapper ||
        !notificationBell ||
        !notificationDropdown
    ) {
        return;
    }

    // ========================================================
    // 2. KONFIGURASI
    // ========================================================

    const DEFAULT_TOAST_DURATION = 5000;

    const configuredDuration = Number(
        toastContainer?.dataset.toastDuration
    );

    const toastDuration =
        Number.isFinite(configuredDuration) &&
        configuredDuration > 0
            ? configuredDuration
            : DEFAULT_TOAST_DURATION;

    const notificationItems = () => {
        return Array.from(
            document.querySelectorAll(
                ".cc-notification-item"
            )
        );
    };

    // ========================================================
    // 3. BUKA DROPDOWN NOTIFIKASI
    // ========================================================

    function openNotificationDropdown() {

        notificationDropdown.hidden = false;

        notificationBell.setAttribute(
            "aria-expanded",
            "true"
        );

    }

    // ========================================================
    // 4. TUTUP DROPDOWN NOTIFIKASI
    // ========================================================

    function closeNotificationDropdown() {

        notificationDropdown.hidden = true;

        notificationBell.setAttribute(
            "aria-expanded",
            "false"
        );

    }

    // ========================================================
    // 5. KLIK IKON LONCENG
    // ========================================================

    notificationBell.addEventListener(
        "click",
        function (event) {

            event.stopPropagation();

            if (notificationDropdown.hidden) {

                openNotificationDropdown();

            } else {

                closeNotificationDropdown();

            }

        }
    );

    // ========================================================
    // 6. TUTUP KETIKA KLIK DI LUAR DROPDOWN
    // ========================================================

    document.addEventListener(
        "click",
        function (event) {

            if (
                !notificationDropdown.hidden &&
                !notificationWrapper.contains(event.target)
            ) {

                closeNotificationDropdown();

            }

        }
    );

    // ========================================================
    // 7. TUTUP DENGAN TOMBOL ESCAPE
    // ========================================================

    document.addEventListener(
        "keydown",
        function (event) {

            if (
                event.key === "Escape" &&
                !notificationDropdown.hidden
            ) {

                closeNotificationDropdown();

                notificationBell.focus();

            }

        }
    );

    // ========================================================
    // 8. FUNGSI MEMBUAT IKON TOAST
    // ========================================================

    function createToastIcon() {

        const iconWrapper = document.createElement("div");

        iconWrapper.className = "cc-toast-icon";

        iconWrapper.setAttribute(
            "aria-hidden",
            "true"
        );

        iconWrapper.innerHTML = `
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
                <path
                    d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"
                ></path>
                <path d="M10 21h4"></path>
            </svg>
        `;

        return iconWrapper;

    }

    // ========================================================
    // 9. FUNGSI MENUTUP TOAST
    // ========================================================

    function closeToast(toast) {

        if (!toast || toast.classList.contains("is-closing")) {
            return;
        }

        toast.classList.add("is-closing");

        window.setTimeout(function () {

            toast.remove();

        }, 200);

    }

    // ========================================================
    // 10. FUNGSI MEMBUAT TOAST NOTIFIKASI
    // ========================================================

    function showNotificationToast(notification) {

        if (!toastContainer || !notification) {
            return;
        }

        const toast = document.createElement("div");

        toast.className = "cc-toast";

        toast.setAttribute("role", "status");

        // ----------------------------------------------------
        // IKON
        // ----------------------------------------------------

        const icon = createToastIcon();

        // ----------------------------------------------------
        // KONTEN
        // ----------------------------------------------------

        const content = document.createElement("div");

        content.className = "cc-toast-content";

        // Judul

        const title = document.createElement("h3");

        title.className = "cc-toast-title";

        title.textContent =
            notification.title ||
            "Status Pengaduan Diperbarui";

        // Pesan

        const message = document.createElement("p");

        message.className = "cc-toast-message";

        message.textContent =
            notification.message ||
            "Terdapat pembaruan pada laporan Anda.";

        // Waktu

        const time = document.createElement("span");

        time.className = "cc-toast-time";

        time.textContent = notification.time || "";

        // ----------------------------------------------------
        // TOMBOL LIHAT DETAIL
        // ----------------------------------------------------

        const action = document.createElement("a");

        action.className = "cc-toast-action";

        action.textContent = "Lihat Detail";

        action.href =
            notification.url ||
            window.location.pathname;

        // ----------------------------------------------------
        // TOMBOL TUTUP
        // ----------------------------------------------------

        const closeButton = document.createElement("button");

        closeButton.type = "button";

        closeButton.className = "cc-toast-close";

        closeButton.textContent = "×";

        closeButton.setAttribute(
            "aria-label",
            "Tutup notifikasi"
        );

        closeButton.addEventListener(
            "click",
            function () {

                closeToast(toast);

            }
        );

        // ----------------------------------------------------
        // SUSUN TOAST
        // ----------------------------------------------------

        content.appendChild(title);

        content.appendChild(message);

        if (notification.time) {
            content.appendChild(time);
        }

        content.appendChild(action);

        toast.appendChild(icon);

        toast.appendChild(content);

        toast.appendChild(closeButton);

        toastContainer.appendChild(toast);

        // ----------------------------------------------------
        // HILANG OTOMATIS SETELAH 5 DETIK
        // ----------------------------------------------------

        window.setTimeout(function () {

            closeToast(toast);

        }, toastDuration);

    }

    // ========================================================
    // 11. AMBIL DATA DARI DAFTAR NOTIFIKASI BLADE
    // ========================================================

    function getNotificationData(item) {

        const titleElement = item.querySelector(
            ".cc-notification-item-content h4"
        );

        const messageElement = item.querySelector(
            ".cc-notification-item-content p"
        );

        const timeElement = item.querySelector(
            ".cc-notification-item-content time"
        );

        return {

            id: item.dataset.notificationId,

            title:
                titleElement?.textContent.trim() || "",

            message:
                messageElement?.textContent.trim() || "",

            time:
                timeElement?.textContent.trim() || "",

            url: item.getAttribute("href") || "",

        };

    }

    // ========================================================
    // 12. CEGAH TOAST YANG SAMA BERULANG DALAM SATU SESI
    // ========================================================

    function hasToastBeenShown(notificationId) {

        if (!notificationId) {
            return false;
        }

        try {

            return sessionStorage.getItem(
                "campuscare_toast_" + notificationId
            ) === "shown";

        } catch (error) {

            return false;

        }

    }

    function rememberShownToast(notificationId) {

        if (!notificationId) {
            return;
        }

        try {

            sessionStorage.setItem(
                "campuscare_toast_" + notificationId,
                "shown"
            );

        } catch (error) {

            // Halaman tetap berfungsi jika sessionStorage
            // tidak tersedia pada browser pengguna.

        }

    }

    // ========================================================
    // 13. TAMPILKAN PEMBARUAN YANG BELUM DIBACA
    // ========================================================

    function showLatestUnreadNotification() {

        const unreadItems = notificationItems().filter(
            function (item) {

                return (
                    item.dataset.notificationRead === "false"
                );

            }
        );

        if (unreadItems.length === 0) {
            return;
        }

        /*
         * Daftar berasal dari Laravel dengan urutan
         * terbaru terlebih dahulu.
         *
         * Hanya tampilkan satu toast agar pengguna
         * tidak dibanjiri banyak pemberitahuan.
         */

        const latestUnread = unreadItems.find(
            function (item) {

                const id = item.dataset.notificationId;

                return !hasToastBeenShown(id);

            }
        );

        if (!latestUnread) {
            return;
        }

        const notification = getNotificationData(
            latestUnread
        );

        /*
         * Menandai toast sudah ditampilkan di browser,
         * bukan menandai notifikasi sudah dibaca
         * pada database.
         */

        rememberShownToast(notification.id);

        showNotificationToast(notification);

    }

    // ========================================================
    // 14. JALANKAN NOTIFIKASI SAAT HALAMAN DIBUKA
    // ========================================================

    showLatestUnreadNotification();

});
