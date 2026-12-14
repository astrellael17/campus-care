/* ============================================================
   CAMPUSCARE - CAROUSEL DAN ANIMASI BERANDA
   ============================================================ */

const AUTOPLAY_MS = 5000;
const FADE_MS = 800;

const reducedMotion = window.matchMedia(
    '(prefers-reduced-motion: reduce)'
);

const seen = new WeakSet();

let disposePage = null;


// ============================================================
// 1. HERO IMAGE CAROUSEL
// ============================================================

function initCarousel(root, signal) {

    const slides = [
        ...root.querySelectorAll('[data-hero-slide]')
    ];

    const dots = [
        ...root.querySelectorAll('[data-hero-dot]')
    ];

    const controls = root.querySelector(
        '[data-hero-controls]'
    );

    const fallback = root.querySelector(
        '[data-hero-fallback]'
    );

    if (!slides.length) {
        return () => {};
    }

    let active = Math.max(
        0,
        slides.findIndex(slide =>
            slide.classList.contains('is-active')
        )
    );

    let autoplay = null;
    let fadeTimer = null;
    let queued = null;

    let transitioning = false;
    let hovered = false;

    let focused = root.contains(
        document.activeElement
    );

    const states = slides.map(() => 'loading');


    // ========================================================
    // 1.1 STATUS KETERSEDIAAN GAMBAR
    // ========================================================

    const ready = () => states

        .map((state, i) =>
            state === 'ready' ? i : -1
        )

        .filter(i => i >= 0);


    // ========================================================
    // 1.2 HENTIKAN AUTOPLAY
    // ========================================================

    const stop = () => {

        window.clearTimeout(autoplay);

        autoplay = null;

    };


    // ========================================================
    // 1.3 VALIDASI AUTOPLAY
    // ========================================================

    function canPlay() {

        return (
            !signal.aborted &&
            !document.hidden &&
            !hovered &&
            !focused &&
            !reducedMotion.matches &&
            ready().length > 1
        );

    }


    // ========================================================
    // 1.4 JADWAL AUTOPLAY 5 DETIK
    // ========================================================

    function schedule() {

        stop();

        if (!canPlay()) {
            return;
        }

        autoplay = window.setTimeout(() => {

            const available = ready();

            const next = available[
                (available.indexOf(active) + 1)
                % available.length
            ];

            show(next);

        }, AUTOPLAY_MS);

    }


    // ========================================================
    // 1.5 PERBARUI INDIKATOR
    // ========================================================

    function updateControls() {

        const available = ready();

        if (controls) {

            controls.hidden =
                available.length < 2;

        }

        dots.forEach((dot, i) => {

            dot.disabled =
                states[i] !== 'ready';

            dot.hidden =
                states[i] === 'error';

            dot.setAttribute(
                'aria-current',
                String(i === active)
            );

        });

    }


    // ========================================================
    // 1.6 SELESAIKAN TRANSISI
    // ========================================================

    function finishFade() {

        window.clearTimeout(fadeTimer);

        fadeTimer = null;

        transitioning = false;

        const next = queued;

        queued = null;

        if (
            next !== null &&
            next !== active
        ) {

            show(next);

        }

    }


    // ========================================================
    // 1.7 TAMPILKAN GAMBAR
    // ========================================================

    function show(index) {

        if (
            signal.aborted ||
            states[index] !== 'ready'
        ) {

            return;

        }

        // Hindari transisi bertumpuk saat indikator
        // diklik secara cepat dan berulang.

        if (
            transitioning &&
            !reducedMotion.matches
        ) {

            queued = index;

            return;

        }

        if (index === active) {

            schedule();

            return;

        }

        active = index;

        slides.forEach((slide, i) => {

            slide.classList.toggle(
                'is-active',
                i === active
            );

            slide.setAttribute(
                'aria-hidden',
                String(i !== active)
            );

        });

        if (fallback) {

            fallback.hidden = true;

        }

        updateControls();

        if (!reducedMotion.matches) {

            transitioning = true;

            fadeTimer = window.setTimeout(
                finishFade,
                FADE_MS + 30
            );

        }

        schedule();

    }


    // ========================================================
    // 1.8 VALIDASI GAMBAR BERHASIL DIMUAT
    // ========================================================

    function imageSettled(index, success) {

        if (
            signal.aborted ||
            states[index] !== 'loading'
        ) {

            return;

        }

        states[index] =
            success ? 'ready' : 'error';

        // Jika gambar aktif gagal dimuat,
        // gunakan gambar berikutnya yang tersedia.

        if (states[active] === 'error') {

            const next = ready()[0];

            if (next !== undefined) {

                show(next);

            }

        }

        if (fallback) {

            fallback.hidden = !states.every(
                state => state === 'error'
            );

        }

        updateControls();

        schedule();

    }


    // ========================================================
    // 1.9 PEMERIKSAAN SELURUH GAMBAR
    // ========================================================

    slides.forEach((slide, i) => {

        const img = slide.querySelector('img');

        if (!img) {

            return imageSettled(i, false);

        }

        if (img.complete) {

            imageSettled(
                i,
                img.naturalWidth > 0
            );

        } else {

            img.addEventListener(
                'load',

                () => imageSettled(i, true),

                {
                    once: true,
                    signal
                }
            );

            img.addEventListener(
                'error',

                () => imageSettled(i, false),

                {
                    once: true,
                    signal
                }
            );

        }

    });


    // ========================================================
    // 1.10 NAVIGASI INDIKATOR
    // ========================================================

    dots.forEach((dot, i) => {

        dot.addEventListener(
            'click',

            () => show(i),

            { signal }
        );

    });


    // ========================================================
    // 1.12 JEDA SAAT HOVER
    // ========================================================

    root.addEventListener(
        'pointerenter',

        event => {

            if (
                event.pointerType === 'touch'
            ) {

                return;

            }

            hovered = true;

            stop();

        },

        { signal }
    );

    root.addEventListener(
        'pointerleave',

        () => {

            hovered = false;

            schedule();

        },

        { signal }
    );


    // ========================================================
    // 1.13 JEDA SAAT FOKUS KEYBOARD
    // ========================================================

    root.addEventListener(
        'focusin',

        () => {

            focused = true;

            stop();

        },

        { signal }
    );

    root.addEventListener(
        'focusout',

        event => {

            focused = root.contains(
                event.relatedTarget
            );

            schedule();

        },

        { signal }
    );


    // ========================================================
    // 1.14 NAVIGASI KEYBOARD
    // ========================================================

    root.addEventListener(
        'keydown',

        event => {

            if (
                !event.target.closest(
                    '[data-hero-dot]'
                )
            ) {

                return;

            }

            if (
                ![
                    'ArrowLeft',
                    'ArrowRight',
                    'Home',
                    'End'
                ].includes(event.key)
            ) {

                return;

            }

            const available = ready();

            if (!available.length) {

                return;

            }

            event.preventDefault();

            const position =
                available.indexOf(
                    dots.indexOf(event.target)
                );

            const index =
                event.key === 'Home'

                    ? available[0]

                    : event.key === 'End'

                        ? available[
                            available.length - 1
                        ]

                        : available[
                            (
                                position +
                                (
                                    event.key === 'ArrowRight'
                                        ? 1
                                        : -1
                                ) +
                                available.length
                            ) % available.length
                        ];

            dots[index]?.focus();

            show(index);

        },

        { signal }
    );


    // ========================================================
    // 1.15 JEDA SAAT TAB TIDAK AKTIF
    // ========================================================

    document.addEventListener(
        'visibilitychange',
        schedule,
        { signal }
    );


    // ========================================================
    // 1.16 PREFERENSI REDUCED MOTION
    // ========================================================

    reducedMotion.addEventListener(
        'change',

        () => {

            if (reducedMotion.matches) {

                finishFade();

            }

            updateControls();

            schedule();

        },

        { signal }
    );


    // ========================================================
    // 1.17 INISIALISASI CAROUSEL
    // ========================================================

    updateControls();

    schedule();


    // ========================================================
    // 1.18 CLEANUP CAROUSEL
    // ========================================================

    return () => {

        stop();

        window.clearTimeout(fadeTimer);

        queued = null;

        if (controls) {

            controls.hidden = true;

        }

    };

}


