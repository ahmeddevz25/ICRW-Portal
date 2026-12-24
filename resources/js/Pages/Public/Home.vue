<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useFormat } from '@/composables/useFormat';
import { useToast } from '@/composables/useToast';
import { useAuth } from '@/composables/useAuth';

const props = defineProps({
    sections: { type: Object, default: () => ({}) },
    heroFaculty: { type: Object, default: () => ({}) },
    facultyMembers: { type: Array, default: () => [] },
    curriculumTopics: { type: Array, default: () => [] },
    spotlightByStream: { type: Object, default: () => ({}) },
});

const page = usePage();
const { appLink, assetUrl } = useFormat();
const toast = useToast();
const { isAuthenticated, isAdmin } = useAuth();

const nav = computed(() => page.props.nav || {});

// Sections shortcuts
const heroSec = computed(() => props.sections?.hero_banner || null);
const streamsSec = computed(() => props.sections?.academic_streams || null);
const aboutSec = computed(() => props.sections?.about_institute || null);
const workshopSec = computed(() => props.sections?.workshop_spotlight || null);
const facultySec = computed(() => props.sections?.faculty_leadership || null);
const certSec = computed(() => props.sections?.certification || null);
const portalSec = computed(() => props.sections?.portal_simulator || null);
const disclaimerSec = computed(() => props.sections?.disclaimer_banner || null);

const coreKeys = [
    'hero_banner',
    'academic_streams',
    'about_institute',
    'workshop_spotlight',
    'faculty_leadership',
    'certification',
    'portal_simulator',
    'disclaimer_banner',
];
const extraSections = computed(() =>
    Object.values(props.sections || {}).filter((s) => !coreKeys.includes(s.section_key))
);

// =========================================================================
// 1. EXACT ORIGINAL CHARACTER-BY-CHARACTER HERO TYPEWRITER (WHITE + GOLD)
// =========================================================================
const heroTitleText = computed(
    () => heroSec.value?.title || 'Master the Art of Writing Through Live Interactive Workshops & Masterclasses'
);
const heroHighlight = computed(() => heroSec.value?.data?.highlight_phrase || 'Live Interactive Workshops');

const typewriterHtml = ref('');
const heroBannerRef = ref(null);
const heroFrameRef = ref(null);

let typewriterTimer = null;
let loopTimer = null;
let currentCharIdx = 0;
let typewriterStarted = false;
let heroObserver = null;
let scrollObserver = null;

function buildCharList() {
    const title = heroTitleText.value;
    const hl = heroHighlight.value;
    const words = [];

    if (hl && title.includes(hl)) {
        const idx = title.indexOf(hl);
        const beforeWords = title.slice(0, idx).trim().split(/\s+/).filter(Boolean);
        const hlWords = hl.trim().split(/\s+/).filter(Boolean);
        const afterWords = title.slice(idx + hl.length).trim().split(/\s+/).filter(Boolean);

        beforeWords.forEach((w, i) => words.push({ text: w, isHighlight: false, isEndPhrase: i === beforeWords.length - 1 }));
        hlWords.forEach((w, i) => words.push({ text: w, isHighlight: true, isEndPhrase: i === hlWords.length - 1 }));
        afterWords.forEach((w) => words.push({ text: w, isHighlight: false, isEndPhrase: false }));
    } else {
        title.trim().split(/\s+/).filter(Boolean).forEach((w) => words.push({ text: w, isHighlight: false, isEndPhrase: false }));
    }

    const chars = [];
    words.forEach((w, wIdx) => {
        for (let c = 0; c < w.text.length; c++) {
            chars.push({ char: w.text[c], isHighlight: w.isHighlight });
        }
        if (wIdx < words.length - 1) {
            const spaceHighlight = w.isEndPhrase && w.isHighlight ? false : w.isHighlight;
            chars.push({ char: ' ', isHighlight: spaceHighlight });
        }
    });
    return chars;
}

const charList = buildCharList();

function escapeHtmlChar(ch) {
    if (ch === '&') return '&amp;';
    if (ch === '<') return '&lt;';
    if (ch === '>') return '&gt;';
    return ch;
}

function renderTypewriterUpTo(upToIndex) {
    let html = '';
    let inHighlight = false;
    for (let i = 0; i <= upToIndex && i < charList.length; i++) {
        const item = charList[i];
        if (item.isHighlight && !inHighlight) {
            html += '<span class="hero-title-highlight">';
            inHighlight = true;
        } else if (!item.isHighlight && inHighlight) {
            html += '</span>';
            inHighlight = false;
        }
        html += escapeHtmlChar(item.char);
    }
    if (inHighlight) html += '</span>';
    return html;
}

function clearTypewriterTimers() {
    if (typewriterTimer) {
        clearTimeout(typewriterTimer);
        typewriterTimer = null;
    }
    if (loopTimer) {
        clearTimeout(loopTimer);
        loopTimer = null;
    }
}

function typeNextChar() {
    if (currentCharIdx < charList.length) {
        typewriterHtml.value = renderTypewriterUpTo(currentCharIdx);
        currentCharIdx++;
        typewriterTimer = setTimeout(typeNextChar, 78);
    } else {
        loopTimer = setTimeout(startBackspace, 6000);
    }
}

function backspaceChar() {
    if (currentCharIdx > 0) {
        currentCharIdx--;
        typewriterHtml.value = currentCharIdx > 0 ? renderTypewriterUpTo(currentCharIdx - 1) : '';
        typewriterTimer = setTimeout(backspaceChar, 18);
    } else {
        loopTimer = setTimeout(() => {
            currentCharIdx = 0;
            typeNextChar();
        }, 450);
    }
}

function startBackspace() {
    clearTypewriterTimers();
    backspaceChar();
}

function startHeroTypewriter(forceRestart = false) {
    if (!forceRestart && typewriterStarted) return;
    typewriterStarted = true;
    clearTypewriterTimers();
    currentCharIdx = 0;
    typewriterHtml.value = '';
    typewriterTimer = setTimeout(typeNextChar, 160);
}

function resetHeroTypewriter() {
    clearTypewriterTimers();
    typewriterStarted = false;
}

// 3D Interactive Tilt on Hero Founder Frame
function handleHeroTiltMove(e) {
    const card = heroFrameRef.value;
    if (!card) return;
    const rect = card.getBoundingClientRect();
    const x = e.clientX - rect.left;
    const y = e.clientY - rect.top;
    const centerX = rect.width / 2;
    const centerY = rect.height / 2;
    const rotateX = ((y - centerY) / centerY) * -5;
    const rotateY = ((x - centerX) / centerX) * 5;
    card.style.transform = `perspective(1000px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) scale3d(1.02, 1.02, 1.02)`;
}

