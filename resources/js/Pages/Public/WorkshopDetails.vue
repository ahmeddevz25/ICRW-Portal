<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    topic: { type: Object, default: null },
    relatedTopics: { type: Array, default: () => [] },
});

const page = usePage();
const { appLink, toCleanParagraphs } = useFormat();

const settings = computed(() => page.props.siteSettings || {});
const waDigits = computed(() => String(settings.value.whatsapp_number || '923001234279').replace(/[^0-9]/g, ''));

const badgeClass = computed(() => {
    const t = props.topic?.track;
    if (t === 'academic') return 'ws-stream-badge-pill ws-badge-academic';
    if (t === 'professional') return 'ws-stream-badge-pill ws-badge-professional';
    return 'ws-stream-badge-pill';
});

const whatsappInquiryUrl = computed(() => {
    const title = props.topic?.title || 'ICRW Masterclass';
    const msg = `Hello ICRW Admissions, I would like more information about the curriculum topic: ${title}`;
    return `https://wa.me/${waDigits.value}?text=${encodeURIComponent(msg)}`;
});
</script>

<template>
    <PublicLayout :title="(topic?.title || 'Workshop Details') + ' | ICRW'">
        <template v-if="topic">
            <!-- Hero Header (No Seats Pill) -->
            <section class="ws-details-hero">
                <div class="auto-container">
                    <nav class="ws-breadcrumb" aria-label="Breadcrumb">
                        <Link :href="appLink('/')"><i class="fa-solid fa-house me-1"></i> Home</Link>
                        <span class="sep">/</span>
                        <a :href="appLink('/#academic-streams')">Academic Divisions</a>
                        <span class="sep">/</span>
                        <span style="color: #cbd5e1;">{{ topic.trackName }}</span>
                        <span class="sep">/</span>
                        <span style="color: #ffd700; font-weight: 600;">{{ topic.title }}</span>
                    </nav>

                    <div>
                        <span :class="badgeClass">
                            <i class="fa-solid fa-feather-pointed me-1"></i>
                            {{ topic.trackName }} &bull; {{ topic.type }}
                        </span>
                    </div>

                    <h1 class="ws-hero-heading">{{ topic.title }}</h1>
                    <p class="ws-hero-lead mb-0">{{ topic.lead }}</p>
                </div>
            </section>

            <!-- Content & Sidebar -->
            <section class="ws-content-section">
                <div class="auto-container">
                    <div class="row">
                        <!-- Left Column: Syllabus & Outcomes -->
                        <div class="col-lg-8">
                            <div class="ws-card-block">
                                <h2 class="ws-block-title"><i class="fa-solid fa-book-open"></i> Masterclass Executive Overview</h2>
                                <div style="color: #334155; font-size: 0.96rem; line-height: 1.75;">
                                    <p
                                        v-for="(para, pIdx) in toCleanParagraphs(topic.overview || topic.lead)"
                                        :key="pIdx"
                                        :class="{ 'mb-0': pIdx === toCleanParagraphs(topic.overview || topic.lead).length - 1 }"
                                    >
                                        {{ para }}
                                    </p>
                                </div>
                            </div>

                            <div class="ws-card-block">
                                <h2 class="ws-block-title"><i class="fa-solid fa-list-check"></i> Comprehensive Curriculum &amp; Modules</h2>
                                <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 22px;">
                                    Each module includes rigorous academic guidance, live breakdown of exemplar texts, and interactive writing prompts with direct mentor feedback.
                                </p>
                                <div v-for="(mod, mIdx) in topic.modules || []" :key="mIdx" class="ws-module-card">
                                    <div class="ws-module-head">
                                        <span class="ws-module-num">{{ mod.num || ('Module 0' + (mIdx + 1)) }}</span>
                                    </div>
                                    <h3 class="ws-module-title mb-1">{{ mod.title }}</h3>
                                    <p class="ws-module-desc">{{ mod.desc }}</p>
                                </div>
                            </div>

                            <div v-if="topic.outcomes?.length" class="ws-card-block">
                                <h2 class="ws-block-title"><i class="fa-solid fa-bullseye"></i> Key Learning Outcomes</h2>
                                <div class="ws-outcomes-grid">
                                    <div v-for="(out, oIdx) in topic.outcomes" :key="oIdx" class="ws-outcome-item">
                                        <i class="fa-solid fa-circle-check"></i>
                                        <span>{{ out }}</span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="topic.audience" class="ws-card-block">
                                <h2 class="ws-block-title"><i class="fa-solid fa-user-graduate"></i> Who Should Attend</h2>
                                <div style="color: #334155; font-size: 0.94rem; line-height: 1.7;">
                                    <p
                                        v-for="(para, aIdx) in toCleanParagraphs(topic.audience)"
                                        :key="aIdx"
                                        :class="{ 'mb-0': aIdx === toCleanParagraphs(topic.audience).length - 1 }"
                                    >
                                        {{ para }}
                                    </p>
                                </div>
                            </div>

                            <div class="ws-card-block" style="background: linear-gradient(135deg, #0d233a 0%, #15385b 100%); color: #ffffff; border: 1.5px solid rgba(212, 175, 55, 0.4);">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(212, 175, 55, 0.2); border: 1.5px solid #ffd700; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: #ffd700;">
                                        <i class="fa-solid fa-award"></i>
                                    </div>
                                    <div>
                                        <h3 style="font-family: var(--font-serif); font-size: 1.35rem; color: #ffffff; margin: 0;">Official ICRW Certificate of Completion</h3>
                                        <small style="color: #b0d8c2; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700;">Verifiable Academic Credential</small>
                                    </div>
                                </div>
                                <p style="font-size: 0.9rem; color: #cbd5e1; line-height: 1.65; margin: 0;">
                                    Upon completing this masterclass and submitting the required practical exercise, participants receive a serialized Certificate of Completion issued by the Institute of Creative and Research Writing (ICRW) bearing an institutional QR verification seal.
                                </p>
                            </div>
                        </div>

                        <!-- Right Sticky Sidebar (Info Only — WhatsApp Inquiry ONLY, No Blue Enroll Button) -->
                        <div class="col-lg-4">
                            <div class="ws-sticky-sidebar">
                                <div class="ws-sidebar-cover-wrap">
                                    <img :src="topic.coverImg" :alt="topic.title" class="ws-sidebar-cover" />
                                    <div class="ws-sidebar-cover-overlay"></div>
                                    <div class="ws-sidebar-status-tag">
                                        <i class="fa-solid fa-book-open" style="color: #ffd700; font-size: 0.78rem;"></i>
                                        <span>Curriculum Syllabus</span>
                                    </div>
                                </div>

                                <div class="ws-sidebar-body">
                                    <div class="ws-cohort-status-row">
                                        <div>
                                            <span style="font-size: 0.72rem; color: #64748b; text-transform: uppercase; font-weight: 700; letter-spacing: 0.06em; display: block;">Academic Offering</span>
                                            <span class="ws-status-val" style="font-size: 1rem;">
                                                <i class="fa-solid fa-graduation-cap text-primary"></i> ICRW Curriculum Topic
                                            </span>
                                        </div>
                                        <span class="badge rounded-pill" style="background: rgba(9, 33, 69, 0.08); color: #092145; border: 1px solid rgba(9, 33, 69, 0.2); font-size: 0.72rem; font-weight: 700; padding: 6px 11px;">Live Format</span>
                                    </div>

                                    <p style="font-size: 0.84rem; color: #475569; line-height: 1.55; margin-bottom: 14px;">
                                        This syllabus is part of ICRW's permanent academic directory for informational overview. For upcoming session schedules or inquiries, contact our admissions desk.
                                    </p>

                                    <a :href="whatsappInquiryUrl" target="_blank" class="ws-btn-whatsapp">
                                        <i class="fa-brands fa-whatsapp fs-5"></i> Inquire via WhatsApp
                                    </a>

                                    <ul class="ws-checklist">
                                        <li><i class="fa-solid fa-check"></i> <span>Live Interactive Zoom Session (No Pre-records)</span></li>
                                        <li><i class="fa-solid fa-check"></i> <span>Dedicated Q&amp;A &amp; Direct Mentor Feedback</span></li>
                                        <li><i class="fa-solid fa-check"></i> <span>Downloadable Workbook &amp; Template Matrix</span></li>
                                        <li><i class="fa-solid fa-check"></i> <span>30-Day Replay &amp; Archival Recording Access</span></li>
                                        <li><i class="fa-solid fa-check"></i> <span>Verifiable Serialized Certificate of Completion</span></li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Related Masterclasses -->
                            <div v-if="relatedTopics.length" class="ws-card-block" style="padding: 24px;">
                                <h3 style="font-family: var(--font-serif); font-size: 1.25rem; color: #0d233a; margin-bottom: 14px;">
                                    Related Masterclasses
                                </h3>
                                <Link v-for="rel in relatedTopics" :key="rel.id" :href="rel.url" class="ws-related-card">
                                    <div class="ws-related-icon bg-light text-primary border">
                                        <i class="fa-solid fa-book-open"></i>
                                    </div>
                                    <div>
                                        <div class="ws-related-title">{{ rel.title }}</div>
                                        <p class="ws-related-sub">{{ rel.type }}</p>
                                    </div>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </template>

        <section v-else class="py-5 text-center">
            <div class="auto-container py-5">
                <h2 class="fw-bold mb-2">Curriculum Topic Not Found</h2>
                <p class="text-muted mb-4">The requested syllabus topic is currently unavailable.</p>
                <Link :href="appLink('/')" class="btn btn-dark rounded-pill px-4">Return Home</Link>
            </div>
        </section>
    </PublicLayout>