// ============================================================
// 2. MEMBAGI JUDUL MENJADI KATA
// ============================================================

function splitWords(heading) {

    const original = [
        ...heading.childNodes
    ];

    const text = heading.textContent

        .trim()

        .replace(/\s+/g, ' ');

    const fragment =
        document.createDocumentFragment();

    const words = text.split(' ').map(
        (word, i) => {

            if (i) {

                fragment.append(
                    document.createTextNode(' ')
                );

            }

            const span =
                document.createElement('span');

            span.className =
                'beranda-animation-word';

            span.textContent = word;

            fragment.append(span);

            return span;

        }
    );

    heading.replaceChildren(fragment);

    return {

        words,

        restore: () => {

            heading.replaceChildren(
                ...original
            );

        }

    };

}


// ============================================================
// 3. GSAP, SCROLLTRIGGER, MOTION DAN LENIS
// ============================================================

async function initAnimations(main, signal) {

    if (reducedMotion.matches) {

        return () => {};

    }


    // ========================================================
    // 3.1 LOAD LIBRARY MELALUI VITE
    // ========================================================

    const [
        gsapModule,
        triggerModule,
        motionModule,
        lenisModule
    ] = await Promise.all([

        import('gsap'),

        import('gsap/ScrollTrigger'),

        import('motion'),

        import('lenis')

    ]);

    if (
        signal.aborted ||
        reducedMotion.matches
    ) {

        return () => {};

    }

    const { gsap } = gsapModule;

    const {
        ScrollTrigger
    } = triggerModule;

    const { animate } = motionModule;

    const Lenis = lenisModule.default;

    gsap.registerPlugin(
        ScrollTrigger
    );


    // ========================================================
    // 3.2 KONFIGURASI ANIMASI
    // ========================================================

    const listeners =
        new AbortController();

    const options = {
        signal: listeners.signal
    };

    const restores = [];

    const triggers = [];

    const tweens = new Set();

    const motionControls =
        new Map();

    const motionElements =
        new Set();

    let lenis = null;

    let ticker = null;

    let context = null;

    let disposed = false;


    // ========================================================
    // 3.3 CLEANUP ANIMASI
    // ========================================================

    function cleanup() {

        if (disposed) {

            return;

        }

        disposed = true;

        listeners.abort();

        triggers.forEach(
            trigger => trigger.kill()
        );

        tweens.forEach(
            tween => tween.kill()
        );

        context?.revert();

        motionControls.forEach(
            control => control.stop()
        );

        motionElements.forEach(
            element => {

                element.style.removeProperty(
                    'transform'
                );

                element.style.removeProperty(
                    'opacity'
                );

                element.style.removeProperty(
                    'box-shadow'
                );

            }
        );

        restores.forEach(
            restore => restore()
        );

        if (ticker) {

            gsap.ticker.remove(ticker);

            gsap.ticker.lagSmoothing(
                500,
                33
            );

        }

        lenis?.destroy();

        delete main.dataset.motionReady;

    }

    signal.addEventListener(
        'abort',
        cleanup,
        { once: true }
    );


    // ========================================================
    // 3.4 HELPER GSAP REVEAL
    // ========================================================

    function revealGSAP(
        elements,
        trigger,
        stagger = 0.08,
        distance = 18
    ) {

        if (
            !elements.length ||
            !trigger
        ) {

            return;

        }

        const run = () => {

            if (
                disposed ||
                seen.has(trigger)
            ) {

                return;

            }

            seen.add(trigger);

            context.add(() => {

                const tween = gsap.fromTo(

                    elements,

                    {
                        opacity: 0,
                        y: distance
                    },

                    {
                        opacity: 1,
                        y: 0,

                        duration: 0.7,

                        ease: 'power2.out',

                        stagger,

                        clearProps:
                            'opacity,transform',

                        immediateRender: true
                    }

                );

                tweens.add(tween);

            });

        };

        triggers.push(

            ScrollTrigger.create({

                trigger,

                start: 'top 92%',

                once: true,

                onEnter: run

            })

        );

    }


    // ========================================================
    // 3.5 HELPER MOTION
    // ========================================================

    function runMotion(
        element,
        keyframes,
        settings
    ) {

        motionControls.get(
            element
        )?.stop();

        motionElements.add(element);

        const control = animate(

            element,

            keyframes,

            settings

        );

        motionControls.set(
            element,
            control
        );

        return control;

    }


    try {

        context = gsap.context(
            () => {},
            main
        );

        main.dataset.motionReady = 'true';


        // ====================================================
        // 4. ANIMASI JUDUL PER KATA
        // ====================================================
        //
        // Judul utama CampusCare tetap terlihat sejak awal.
        // Animasi per kata hanya diterapkan pada:
        //
        // - Keunggulan CampusCare
        // - Alur Layanan CampusCare
        //
        // ====================================================

        [
            '#beranda-benefits-title',
            '#beranda-flow-title'
        ].forEach(selector => {

            const heading =
                main.querySelector(selector);

            if (
                !heading ||
                seen.has(heading)
            ) {

                return;

            }

            const {
                words,
                restore
            } = splitWords(heading);

            restores.push(restore);

            revealGSAP(
                words,
                heading,
                0.08,
                15
            );

        });


        // ====================================================
        // 5. REVEAL KEUNGGULAN DAN ALUR LAYANAN
        // ====================================================

        [
            '.beranda-benefit-item',
            '.beranda-flow-item'
        ].forEach(selector => {

            const items = [

                ...main.querySelectorAll(
                    selector
                )

            ].filter(
                item => !seen.has(item)
            );

            if (!items.length) {

                return;

            }

            triggers.push(

                ...ScrollTrigger.batch(

                    items,

                    {
                        start: 'top 92%',

                        once: true,

                        interval: 0.08,

                        onEnter: batch => {

                            if (disposed) {

                                return;

                            }

                            const targets =
                                batch.filter(
                                    item => !seen.has(item)
                                );

                            if (!targets.length) {

                                return;

                            }

                            targets.forEach(
                                item => seen.add(item)
                            );

                            context.add(() => {

                                const tween =
                                    gsap.fromTo(

                                        targets,

                                        {
                                            opacity: 0,
                                            y: 18
                                        },

                                        {
                                            opacity: 1,

                                            y: 0,

                                            duration: 0.65,

                                            stagger: 0.10,

                                            ease: 'power2.out',

                                            clearProps:
                                                'opacity,transform'
                                        }

                                    );

                                tweens.add(tween);

                            });

                        }

                    }

                )

            );

        });


        // ====================================================
        // 6. MOTION - ANIMASI CARD LAYANAN
        // ====================================================

        const cards = [

            ...main.querySelectorAll(
                '.beranda-service-card'
            )

        ];

        const cardStates = new Map();

        const shadowNormal =
            '0 7px 17px rgba(12, 47, 89, 0.10)';

        const shadowHover =
            '0 11px 24px rgba(12, 47, 89, 0.13)';


        // ====================================================
        // 6.1 ANIMASI HOVER CARD
        // ====================================================

        function updateCard(card) {

            const state =
                cardStates.get(card);

            if (
                disposed ||
                !state.entered ||
                state.revealing
            ) {

                return;

            }

            const raised =
                state.hovered ||
                state.focused;

            runMotion(

                card,

                {

                    transform:
                        raised
                            ? 'translateY(-4px)'
                            : 'translateY(0px)',

                    boxShadow:
                        raised
                            ? shadowHover
                            : shadowNormal

                },

                {
                    duration: 0.25,

                    ease: 'easeOut'
                }

            );

        }


        // ====================================================
        // 6.2 EVENT HOVER DAN KEYBOARD
        // ====================================================

        cards.forEach(card => {

            cardStates.set(

                card,

                {

                    entered:
                        seen.has(card),

                    revealing: false,

                    hovered: false,

                    focused:
                        card.contains(
                            document.activeElement
                        )

                }

            );

            const state =
                cardStates.get(card);


            card.addEventListener(

                'pointerenter',

                event => {

                    if (
                        event.pointerType === 'touch'
                    ) {

                        return;

                    }

                    state.hovered = true;

                    updateCard(card);

                },

                options

            );


            card.addEventListener(

                'pointerleave',

                () => {

                    state.hovered = false;

                    updateCard(card);

                },

                options

            );


            card.addEventListener(

                'focusin',

                () => {

                    state.focused = true;

                    updateCard(card);

                },

                options

            );


            card.addEventListener(

                'focusout',

                event => {

                    state.focused =
                        card.contains(
                            event.relatedTarget
                        );

                    updateCard(card);

                },

                options

            );

        });


        // ====================================================
        // 6.3 REVEAL CARD MENGGUNAKAN MOTION
        // ====================================================
        //
        // ScrollTrigger hanya mendeteksi viewport.
        // Motion mengendalikan opacity dan transform.
        //
        // ====================================================

        const newCards = cards.filter(
            card => !seen.has(card)
        );

        if (newCards.length) {

            triggers.push(

                ...ScrollTrigger.batch(

                    newCards,

                    {

                        start: 'top 92%',

                        once: true,

                        interval: 0.08,

                        onEnter: batch => {

                            if (disposed) {

                                return;

                            }

                            batch.forEach(
                                (card, i) => {

                                    if (
                                        seen.has(card)
                                    ) {

                                        return;

                                    }

                                    seen.add(card);

                                    const state =
                                        cardStates.get(
                                            card
                                        );

                                    state.entered = true;

                                    state.revealing = true;

                                    const animation =
                                        runMotion(

                                            card,

                                            {

                                                opacity: [
                                                    0,
                                                    1
                                                ],

                                                transform: [
                                                    'translateY(20px)',
                                                    'translateY(0px)'
                                                ]

                                            },

                                            {

                                                duration: 0.65,

                                                delay:
                                                    i * 0.12,

                                                ease: 'easeOut'

                                            }

                                        );


                                    Promise.resolve(
                                        animation
                                    )

                                        .then(() => {

                                            if (disposed) {

                                                return;

                                            }

                                            card.style.removeProperty(
                                                'opacity'
                                            );

                                            state.revealing =
                                                false;

                                            updateCard(card);

                                        })

                                        .catch(() => {

                                            if (disposed) {

                                                return;

                                            }

                                            card.style.removeProperty(
                                                'opacity'
                                            );

                                            card.style.removeProperty(
                                                'transform'
                                            );

                                            state.revealing =
                                                false;

                                        });

                                }
                            );

                        }

                    }

                )

            );

        }


        // ====================================================
        // 7. MOTION - MICRO INTERACTION TOMBOL
        // ====================================================

        main.querySelectorAll(

            '.beranda-primary-button, ' +

            '.beranda-service-button, ' +

            '.beranda-account-login, ' +

            '.beranda-account-register'

        ).forEach(button => {

            let hovered = false;

            let focused = false;

            let pressed = false;


            const update = () => {

                runMotion(

                    button,

                    {

                        transform:
                            pressed

                                ? 'translateY(1px)'

                                : hovered || focused

                                    ? 'translateY(-1px)'

                                    : 'translateY(0px)'

                    },

                    {

                        duration: 0.2,

                        ease: 'easeOut'

                    }

                );

            };


            // Hover masuk.

            button.addEventListener(

                'pointerenter',

                event => {

                    if (
                        event.pointerType !== 'touch'
                    ) {

                        hovered = true;

                        update();

                    }

                },

                options

            );


            // Hover keluar.

            button.addEventListener(

                'pointerleave',

                () => {

                    hovered = false;

                    pressed = false;

                    update();

                },

                options

            );


            // Fokus keyboard.

            button.addEventListener(

                'focus',

                () => {

                    focused = true;

                    update();

                },

                options

            );


            // Fokus berakhir.

            button.addEventListener(

                'blur',

                () => {

                    focused = false;

                    pressed = false;

                    update();

                },

                options

            );


            // Tombol ditekan.

            button.addEventListener(

                'pointerdown',

                () => {

                    pressed = true;

                    update();

                },

                options

            );


            // Tombol dilepas.

            button.addEventListener(

                'pointerup',

                () => {

                    pressed = false;

                    update();

                },

                options

            );


            // Interaksi dibatalkan.

            button.addEventListener(

                'pointercancel',

                () => {

                    pressed = false;

                    update();

                },

                options

            );

        });


        // ====================================================
        // 8. LENIS SMOOTH SCROLL
        // ====================================================
        //
        // Desktop menggunakan smooth scroll.
        // Perangkat sentuh menggunakan native scroll.
        //
        // ====================================================

        if (

            window.matchMedia(
                '(hover: hover) and (pointer: fine)'
            ).matches

        ) {

            lenis = new Lenis({

                autoRaf: false,

                smoothWheel: true,

                syncTouch: false,

                lerp: 0.12,

                anchors: true,

                allowNestedScroll: true,

                prevent: node =>

                    node instanceof Element &&

                    Boolean(

                        node.closest(

                            '.cc-notification-dropdown, ' +

                            '.cc-toast-container, ' +

                            'dialog, ' +

                            '[role="dialog"], ' +

                            '[popover], ' +

                            'textarea, ' +

                            'select, ' +

                            'input, ' +

                            '[contenteditable]'

                        )

                    )

            });


            // Sinkronisasi scroll dengan ScrollTrigger.

            lenis.on(
                'scroll',
                ScrollTrigger.update
            );


            // Gunakan GSAP ticker sebagai pengendali
            // utama Lenis, tanpa RAF loop tambahan.

            ticker = time => {

                lenis.raf(
                    time * 1000
                );

            };

            gsap.ticker.add(ticker);

            gsap.ticker.lagSmoothing(0);

        }


        // ====================================================
        // 9. REFRESH SCROLLTRIGGER
        // ====================================================

        ScrollTrigger.refresh();

        document.fonts?.ready.then(() => {

            if (!disposed) {

                ScrollTrigger.refresh();

            }

        });


    } catch (error) {

        cleanup();

        throw error;

    }

    return cleanup;

}


