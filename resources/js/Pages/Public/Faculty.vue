<script setup>
import { computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    hero: { type: Object, default: null },
    profilesHeading: { type: String, default: 'Core Academic Leadership' },
    profiles: { type: Array, default: () => [] },
    visiting: { type: Object, default: null },
});

const page = usePage();
const { appLink } = useFormat();
const settings = computed(() => page.props.siteSettings || {});

function bioParagraphs(bio) {
    if (!bio) return [];
    return String(bio)
        .trim()
        .split(/\r?\n\r?\n+/)
        .filter((p) => p.trim().length > 0);
}

// Smooth 3D card tilt on hover
function handleCardTiltMove(e) {
    const card = e.currentTarget;
    if (!card) return;
    const rect = card.getBoundingClientRect();
    const x = e.clientX - rect.left;
    const y = e.clientY - rect.top;
    const rx = ((y - rect.height / 2) / (rect.height / 2)) * -2.2;
    const ry = ((x - rect.width / 2) / (rect.width / 2)) * 2.2;
    card.style.transform = `perspective(1200px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) translateY(-4px)`;
}

function handleCardTiltLeave(e) {
    const card = e.currentTarget;
    if (!card) return;
    card.style.transform = '';
}

let scrollObserver = null;

onMounted(() => {
    document.documentElement.classList.add('js-reveal-ready');
    const els = document.querySelectorAll('.reveal-on-scroll, .reveal-slide-left, .reveal-slide-right, .reveal-scale-up');
    if ('IntersectionObserver' in window && els.length) {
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
            { root: null, rootMargin: '0px 0px -20px 0px', threshold: 0.05 }
        );
        els.forEach((el) => scrollObserver.observe(el));
    } else {
        els.forEach((el) => el.classList.add('is-visible'));
    }

    // Smooth scroll to anchor if hash present (e.g. /faculty#dr-syrrina)
    if (window.location.hash) {
        setTimeout(() => {
            const target = document.querySelector(window.location.hash);
            if (target) {
                const top = target.getBoundingClientRect().top + window.pageYOffset - 104;
                window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
            }
        }, 250);
    }
});

onUnmounted(() => {
    if (scrollObserver) scrollObserver.disconnect();
    document.documentElement.classList.remove('js-reveal-ready');
});
</script>