</template>

<style scoped>
.ws-details-hero {
    background: linear-gradient(135deg, #091a2b 0%, #0d233a 50%, #15385b 100%);
    color: #ffffff;
    padding: 55px 0 45px;
    position: relative;
    border-bottom: 2px solid rgba(212, 175, 55, 0.35);
}
.ws-breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 0.82rem; color: #94a3b8; margin-bottom: 18px; flex-wrap: wrap; }
.ws-breadcrumb a { color: #b0d8c2; text-decoration: none; }
.ws-breadcrumb a:hover { color: #ffd700; text-decoration: underline; }
.ws-stream-badge-pill {
    display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px; border-radius: 999px;
    font-size: 0.78rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase;
    margin-bottom: 16px; background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.4); color: #34d399;
}
.ws-badge-academic { background: rgba(59, 130, 246, 0.15); border-color: rgba(59, 130, 246, 0.4); color: #60a5fa; }
.ws-badge-professional { background: rgba(245, 158, 11, 0.15); border-color: rgba(245, 158, 11, 0.4); color: #fbbf24; }
.ws-hero-heading { font-family: var(--font-serif), serif; font-size: clamp(2rem, 3.8vw, 3rem); font-weight: 700; color: #ffffff; line-height: 1.18; margin-bottom: 16px; }
.ws-hero-lead { font-size: 1.08rem; color: #cbd5e1; line-height: 1.65; max-width: 820px; margin-bottom: 24px; }
.ws-meta-bar { display: flex; flex-wrap: wrap; gap: 12px 20px; align-items: center; padding-top: 14px; border-top: 1px solid rgba(255, 255, 255, 0.12); }
.ws-meta-item { display: inline-flex; align-items: center; gap: 8px; font-size: 0.86rem; color: #f1f5f9; }
.ws-meta-item i { color: #ffd700; }
.ws-meta-tag { background: rgba(212, 175, 55, 0.18); border: 1px solid rgba(212, 175, 55, 0.4); color: #ffd700; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; }
.ws-content-section { padding: 60px 0 80px; background: #f8faf9; }
.ws-card-block { background: #ffffff; border-radius: 18px; padding: 32px; margin-bottom: 30px; border: 1px solid #e2ece6; box-shadow: 0 4px 20px rgba(13, 35, 58, 0.05); }
.ws-block-title { font-family: var(--font-serif), serif; font-size: 1.6rem; color: #0d233a; margin-bottom: 18px; display: flex; align-items: center; gap: 12px; border-bottom: 2px solid #eef3f0; padding-bottom: 12px; }
.ws-block-title i { color: var(--icrw-sage); font-size: 1.3rem; }
.ws-module-card { background: #fbfdfc; border: 1px solid #e2ece6; border-left: 4px solid var(--icrw-sage); border-radius: 12px; padding: 18px 22px; margin-bottom: 16px; }
.ws-module-num { font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #2f4f3e; background: rgba(91, 123, 104, 0.12); padding: 3px 10px; border-radius: 6px; }
.ws-module-title { font-family: var(--font-serif), serif; font-size: 1.25rem; font-weight: 700; color: #0d233a; }
.ws-module-desc { font-size: 0.92rem; color: #475569; line-height: 1.6; margin: 0; }
.ws-outcomes-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
.ws-outcome-item { display: flex; align-items: flex-start; gap: 12px; background: #f4f8f5; padding: 14px 18px; border-radius: 12px; border: 1px solid #dce8e0; font-size: 0.9rem; color: #1e293b; }
.ws-outcome-item i { color: #059669; margin-top: 3px; }
.ws-sticky-sidebar { position: sticky; top: 105px; background: #ffffff; border-radius: 20px; border: 1.5px solid rgba(212, 175, 55, 0.35); box-shadow: 0 15px 40px rgba(13, 35, 58, 0.08); overflow: hidden; margin-bottom: 30px; }
.ws-sidebar-cover-wrap { position: relative; width: 100%; height: 200px; background: #0d233a; overflow: hidden; }
.ws-sidebar-cover { width: 100%; height: 100%; object-fit: cover; opacity: 0.85; }
.ws-sidebar-cover-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(13, 35, 58, 0.1) 0%, rgba(13, 35, 58, 0.85) 100%); }
.ws-sidebar-status-tag { position: absolute; bottom: 14px; left: 18px; display: inline-flex; align-items: center; gap: 6px; background: rgba(9, 23, 39, 0.92); border: 1px solid rgba(212, 175, 55, 0.5); padding: 4px 12px; border-radius: 999px; color: #ffd700; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; }
.ws-sidebar-body { padding: 26px 24px; }
.ws-cohort-status-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #eef3f0; }
.ws-status-val { font-family: var(--font-serif), serif; font-weight: 700; color: #0d233a; display: flex; align-items: center; gap: 6px; }
.ws-btn-whatsapp { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; background: #25d366; color: #ffffff !important; font-weight: 700; font-size: 0.92rem; padding: 12px 18px; border-radius: 999px; text-decoration: none !important; margin-bottom: 20px; }
.ws-btn-whatsapp:hover { background: #1eb956; }
.ws-checklist { list-style: none; padding: 0; margin: 0; }
.ws-checklist li { display: flex; align-items: center; gap: 10px; font-size: 0.86rem; color: #334155; padding: 8px 0; border-bottom: 1px dashed #eef2f0; }
.ws-checklist li:last-child { border-bottom: none; }
.ws-checklist li i { color: #10b981; }
.ws-related-card { display: flex; gap: 14px; align-items: center; padding: 12px; border-radius: 12px; background: #fbfdfc; border: 1px solid #e2ece6; margin-bottom: 10px; text-decoration: none !important; }
.ws-related-card:hover { background: #fff; border-color: #5b7b68; }
.ws-related-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ws-related-title { font-family: var(--font-serif), serif; font-size: 1rem; font-weight: 700; color: #0d233a; }
.ws-related-sub { font-size: 0.74rem; color: #64748b; margin: 0; }
</style>