// ============================================================
// 10. INISIALISASI HALAMAN BERANDA
// ============================================================

function initPage() {

    if (

        disposePage ||

        !document.body.classList.contains(
            'campuscare-beranda'
        )

    ) {

        return;

    }

    const main = document.querySelector(
        '.beranda-main'
    );

    if (!main) {

        return;

    }

    const lifetime =
        new AbortController();

    const carousel = main.querySelector(
        '[data-beranda-carousel]'
    );

    const disposeCarousel = carousel

        ? initCarousel(
            carousel,
            lifetime.signal
        )

        : () => {};

    let animationLifetime = null;


    // ========================================================
    // 10.1 INISIALISASI DAN REDUCED MOTION
    // ========================================================

    function refreshAnimations() {

        animationLifetime?.abort();

        animationLifetime = null;

        if (

            lifetime.signal.aborted ||

            reducedMotion.matches

        ) {

            return;

        }

        animationLifetime =
            new AbortController();

        initAnimations(

            main,

            animationLifetime.signal

        ).catch(error => {

            // Jika library animasi gagal,
            // halaman tetap dapat digunakan.

            console.warn(

                'CampusCare: animasi tambahan tidak tersedia.',

                error

            );

        });

    }


    reducedMotion.addEventListener(

        'change',

        refreshAnimations,

        {
            signal: lifetime.signal
        }

    );


    // ========================================================
    // 10.2 CLEANUP HALAMAN
    // ========================================================

    disposePage = () => {

        lifetime.abort();

        animationLifetime?.abort();

        disposeCarousel();

        disposePage = null;

    };

    refreshAnimations();

}


// ============================================================
// 11. LIFECYCLE DAN VITE HOT MODULE REPLACEMENT
// ============================================================

const lifecycle =
    new AbortController();

const lifecycleOptions = {

    signal: lifecycle.signal

};


if (
    document.readyState === 'loading'
) {

    document.addEventListener(

        'DOMContentLoaded',

        initPage,

        {

            once: true,

            ...lifecycleOptions

        }

    );

} else {

    initPage();

}


// Bersihkan instance saat meninggalkan halaman.

window.addEventListener(

    'pagehide',

    () => disposePage?.(),

    lifecycleOptions

);


// Inisialisasi kembali jika halaman dipulihkan
// melalui tombol Back / Forward browser.

window.addEventListener(

    'pageshow',

    initPage,

    lifecycleOptions

);


// Cegah listener dan instance ganda saat
// Vite melakukan hot module replacement.

if (import.meta.hot) {

    import.meta.hot.dispose(() => {

        lifecycle.abort();

        disposePage?.();

    });

}