<template>
    <PublicLayout title="Faculty & Experts on Board | ICRW">
        <!-- COMPACT ANIMATED HERO BANNER (Uses faculty.css) -->
        <section class="hero-section faculty-hero-compact" style="padding: 38px 0 34px !important; min-height: auto !important; height: auto !important;">
            <div class="hero-bg-overlay"></div>
            <div class="container text-center" style="max-width: 820px; margin: 0 auto; text-align: center; position: relative; z-index: 2;">
                <span class="hero-badge-tag" style="margin-bottom: 12px; padding: 5px 13px; font-size: 0.74rem;">
                    <span class="pulse"></span>
                    <span>{{ hero?.badge_text || 'Distinguished Academic Leadership' }}</span>
                </span>
                <h1 class="hero-title" style="font-size: clamp(1.85rem, 3vw, 2.5rem); margin-bottom: 10px; min-height: auto !important; line-height: 1.15;">
                    {{ hero?.title || 'Faculty & Experts on Board' }}
                </h1>
                <p class="hero-subtitle" style="font-size: 0.98rem; line-height: 1.55; margin-bottom: 12px; margin-left: auto; margin-right: auto; max-width: 720px;">
                    {{ hero?.subtitle || '"The Institute brings together internationally acclaimed writers, poets, scholars, researchers, professors, educationists, and special needs experts."' }}
                </p>
                <p style="color: #b0d8c2; font-size: 0.85rem; font-style: italic; margin-bottom: 0;">
                    {{ hero?.description || 'Bringing World-Class Authors and Research Supervisors Directly Into Your Classroom' }}
                </p>
            </div>
        </section>

        <!-- EXACT ORIGINAL ANIMATED LEADERSHIP DETAILED SECTION (Uses faculty.css) -->
        <section class="section-py" style="background: #ffffff; padding: 48px 0 60px;">
            <div class="container" style="max-width: 1100px;">
                <div
                    v-for="(profile, pi) in profiles"
                    :key="profile.anchor || pi"
                    :id="profile.anchor || ('faculty-' + pi)"
                    class="faculty-spotlight-card card-3d-interactive reveal-on-scroll"
                    style="margin-bottom: 40px; padding: 36px; transition: transform 0.22s ease, box-shadow 0.25s ease;"
                    @mousemove="handleCardTiltMove"
                    @mouseleave="handleCardTiltLeave"
                >
                    <div class="faculty-header-row" style="align-items: flex-start; gap: 28px;">
                        <div class="faculty-photo-wrap" style="width: 140px; height: 180px; border-radius: 16px;">
                            <img
                                :src="profile.image_url"
                                :alt="profile.image_alt || profile.name"
                                :loading="pi === 0 ? 'eager' : 'lazy'"
                            />
                        </div>
                        <div class="faculty-meta">
                            <h2 class="faculty-name-highlight">
                                <span>{{ profile.name }}</span>
                                <span class="faculty-verified-badge" title="Verified Distinguished Faculty">
                                    <i class="fa-solid fa-circle-check"></i>
                                </span>
                            </h2>
                            <div class="faculty-role-pill-wrap">
                                <span class="faculty-role-badge-prominent">
                                    <i
                                        :class="pi === 0 ? 'fa-solid fa-award' : 'fa-solid fa-laptop-code'"
                                        :style="{ color: pi === 0 ? '#d4af37' : '#0284c7', fontSize: '0.95rem' }"
                                    ></i>
                                    <span>{{ profile.role }}</span>
                                </span>
                            </div>
                            <p class="faculty-affiliations" style="font-size: 0.9rem; line-height: 1.65;">
                                <strong
                                    v-if="profile.position_heading"
                                    style="color: #0d233a; font-weight: 700; font-size: 0.96rem; display: block; margin-bottom: 4px;"
                                >
                                    {{ profile.position_heading }}
                                </strong>
                                {{ profile.affiliations }}
                            </p>
                        </div>
                    </div>

                    <div v-if="profile.bio" style="font-size: 0.9rem; color: var(--text-body); line-height: 1.7; margin: 20px 0;">
                        <p v-for="(para, pIdx) in bioParagraphs(profile.bio)" :key="pIdx" style="margin-bottom: 12px;">
                            {{ para }}
                        </p>
                    </div>

                    <div v-if="profile.publications?.length" class="faculty-books-box" style="padding: 20px;">
                        <div class="faculty-books-title" style="font-size: 0.85rem; margin-bottom: 12px;">
                            <span>
                                <i class="fa-solid fa-book-open me-1" style="color: var(--icrw-sage);"></i>
                                {{ profile.list_heading || 'Published Books & Literary Works:' }}
                            </span>
                        </div>
                        <ul class="faculty-books-list" style="font-size: 0.85rem; gap: 10px;">
                            <li v-for="(pub, pubIdx) in profile.publications" :key="pubIdx">
                                <span class="bullet" style="color: var(--icrw-sage); font-size: 1rem;">&#10022;</span>
                                <span>{{ pub }}</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Visiting Faculty & Scholars Panel -->
                <div
                    class="reveal-scale-up"
                    style="background: var(--bg-card-subtle, #f8faf9); border: 1px solid var(--border-subtle, #e2ece6); border-radius: 16px; padding: 32px; text-align: center;"
                >
                    <span class="section-tag">{{ visiting?.badge_text || 'Global Collaboration' }}</span>
                    <h3 style="font-family: var(--font-serif); font-size: 1.4rem; color: var(--icrw-navy); margin-bottom: 10px;">
                        {{ visiting?.title || 'Distinguished Guest Authors & Visiting Scholars' }}
                    </h3>
                    <p style="max-width: 780px; margin: 0 auto 24px; font-size: 0.88rem; color: var(--text-muted); line-height: 1.6;">
                        {{ visiting?.description || 'In addition to core leadership, ICRW collaborates with guest novelists, PEN awardees, British Council master trainers, Cambridge assessors, and journal peer-reviewers across South Asia, the UK, and North America.' }}
                    </p>
                    <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
                        <Link :href="visiting?.button_link || appLink('/#single-workshop')" class="btn btn-primary rounded-pill px-4">
                            {{ visiting?.button_text || 'Browse Workshop Offerings' }}
                        </Link>
                        <a
                            :href="visiting?.secondary_button_link || ('mailto:' + (settings.contact_email || 'icrwofficial@gmail.com'))"
                            class="btn btn-outline-dark rounded-pill px-4"
                        >
                            {{ visiting?.secondary_button_text || 'Apply as a Visiting Guest Speaker' }}
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