function handleHeroTiltLeave() {
    const card = heroFrameRef.value;
    if (!card) return;
    card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
}

// =========================================================================
// 2. ACADEMIC STREAMS, ABOUT, SPOTLIGHT CAROUSEL & E-LIBRARY DATA
// =========================================================================
const streamItems = computed(() => {
    const items = streamsSec.value?.data?.items;
    if (Array.isArray(items) && items.length) return items;
    return [
        {
            key: 'creative',
            title: 'Creative Writing & Poetics',
            image: 'index/images/custom/track_creative.jpg',
            icon: 'fa-solid fa-feather-pointed',
            icon_class: 'stream-icon-creative',
            pill_class: 'stream-pill-creative',
        },
        {
            key: 'academic',
            title: 'Academic & Research Writing',
            image: 'index/images/custom/track_academic.jpg',
            icon: 'fa-solid fa-book-bookmark',
            icon_class: 'stream-icon-academic',
            pill_class: 'stream-pill-academic',
        },
        {
            key: 'professional',
            title: 'Professional & Digital Writing',
            image: 'index/images/custom/track_professional.jpg',
            icon: 'fa-solid fa-pen-nib',
            icon_class: 'stream-icon-professional',
            pill_class: 'stream-pill-professional',
        },
    ];
});

const aboutFeatures = computed(() => {
    const f = aboutSec.value?.data?.features;
    if (Array.isArray(f) && f.length) return f;
    return [
        { title: 'Direct Mentor Critique', desc: 'Hands-on feedback on your writing', icon: 'fa-solid fa-comments', icon_class: 'icon-critique' },
        { title: 'Guest Speaker Series', desc: 'Published authors & scholars', icon: 'fa-solid fa-chalkboard-user', icon_class: 'icon-guest' },
    ];
});

// Spotlight Workshops (Multi-Workshop Auto-Carousel per Stream — NO SEATS)
const streamKeys = computed(() => Object.keys(props.spotlightByStream || {}));
const activeStreamKey = ref(streamKeys.value[0] || 'creative');
const activeSlideIdx = ref(0);
let carouselTimer = null;

const activeStreamList = computed(() => {
    const list = props.spotlightByStream?.[activeStreamKey.value];
    if (Array.isArray(list) && list.length) return list;
    const firstKey = streamKeys.value[0];
    return firstKey ? props.spotlightByStream[firstKey] || [] : [];
});

const activeWorkshop = computed(() => activeStreamList.value[activeSlideIdx.value] || activeStreamList.value[0] || null);

const tabStyleMap = {
    creative: {
        icon: 'fa-solid fa-feather-pointed text-success',
        style: 'border-radius: 999px; font-weight: 600; padding: 6px 18px; border: 1.5px solid #5b7b68; color: #1e3d2f; background: rgba(91,123,104,0.12);',
    },
    academic: {
        icon: 'fa-solid fa-book-bookmark text-primary',
        style: 'border-radius: 999px; font-weight: 600; padding: 6px 18px; border: 1.5px solid #1f476e; color: #0d233a; background: rgba(31,71,110,0.08);',
    },
    professional: {
        icon: 'fa-solid fa-pen-nib text-warning',
        style: 'border-radius: 999px; font-weight: 600; padding: 6px 18px; border: 1.5px solid #d97706; color: #78350f; background: rgba(217,119,6,0.08);',
    },
};

function stopAutoPlay() {
    if (carouselTimer) {
        clearInterval(carouselTimer);
        carouselTimer = null;
    }
}

function startAutoPlay() {
    stopAutoPlay();
    if (activeStreamList.value.length > 1) {
        carouselTimer = setInterval(() => {
            stepSlide(1, true);
        }, 6500);
    }
}

function switchStream(key) {
    activeStreamKey.value = key;
    activeSlideIdx.value = 0;
    startAutoPlay();
}

function stepSlide(delta, fromAuto = false) {
    const len = activeStreamList.value.length;
    if (len <= 1) return;
    activeSlideIdx.value = (activeSlideIdx.value + delta + len) % len;
    if (!fromAuto) startAutoPlay();
}

function goToSlide(idx) {
    activeSlideIdx.value = idx;
    startAutoPlay();
}

// =========================================================================
// 3. CONTINUOUS BI-DIRECTIONAL SCROLL REVEAL (BOTH SCROLL DOWN & SCROLL UP)
// =========================================================================
let isPreloaderComplete = false;
const preloaderTimers = [];

onMounted(() => {
    if (!props.spotlightByStream?.[activeStreamKey.value] && streamKeys.value.length) {
        activeStreamKey.value = streamKeys.value[0];
    }
    startAutoPlay();

    // Activate scroll-reveal animation CSS rules (html.js-reveal-ready)
    document.documentElement.classList.add('js-reveal-ready');

    const heroEl = heroBannerRef.value;
    let heroTriggered = false;

    function scrollToPendingSection() {
        const targetId =
            window.__icrwPendingScrollSection ||
            (window.location.hash ? window.location.hash.replace(/^#/, '') : '');
        if (!targetId) return;
        window.__icrwPendingScrollSection = null;
        if (targetId === 'home') {
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }
        setTimeout(() => {
            const el = document.getElementById(targetId);
            if (el) {
                const top = el.getBoundingClientRect().top + window.scrollY - 90;
                window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
            }
        }, 80);
    }

    function triggerHeroIn() {
        if (heroTriggered) return;
        heroTriggered = true;
        isPreloaderComplete = true;
        if (heroEl) heroEl.classList.add('hero-entrance-active');
        startHeroTypewriter(true);
        scrollToPendingSection();
    }

    // ICRW Luxury Preloader Controller (runs on initial load; skipped on SPA return to Home)
    const preloader = document.getElementById('icrwPreloader');
    const statusEl = document.getElementById('preloaderStatusText');

    if (preloader && preloader.style.display !== 'none' && !preloader.classList.contains('loaded')) {
        const startTime = window.__icrwPreloaderStart || Date.now();
        const minDisplayTime = 1600;

        preloaderTimers.push(
            setTimeout(() => {
                if (statusEl) statusEl.innerText = 'Loading Masterclasses & Research Modules...';
            }, 450)
        );
        preloaderTimers.push(
            setTimeout(() => {
                if (statusEl) statusEl.innerText = 'Welcome to ICRW Portal';
            }, 950)
        );

        const elapsed = Date.now() - startTime;
        const remaining = Math.max(1050, minDisplayTime - elapsed);

        preloaderTimers.push(
            setTimeout(() => {
                preloader.classList.add('loaded');
                document.documentElement.classList.remove('is-loading');
                triggerHeroIn();
                preloaderTimers.push(
                    setTimeout(() => {
                        preloader.style.display = 'none';
                    }, 700)
                );
            }, remaining)
        );
    } else {
        document.documentElement.classList.remove('is-loading');
        requestAnimationFrame(() => triggerHeroIn());
    }

    // Continuous IntersectionObserver: animates on scroll DOWN AND when scrolling UP from bottom!
    if ('IntersectionObserver' in window) {
        if (heroEl) {
            let heroHasLeftViewport = false;
            heroObserver = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (!isPreloaderComplete) return;
                        if (entry.isIntersecting) {
                            heroEl.classList.add('hero-entrance-active');
                            if (heroHasLeftViewport) {
                                heroHasLeftViewport = false;
                                startHeroTypewriter(true);
                            }
                        } else {
                            heroEl.classList.remove('hero-entrance-active');
                            heroHasLeftViewport = true;
                            resetHeroTypewriter();
                        }
                    });
                },
                { root: null, threshold: 0.15 }
            );
            heroObserver.observe(heroEl);
        }

        const revealElements = document.querySelectorAll(
            '.reveal-on-scroll, .reveal-slide-left, .reveal-slide-right, .reveal-scale-up, .stream-item-reveal'
        );

        scrollObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                    } else {
                        entry.target.classList.remove('is-visible');
                    }
                });
            },
            { root: null, rootMargin: '0px 0px -25px 0px', threshold: 0.05 }
        );

        revealElements.forEach((el) => scrollObserver.observe(el));
    }
});

onUnmounted(() => {
    stopAutoPlay();
    resetHeroTypewriter();
    preloaderTimers.forEach((t) => clearTimeout(t));
    if (heroObserver) heroObserver.disconnect();
    if (scrollObserver) scrollObserver.disconnect();
    document.documentElement.classList.remove('js-reveal-ready');
    document.documentElement.classList.remove('is-loading');
});

// Curriculum Catalog Modal
const catalogOpen = ref(false);
const catalogFilter = ref('all');

function openCatalogModal(track = 'all') {
    catalogFilter.value = track || 'all';
    catalogOpen.value = true;
}

const filteredCatalog = computed(() => {
    if (catalogFilter.value === 'all') return props.curriculumTopics;
    return props.curriculumTopics.filter((t) => t.track === catalogFilter.value);
});

// Certificate Verification Widget
const certCode = ref('');
const certResult = ref(null);
const sampleCodes = computed(() => certSec.value?.data?.sample_codes || ['ICRW-2026-CW01', 'ICRW-2026-AR04']);

function verifyCert(overrideCode = null) {
    if (overrideCode) certCode.value = overrideCode;
    const key = certCode.value.trim().toUpperCase();
    if (!key) {
        certResult.value = { valid: false, message: 'Please enter a verification code (e.g. ICRW-2026-CW01).' };
        return;
    }
    certResult.value = {
        valid: true,
        code: key,
        program: 'Certificate of Completion & Distinction',
        status: 'Active / Verifiable Transcript on File',
        issuer: 'Institute of Creative and Research Writing (ICRW)',
    };
}

// Portal Features & E-Library Items
const portalFeatures = computed(() => {
    const f = portalSec.value?.data?.portal_features;
    if (Array.isArray(f) && f.length) return f;
    return [
        { title: 'Recorded Lecture Archives', desc: 'Never miss a live session; review HD class recordings anytime.', icon: 'fa fa-folder-closed text-success' },
        { title: 'Manuscript Critiques & Rubrics', desc: 'Detailed rubric feedback on fiction and scholarly drafts.', icon: 'fa fa-file-lines text-primary' },
        { title: 'Verifiable Digital Credentials', desc: 'Direct download of tamper-proof certificates upon evaluation.', icon: 'fa fa-award text-warning' },
    ];
});

const elibItems = computed(() => {
    const items = portalSec.value?.data?.elibrary_items;
    if (Array.isArray(items) && items.length) return items;
    return [
        { title: 'APA 7th Edition Comprehensive Style Guide & Reference Sheet', type: 'PDF Guide', size: '2.4 MB' },
        { title: 'Academic Journal Article Submission & Peer-Review Checklist', type: 'Checklist', size: '850 KB' },
        { title: 'The Craft of Flash Fiction: Micro-Narrative Structure Handbook', type: 'Monograph', size: '1.8 MB' },
        { title: 'Turnitin Similarity Reduction & Scholarly Paraphrasing Kit', type: 'Toolkit', size: '1.1 MB' },
    ];
});

function handlePortalCta(openAuth) {
    if (isAuthenticated.value) {
        router.visit(appLink(isAdmin.value ? '/admin/dashboard' : '/student/dashboard'));
    } else {
        openAuth('login');
    }
}

function handleSpotlightRegister(openJoin) {
    const ws = activeWorkshop.value;
    if (!ws) return;
    if (ws.is_enrolled) {
        router.visit(appLink('/student/dashboard'));
        return;
    }
    openJoin(ws.workshop_id || ws.workshop_code);
}
</script>

<template>
    <PublicLayout v-slot="{ openAuth, openJoin, openFaculty, openDisclaimer }">
        <!-- 1. HERO BANNER (EXACT ORIGINAL TYPEWRITER + 3D TILT + ENTRANCE ANIMATION) -->
        <section v-if="heroSec || Object.keys(sections).length === 0" ref="heroBannerRef" class="hero-icrw-banner">
            <div class="auto-container">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-lg-7">
                        <h1 class="hero-title" id="heroTitle" :aria-label="heroTitleText">
                            <span class="hero-typewriter-text" id="heroTypewriterText" v-html="typewriterHtml"></span><span class="hero-typewriter-cursor" id="heroTypewriterCursor" aria-hidden="true"></span>
                        </h1>
                        <p class="hero-subtitle">
                            {{ heroSec?.subtitle || 'The Institute of Creative and Research Writing (ICRW) delivers focused, single-session live workshops and expert literary masterclasses — tailored for emerging storytellers, researchers, and professional communicators with direct mentor feedback.' }}
                        </p>
                        <div class="hero-actions">
                            <a href="javascript:void(0)" class="btn-hero-primary" @click.prevent="openAuth('register')">
                                <i class="fa-solid fa-user-plus me-1"></i>
                                <span>{{ heroSec?.button_text || 'Register' }}</span>
                            </a>
                            <a href="javascript:void(0)" class="btn-hero-policy" @click.prevent="openDisclaimer()">
                                <i class="fa fa-scale-balanced text-warning me-1"></i>
                                <span>{{ heroSec?.secondary_button_text || 'Guest Speakers Policy' }}</span>
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="hero-image-showcase">
                            <div
                                ref="heroFrameRef"
                                class="hero-image-frame"
                                id="heroInteractiveFrame"
                                @mousemove="handleHeroTiltMove"
                                @mouseleave="handleHeroTiltLeave"
                            >
                                <div
                                    class="hero-floating-top-badge"
                                    title="Click to view Founder's Credentials & Published Works"
                                    @click="openFaculty(heroFaculty?.anchor || 'syrrina')"
                                >
                                    <i class="fa-solid fa-graduation-cap text-warning fs-6"></i>
                                    <div class="founder-badge-info">
                                        <span class="founder-badge-title">{{ heroFaculty?.name || 'Dr. Syrrina Ahsan Ali Haque' }}</span>
                                        <span class="founder-badge-role">{{ heroFaculty?.role || 'CEO & Founder • ICRW' }}</span>
                                    </div>
                                    <i class="fa-solid fa-arrow-up-right-from-square ms-2 text-warning" style="font-size: 0.72rem;"></i>
                                </div>

                                <div
                                    class="hero-image-inner"
                                    style="cursor: pointer;"
                                    title="Click to view Academic Dossier"
                                    @click="openFaculty(heroFaculty?.anchor || 'syrrina')"
                                >
                                    <img
                                        :src="heroSec?.image_url || assetUrl('index/images/custom/hero_founder_syrrina.jpg')"
                                        :alt="heroSec?.image_alt || 'Dr. Syrrina Ahsan Ali Haque - CEO & Founder, ICRW'"
                                        class="hero-main-photo"
                                        fetchpriority="high"
                                    />
                                </div>

                                <div
                                    class="hero-floating-bottom-card"
                                    title="Click to view Award Details & Publications"
                                    @click="openFaculty(heroFaculty?.anchor || 'syrrina')"
                                >
                                    <div class="floating-bottom-header">
                                        <span class="floating-live-badge"><span class="badge-dot-amber"></span> {{ heroSec?.badge_text || 'International Acclaim' }}</span>
                                        <span class="badge-accreditation"><i class="fa-solid fa-award text-warning"></i> {{ heroSec?.data?.award_badge || 'Winner' }}</span>
                                    </div>
                                    <strong class="floating-award-title">{{ heroSec?.data?.award_title || 'NeMLA Book Award (Boston, USA)' }}</strong>
                                    <p class="floating-award-sub">{{ heroSec?.data?.award_subtitle || 'Author of Dialogue on Partition (Bloomsbury Publishing)' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. THREE SPECIALIZED WRITING STREAMS -->
        <section v-if="streamsSec || Object.keys(sections).length === 0" class="stream-divisions-section" id="academic-streams" style="background: linear-gradient(180deg, #f8faf9 0%, #edf4f0 100%);">
            <div class="auto-container">
                <div class="text-center mb-4 reveal-on-scroll">
                    <span class="stream-section-badge">{{ streamsSec?.badge_text || 'Academic Divisions' }}</span>
                    <h2 class="stream-section-title">{{ streamsSec?.title || 'Three Specialized Writing Streams' }}</h2>
                    <p class="stream-section-subtitle">
                        {{ streamsSec?.subtitle || 'Focused, single-session masterclasses and intensive writing clinics designed to elevate creative craft, scholarly publishing standards, and professional communications.' }}
                    </p>
                </div>

                <div class="streams-trio-wrapper reveal-on-scroll">
                    <div class="row g-3 g-md-4 justify-content-center">
                        <div
                            v-for="(st, idx) in streamItems"
                            :key="st.key || idx"
                            class="col-lg-4 col-md-4 col-sm-6 stream-item-reveal"
                            :class="'stream-col-' + ((idx % 3) + 1)"
                        >
                            <div class="stream-circle-showcase">
                                <a
                                    href="javascript:void(0)"
                                    class="stream-portal-link"
                                    :title="'Explore ' + st.title"
                                    @click.prevent="openCatalogModal(st.key || 'creative')"
                                >
                                    <div class="stream-portal-circle">
                                        <div class="stream-portal-ring"></div>
                                        <div class="stream-portal-img-wrap">
                                            <img :src="assetUrl(st.image || 'index/images/custom/track_creative.jpg')" :alt="st.image_alt || st.title" class="stream-portal-img" loading="lazy" />
                                        </div>
                                        <div class="stream-portal-icon" :class="st.icon_class || 'stream-icon-creative'">
                                            <i :class="st.icon || 'fa-solid fa-feather-pointed'"></i>
                                        </div>
                                    </div>
                                </a>
                                <div class="stream-details">
                                    <h3 class="stream-title mb-0">
                                        <a
                                            href="javascript:void(0)"
                                            class="stream-badge-title"
                                            :class="st.pill_class || 'stream-pill-creative'"
                                            @click.prevent="openCatalogModal(st.key || 'creative')"
                                        >
                                            {{ st.title }}
                                        </a>
                                    </h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. ABOUT THE INSTITUTE -->
        <section v-if="aboutSec || Object.keys(sections).length === 0" class="about-institute-section reveal-on-scroll" id="about">
            <div class="auto-container">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-lg-6 reveal-slide-left">
                        <div class="about-image-frame interactive-hover-lift">
                            <img
                                :src="aboutSec?.image_url || assetUrl('index/images/custom/about_study.jpg')"
                                :alt="aboutSec?.image_alt || 'ICRW Scholarly Study Desk'"
                                class="about-study-photo"
                                loading="lazy"
                            />
                        </div>
                    </div>
                    <div class="col-lg-6 reveal-slide-right">
                        <span class="about-badge">{{ aboutSec?.badge_text || 'About The Institute' }}</span>
                        <h2 class="about-title">{{ aboutSec?.title || 'Bridging Creative Passion with Academic Rigour' }}</h2>
                        <p class="about-lead-text">
                            {{ aboutSec?.description || 'The Institute of Creative and Research Writing (ICRW) is an independent academic and literary platform delivering focused, single-session live workshops and masterclasses on Zoom — connecting emerging writers and researchers directly with published authors, critics, and scholars for intensive craft training and personalized mentor critique.' }}
                        </p>
                        <div class="row g-3">
                            <div
                                v-for="(feat, fi) in aboutFeatures"
                                :key="fi"
                                class="col-sm-6 stagger-child"
                                :class="'stagger-delay-' + ((fi % 2) + 1)"
                            >
                                <div class="about-feature-card interactive-hover-lift">
                                    <div class="about-feature-icon" :class="feat.icon_class || 'icon-critique'">
                                        <i :class="feat.icon || 'fa-solid fa-comments'"></i>
                                    </div>
                                    <div>
                                        <strong class="about-feature-title">{{ feat.title }}</strong>
                                        <span class="about-feature-desc">{{ feat.desc }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. UPCOMING LIVE WORKSHOP SPOTLIGHT (MULTI-WORKSHOP AUTO-CAROUSEL, NO SEATS) -->
        <section v-if="(workshopSec || Object.keys(sections).length === 0) && activeWorkshop" class="single-workshop-spotlight-section reveal-on-scroll" id="single-workshop">
            <div class="auto-container">
                <div class="text-center mb-4 reveal-on-scroll">
                    <div class="d-inline-flex align-items-center gap-2 spotlight-live-badge mb-2">
                        <span class="pulse-live-indicator"><span class="pulse-core"></span></span>
                        <span>{{ workshopSec?.badge_text || 'UPCOMING LIVE MASTERCLASS SPOTLIGHT' }}</span>
                    </div>
                    <h2 class="spotlight-section-heading">{{ workshopSec?.title || 'Featured Single-Session Workshop on Zoom' }}</h2>
                    <p class="spotlight-section-sub">
                        {{ workshopSec?.subtitle || 'ICRW delivers standalone, focused live masterclasses — no lengthy multi-week courses. Enroll directly for our next scheduled live session with intimate mentor critique.' }}
                    </p>
                </div>

                <!-- Stream Tabs -->
                <div class="d-flex justify-content-center gap-2 mb-4 flex-wrap">
                    <button
                        v-for="sKey in streamKeys"
                        :key="sKey"
                        type="button"
                        class="btn btn-sm single-ws-tab-btn stream-tab-btn d-inline-flex align-items-center gap-1"
                        :class="{ active: activeStreamKey === sKey }"
                        :style="(tabStyleMap[sKey] || tabStyleMap.creative).style"
                        @click="switchStream(sKey)"
                    >
                        <i :class="(tabStyleMap[sKey] || tabStyleMap.creative).icon" class="me-1"></i>
                        <span>{{ spotlightByStream[sKey]?.[0]?.tab_label || sKey }}</span>
                        <span
                            v-if="(spotlightByStream[sKey]?.length || 0) > 1"
                            class="badge rounded-pill ms-1"
                            style="background: #092145; color: #fff; font-size: 10.5px; padding: 2px 7px; font-weight: 700;"
                        >
                            {{ spotlightByStream[sKey].length }}
                        </span>
                    </button>
                </div>

                <!-- Carousel Stage -->
                <div class="spotlight-carousel-stage" @mouseenter="stopAutoPlay" @mouseleave="startAutoPlay">
                    <button
                        v-if="activeStreamList.length > 1"
                        type="button"
                        class="spotlight-nav-arrow spotlight-nav-prev"
                        aria-label="Previous workshop"
                        @click="stepSlide(-1)"
                    >
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>
                    <button
                        v-if="activeStreamList.length > 1"
                        type="button"
                        class="spotlight-nav-arrow spotlight-nav-next"
                        aria-label="Next workshop"
                        @click="stepSlide(1)"
                    >
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>

                    <div class="single-workshop-card reveal-scale-up interactive-hover-lift">
                        <div class="row g-0 align-items-stretch">
                            <!-- Left Visual -->
                            <div class="col-lg-5 col-md-5">
                                <div class="spotlight-poster-frame">
                                    <img :src="activeWorkshop.img" :alt="activeWorkshop.title" class="spotlight-poster-img" loading="lazy" />
                                    <div class="spotlight-poster-overlay"></div>

                                    <div class="spotlight-floating-top">
                                        <span class="spotlight-pill-zoom"><i class="fa-solid fa-video me-1"></i> Live via Zoom</span>
                                        <span class="spotlight-pill-track">{{ activeWorkshop.trackTag }}</span>
                                    </div>

                                    <div class="spotlight-floating-bottom">
                                        <div class="spotlight-floating-meta">
                                            <span><i class="fa-regular fa-clock text-info me-2"></i>{{ activeWorkshop.duration }}</span>
                                            <span class="spotlight-tag-certificate"><i class="fa-solid fa-award text-warning me-1"></i> Verifiable Credential</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Details -->
                            <div class="col-lg-7 col-md-7">
                                <div class="spotlight-content-body">
                                    <div
                                        class="d-flex align-items-center gap-2 mb-2 p-1.5 px-3 rounded-pill"
                                        style="background: rgba(9, 33, 69, 0.06); border: 1px solid rgba(9, 33, 69, 0.12); width: fit-content;"
                                    >
                                        <img
                                            :src="activeWorkshop.instructor_avatar"
                                            alt="Faculty Lead"
                                            style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover; border: 1.5px solid #092145;"
                                        />
                                        <span class="small text-muted" style="font-size: 11px;">
                                            Faculty Lead: <strong class="text-dark">{{ activeWorkshop.instructor_name }}</strong>
                                        </span>
                                    </div>

                                    <h3 class="spotlight-card-title">{{ activeWorkshop.title }}</h3>
                                    <p class="spotlight-card-desc">{{ activeWorkshop.desc }}</p>

                                    <div class="spotlight-takeaways-grid mb-3">
                                        <div v-for="(item, tIdx) in activeWorkshop.takeaways || []" :key="tIdx" class="takeaway-item">
                                            <i class="fa-solid fa-circle-check text-success"></i>
                                            <span>{{ item }}</span>
                                        </div>
                                    </div>

                                    <div class="spotlight-schedule-box mb-3">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div class="spotlight-schedule-time">
                                                <i class="fa-regular fa-calendar-check text-warning me-2"></i>
                                                {{ activeWorkshop.schedule }}
                                            </div>
                                            <span class="badge bg-light text-dark border fw-bold px-3 py-1.5">{{ activeWorkshop.fee_formatted }}</span>
                                        </div>
                                    </div>

                                    <div class="spotlight-actions-row d-flex align-items-center flex-wrap gap-2">
                                        <button
                                            v-if="activeWorkshop.is_enrolled"
                                            type="button"
                                            class="btn-spotlight-whatsapp btn-spotlight-register"
                                            style="background: #059669; border-color: #059669;"
                                            @click="handleSpotlightRegister(openJoin)"
                                        >
                                            <i class="fa-solid fa-circle-check fs-5"></i>
                                            <span>Already Enrolled &bull; View in Dashboard</span>
                                        </button>
                                        <button
                                            v-else
                                            type="button"
                                            class="btn-spotlight-whatsapp btn-spotlight-register"
                                            @click="handleSpotlightRegister(openJoin)"
                                        >
                                            <i class="fa-solid fa-graduation-cap fs-5"></i>
                                            <span>{{ workshopSec?.button_text || 'Register for Workshop' }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Carousel Controls -->
                    <div v-if="activeStreamList.length > 1" class="spotlight-carousel-bar">
                        <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 py-1 fw-semibold" style="font-size: 12px;" @click="stepSlide(-1)">
                            <i class="fa-solid fa-arrow-left me-1"></i> Prev
                        </button>
                        <span class="spotlight-counter-pill">Workshop {{ activeSlideIdx + 1 }} of {{ activeStreamList.length }}</span>
                        <div class="spotlight-dots-wrap">
                            <button
                                v-for="(dWs, dIdx) in activeStreamList"
                                :key="dIdx"
                                type="button"
                                class="spotlight-dot-btn"
                                :class="{ active: dIdx === activeSlideIdx }"
                                :title="dWs.title"
                                @click="goToSlide(dIdx)"
                            ></button>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 py-1 fw-semibold" style="font-size: 12px;" @click="stepSlide(1)">
                            Next <i class="fa-solid fa-arrow-right ms-1"></i>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. ACADEMIC LEADERSHIP & DISTINGUISHED FACULTY -->
        <section v-if="facultySec || Object.keys(sections).length === 0" class="faculty-leadership-section reveal-on-scroll" id="faculty-section">
            <div class="auto-container">
                <div class="text-center mb-5 reveal-on-scroll">
                    <span class="stream-section-badge">{{ facultySec?.badge_text || 'Academic Leadership' }}</span>
                    <h2 class="stream-section-title">{{ facultySec?.title || 'Faculty & Experts on Board' }}</h2>
                    <p class="stream-section-subtitle">
                        {{ facultySec?.subtitle || 'Learn directly from internationally acclaimed authors, university professors, researchers, and inclusive pedagogy specialists.' }}
                    </p>
                </div>

                <div class="row g-4 align-items-stretch">
                    <div
                        v-for="(member, mi) in facultyMembers"
                        :key="member.anchor || mi"
                        class="col-lg-6"
                        :class="mi % 2 === 0 ? 'reveal-slide-left' : 'reveal-slide-right'"
                    >
                        <div class="faculty-card-testimonial interactive-hover-lift h-100">
                            <div class="faculty-id-header">
                                <div class="faculty-avatar-box">
                                    <Link v-if="nav.showFaculty" :href="appLink('/faculty#' + (member.anchor || ''))" :title="'View Full Profile of ' + member.name">
                                        <img :src="member.image_url" :alt="member.image_alt || member.name" class="faculty-avatar-img" loading="lazy" />
                                    </Link>
                                    <img v-else :src="member.image_url" :alt="member.image_alt || member.name" class="faculty-avatar-img" loading="lazy" />
                                    <span class="faculty-verified-seal" title="Verified Faculty"><i class="fa-solid fa-check"></i></span>
                                </div>
                                <div class="faculty-id-info">
                                    <h3 class="faculty-card-name" style="margin-bottom: 5px;">
                                        <Link v-if="nav.showFaculty" :href="appLink('/faculty#' + (member.anchor || ''))" class="text-decoration-none text-reset">
                                            {{ member.name }}
                                        </Link>
                                        <span v-else>{{ member.name }}</span>
                                    </h3>
                                    <span class="faculty-badge-role">{{ member.role }}</span>
                                    <p class="faculty-card-subtitle">
                                        <i class="fa-solid fa-building-columns text-primary me-1"></i>
                                        {{ member.affiliation }}
                                    </p>
                                </div>
                            </div>

                            <div class="faculty-quote-box">
                                <i class="fa-solid fa-quote-left faculty-quote-icon"></i>
                                <p class="faculty-quote-text">&ldquo;{{ member.quote }}&rdquo;</p>
                            </div>

                            <div v-if="member.highlights?.length" class="faculty-highlights-row">
                                <span v-for="(hl, hi) in member.highlights" :key="hi" class="faculty-highlight-pill">
                                    <i :class="hi === 0 ? 'fa-solid fa-trophy text-warning' : hi === 1 ? 'fa-solid fa-graduation-cap text-primary' : 'fa-solid fa-book-bookmark text-success'"></i>
                                    {{ hl }}
                                </span>
                            </div>

                            <div v-if="nav.showFaculty" class="faculty-card-action">
                                <Link :href="appLink('/faculty#' + (member.anchor || ''))" class="btn-faculty-view-more text-decoration-none">
                                    <span><i class="fa-regular fa-id-badge text-warning me-1"></i> View Full Profile &amp; Accreditations</span>
                                    <i class="fa-solid fa-arrow-right-long"></i>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6. OFFICIAL CREDENTIAL VERIFICATION -->
        <section v-if="certSec || Object.keys(sections).length === 0" class="py-5 reveal-on-scroll" id="certification" style="background: #ffffff;">
            <div class="auto-container py-4">
                <div class="cert-section-wrapper reveal-scale-up interactive-hover-lift">
                    <div class="row align-items-center g-5">
                        <div class="col-lg-6 reveal-slide-left">
                            <span style="font-family: var(--font-display); font-size: 0.78rem; letter-spacing: 0.2em; text-transform: uppercase; color: var(--icrw-gold); font-weight: 700;">
                                {{ certSec?.badge_text || 'Tamper-Proof Accreditations' }}
                            </span>
                            <h2 style="font-family: var(--font-serif); font-size: 2.4rem; color: #ffffff; font-weight: 700; margin-top: 8px; line-height: 1.2;">
                                {{ certSec?.title || 'Official Credential Verification System' }}
                            </h2>
                            <p style="color: #cbd5e1; line-height: 1.65; margin-top: 14px; font-size: 0.95rem;">
                                {{ certSec?.description || 'Every certificate of completion issued by the Institute of Creative and Research Writing bears an institutional registration code and digital seal. Academic institutions, publishers, and employers can verify participant completion records instantly.' }}
                            </p>

                            <div class="mt-4">
                                <label for="certInput" style="font-size: 0.85rem; color: #cbd5e1; margin-bottom: 6px; display: block; font-weight: 500;">
                                    {{ certSec?.data?.input_label || 'Enter Certificate Verification ID:' }}
                                </label>
                                <div class="d-flex gap-2">
                                    <input
                                        id="certInput"
                                        v-model="certCode"
                                        type="text"
                                        :placeholder="certSec?.data?.placeholder || 'e.g. ICRW-2026-CW01'"
                                        class="form-control"
                                        style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 12px 18px; border-radius: 999px;"
                                        @keyup.enter="verifyCert()"
                                    />
                                    <button
                                        type="button"
                                        class="btn btn-warning"
                                        style="background: var(--icrw-gold); border: none; color: #0d233a; font-weight: 700; padding: 12px 28px; border-radius: 999px; white-space: nowrap;"
                                        @click="verifyCert()"
                                    >
                                        <i class="fa fa-shield-halved me-1"></i> {{ certSec?.button_text || 'Verify' }}
                                    </button>
                                </div>
                                <div v-if="sampleCodes.length" style="font-size: 0.78rem; color: #94a3b8; margin-top: 8px;">
                                    Try Sample Codes:
                                    <template v-for="(code, ci) in sampleCodes" :key="code">
                                        <span v-if="ci > 0"> | </span>
                                        <span style="color: var(--icrw-gold); cursor: pointer; text-decoration: underline;" @click="verifyCert(code)">{{ code }}</span>
                                    </template>
                                </div>
                            </div>

                            <div
                                v-if="certResult"
                                class="mt-3 p-3 rounded-3 small"
                                :style="certResult.valid ? 'background: rgba(52,211,153,0.15); border: 1px solid #34d399; color: #ffffff;' : 'background: rgba(239,68,68,0.15); border: 1px solid #ef4444; color: #fecaca;'"
                            >
                                <template v-if="certResult.valid">
                                    <div class="fw-bold mb-1" style="color: #34d399;"><i class="fa fa-circle-check me-1"></i> VERIFIED CREDENTIAL RECORD</div>
                                    <div><strong>Credential:</strong> {{ certResult.program }}</div>
                                    <div><strong>Institutional Code:</strong> {{ certResult.code }}</div>
                                    <div><strong>Status:</strong> {{ certResult.status }}</div>
                                    <div><strong>Issued By:</strong> {{ certResult.issuer }}</div>
                                </template>
                                <template v-else>
                                    <strong>Error:</strong> {{ certResult.message }}
                                </template>
                            </div>
                        </div>

                        <div class="col-lg-6 text-center reveal-slide-right">
                            <div style="position: relative; display: inline-block;">
                                <img
                                    :src="certSec?.image_url || assetUrl('index/assets/certificate.jpg')"
                                    :alt="certSec?.image_alt || 'Official ICRW Certificate of Completion Specimen'"
                                    class="cert-preview-img"
                                    loading="lazy"
                                />
                                <div style="margin-top: 12px; font-size: 0.82rem; color: #94a3b8; font-style: italic;">
                                    {{ certSec?.data?.image_caption || 'Official ICRW Certificate Specimen with Medallion Seal & Verification QR' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 7. INTEGRATED STUDENT PORTAL & E-LIBRARY -->
        <section v-if="portalSec || Object.keys(sections).length === 0" class="py-5 reveal-on-scroll" id="portal-simulator" style="background: #ffffff;">
            <div class="auto-container py-4">
                <div class="row align-items-center g-5">
                    <div class="col-lg-6 reveal-slide-left">
                        <span style="font-family: var(--font-display); font-size: 0.8rem; letter-spacing: 0.18em; text-transform: uppercase; color: var(--icrw-sage); font-weight: 700;">
                            {{ portalSec?.badge_text || 'Virtual Campus' }}
                        </span>
                        <h2 style="font-family: var(--font-serif); font-size: 2.5rem; color: var(--icrw-navy); font-weight: 700; margin-top: 8px;">
                            {{ portalSec?.title || 'Integrated Student Portal & Manuscript Sandbox' }}
                        </h2>
                        <p style="color: #475569; line-height: 1.7; margin-top: 16px; font-size: 0.95rem;">
                            {{ portalSec?.description || 'Enrolled participants receive dedicated access to our secure student workspace. Submit weekly drafts, access recorded lectures from international masterclasses, and receive line-by-line editorial feedback directly from mentors.' }}
                        </p>

                        <div class="d-flex flex-column gap-3 mt-4">
                            <div
                                v-for="(pf, pi) in portalFeatures"
                                :key="pi"
                                class="p-3 rounded-3 d-flex align-items-center gap-3 interactive-hover-lift stagger-child"
                                :class="'stagger-delay-' + ((pi % 3) + 1)"
                                style="background: #f8faf9; border: 1px solid #e2ece6;"
                            >
                                <i :class="pf.icon || 'fa fa-check-circle text-success'" class="fs-4"></i>
                                <div>
                                    <strong style="color: var(--icrw-navy); font-size: 0.95rem; display: block;">{{ pf.title }}</strong>
                                    <span style="font-size: 0.82rem; color: #64748b;">{{ pf.desc }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="button" class="header-cta-btn border-0" style="padding: 13px 30px;" @click="handlePortalCta(openAuth)">
                                {{ portalSec?.button_text || 'Launch Interactive Portal Demo →' }}
                            </button>
                        </div>
                    </div>

                    <div class="col-lg-6 reveal-slide-right" id="elibrary-section">
                        <div class="interactive-hover-lift" style="background: #0d233a; border-radius: 20px; padding: 35px; color: #fff; box-shadow: 0 16px 40px rgba(13,35,58,0.18);">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div>
                                    <span style="font-size: 0.72rem; letter-spacing: 0.15em; text-transform: uppercase; color: var(--icrw-gold); font-family: var(--font-display); font-weight: 700;">
                                        {{ portalSec?.data?.elibrary_badge || 'Open Scholarly Access' }}
                                    </span>
                                    <h3 style="font-family: var(--font-serif); font-size: 1.6rem; color: #fff; margin: 4px 0 0;">
                                        {{ portalSec?.data?.elibrary_title || 'ICRW Digital E-Library' }}
                                    </h3>
                                </div>
                                <i class="fa fa-book-bookmark" style="font-size: 32px; color: var(--icrw-gold);"></i>
                            </div>
                            <p style="font-size: 0.88rem; color: #cbd5e1; line-height: 1.6; margin-bottom: 24px;">
                                {{ portalSec?.data?.elibrary_description || 'Curated repository of academic style guides, citation cheat sheets (APA 7th, MLA 9th, Chicago), literary journals, and manuscript submission checklists.' }}
                            </p>

                            <div class="d-flex flex-column gap-2">
                                <div
                                    v-for="(item, ei) in elibItems"
                                    :key="ei"
                                    class="p-2 px-3 rounded-3 d-flex justify-content-between align-items-center gap-2"
                                    style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12);"
                                >
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fa fa-file-pdf text-danger"></i>
                                        <div style="font-size: 0.84rem; color: #fff;">{{ item.title }}</div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-link text-warning p-0" style="text-decoration: none; font-size: 0.8rem; white-space: nowrap;" @click="toast.info('Downloading: ' + item.title, 'E-Library')">
                                        <i class="fa fa-download me-1"></i> {{ item.size }}
                                    </button>
                                </div>
                            </div>

                            <div class="mt-4 text-center">
                                <button type="button" class="btn btn-outline-light btn-sm rounded-pill px-4" @click="toast.info('Downloading complete ICRW Academic Guidebook PDF...', 'E-Library')">
                                    <i class="fa fa-download me-1"></i> {{ portalSec?.data?.elibrary_button || 'Download Complete Resource Bundle' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Extra Custom Sections -->
        <section v-for="extra in extraSections" :key="extra.id" class="py-5 reveal-on-scroll" style="background: #f8fafc;">
            <div class="auto-container">
                <div class="text-center mb-4">
                    <span v-if="extra.badge_text" class="stream-section-badge">{{ extra.badge_text }}</span>
                    <h2 v-if="extra.title" class="stream-section-title">{{ extra.title }}</h2>
                    <p v-if="extra.subtitle" class="stream-section-subtitle">{{ extra.subtitle }}</p>
                </div>
                <p v-if="extra.description" class="text-muted mx-auto text-center" style="max-width: 780px; line-height: 1.7;">{{ extra.description }}</p>
            </div>
        </section>

        <!-- 8. OFFICIAL DISCLAIMER BANNER -->
        <section v-if="disclaimerSec || Object.keys(sections).length === 0" class="py-4 reveal-on-scroll" style="background: #f1f5f3; border-top: 1px solid #e2ece6; border-bottom: 1px solid #e2ece6;">
            <div class="auto-container">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <i class="fa fa-scale-balanced fs-3 text-warning"></i>
                        <div>
                            <strong style="color: var(--icrw-navy); font-size: 0.95rem; display: block;">
                                {{ disclaimerSec?.title || 'Institutional Policy – Guest Speakers & Contributors' }}
                            </strong>
                            <span style="font-size: 0.82rem; color: #64748b;">
                                {{ disclaimerSec?.description || 'Views and expressions shared by guest speakers during live workshops are their own and do not necessarily reflect ICRW official policies.' }}
                            </span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-dark btn-sm rounded-pill px-3" style="font-size: 0.82rem; font-weight: 600;" @click="openDisclaimer()">
                        {{ disclaimerSec?.button_text || 'Read Full Disclaimer' }}
                    </button>
                </div>
            </div>
        </section>

        <!-- CURRICULUM CATALOG MODAL (Exact Original Luxury Styling, Teleported to Body) -->
        <Teleport to="body">
            <div v-if="catalogOpen" class="modal-overlay-custom" style="display: flex; z-index: 9999999;" @click.self="catalogOpen = false">
                <div class="modal-card-custom" style="max-width: 900px;">
                    <div class="modal-header-custom">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-book-open text-warning fs-5"></i>
                            <div>
                                <h3 style="margin: 0; font-size: 1.25rem;">ICRW Masterclass Curriculum Directory</h3>
                                <small style="color: #cbd5e1; font-size: 0.78rem;">Browse syllabus outlines across all three academic writing streams</small>
                            </div>
                        </div>
                        <button type="button" class="modal-close-custom" aria-label="Close modal" @click="catalogOpen = false">&times;</button>
                    </div>

                    <div class="p-3 bg-light border-bottom d-flex gap-2 flex-wrap px-4">
                        <button
                            v-for="tab in [
                                { key: 'all', label: 'All Topics' },
                                { key: 'creative', label: 'Creative Writing' },
                                { key: 'academic', label: 'Academic & Research' },
                                { key: 'professional', label: 'Professional & Digital' },
                            ]"
                            :key="tab.key"
                            type="button"
                            class="btn btn-sm rounded-pill px-3 fw-semibold"
                            :class="catalogFilter === tab.key ? 'btn-dark' : 'btn-outline-secondary'"
                            @click="catalogFilter = tab.key"
                        >
                            {{ tab.label }}
                        </button>
                    </div>

                    <div class="modal-body-custom" style="padding: 24px; max-height: 66vh; overflow-y: auto;">
                        <div class="row g-3">
                            <div v-for="topic in filteredCatalog" :key="topic.id" class="col-md-6">
                                <div class="catalog-card">
                                    <div>
                                        <div class="catalog-card-header">
                                            <span
                                                class="catalog-type-badge"
                                                :class="topic.track === 'academic' ? 'catalog-badge-academic' : topic.track === 'professional' ? 'catalog-badge-professional' : 'catalog-badge-creative'"
                                            >
                                                <i :class="topic.track === 'academic' ? 'fa-solid fa-book-bookmark' : topic.track === 'professional' ? 'fa-solid fa-pen-nib' : 'fa-solid fa-feather-pointed'"></i>
                                                {{ topic.type }}
                                            </span>
                                        </div>
                                        <h4 class="catalog-card-title">
                                            <Link :href="topic.url" class="catalog-card-title-link" @click="catalogOpen = false">
                                                {{ topic.title }}
                                            </Link>
                                        </h4>
                                        <p class="catalog-card-desc">{{ topic.desc }}</p>
                                    </div>
                                    <div class="catalog-card-footer justify-content-end">
                                        <Link :href="topic.url" class="catalog-details-btn" @click="catalogOpen = false">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i> View Details
                                        </Link>
                                    </div>
                                </div>
                            </div>
                            <div v-if="!filteredCatalog.length" class="col-12 text-center py-4 text-muted">
                                No curriculum topics found in this stream yet.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </PublicLayout>
</template>

<style scoped>
.spotlight-carousel-stage { position: relative; }
.spotlight-nav-arrow {
    position: absolute; top: 50%; transform: translateY(-50%); z-index: 15;
    width: 44px; height: 44px; border-radius: 50%; border: 1.5px solid rgba(9, 33, 69, 0.16);
    background: rgba(255, 255, 255, 0.96); color: #092145; display: inline-flex;
    align-items: center; justify-content: center; box-shadow: 0 8px 22px rgba(9, 33, 69, 0.16);
    cursor: pointer; transition: all 0.2s ease;
}
.spotlight-nav-arrow:hover { background: #092145; color: #ffffff; border-color: #092145; transform: translateY(-50%) scale(1.06); }
.spotlight-nav-prev { left: -22px; }
.spotlight-nav-next { right: -22px; }
@media (max-width: 1199px) {
    .spotlight-nav-prev { left: 10px; }
    .spotlight-nav-next { right: 10px; }
}
.spotlight-carousel-bar { display: flex; align-items: center; justify-content: center; gap: 14px; margin-top: 18px; flex-wrap: wrap; }
.spotlight-counter-pill { background: #ffffff; border: 1px solid #dbe4ee; color: #092145; font-size: 12px; font-weight: 700; padding: 5px 14px; border-radius: 999px; box-shadow: 0 3px 10px rgba(9, 33, 69, 0.06); }
.spotlight-dots-wrap { display: inline-flex; align-items: center; gap: 8px; }
.spotlight-dot-btn { width: 10px; height: 10px; border-radius: 999px; border: none; background: #cbd5e1; padding: 0; cursor: pointer; transition: all 0.25s ease; }
.spotlight-dot-btn.active { width: 28px; background: #092145; }
.icrw-catalog-backdrop { position: fixed; inset: 0; background: rgba(9, 24, 48, 0.72); backdrop-filter: blur(5px); z-index: 9999999; display: flex; align-items: center; justify-content: center; padding: 24px 16px; }
.icrw-catalog-card { background: #fff; border-radius: 16px; width: 100%; max-width: 820px; max-height: 88vh; display: flex; flex-direction: column; overflow: hidden; }
</style>
