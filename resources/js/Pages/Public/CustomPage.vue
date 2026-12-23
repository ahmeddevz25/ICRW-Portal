<script setup>
import { Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useFormat } from '@/composables/useFormat';

defineProps({
    page: { type: Object, required: true },
    sections: { type: Array, default: () => [] },
});

const { appLink, toCleanParagraphs } = useFormat();
</script>

<template>
    <PublicLayout :title="page.title + ' | ICRW'">
        <section style="background: linear-gradient(135deg, #06162e 0%, #092145 60%, #153452 100%); padding: 90px 0 60px; color: #fff;">
            <div class="auto-container text-center">
                <nav aria-label="Breadcrumb" class="mb-3" style="font-size: 0.85rem; color: #cbd5e1;">
                    <Link :href="appLink('/')" style="color: #c5a869; text-decoration: none;">Home</Link>
                    <span class="mx-2">/</span>
                    <span>{{ page.title }}</span>
                </nav>
                <h1 style="font-family: var(--font-serif); font-size: clamp(2rem, 4vw, 3rem); font-weight: 700; color: #fff;">
                    {{ page.title }}
                </h1>
                <p v-if="page.meta_description" style="max-width: 720px; margin: 12px auto 0; color: #cbd5e1; font-size: 1rem;">
                    {{ page.meta_description }}
                </p>
            </div>
        </section>

        <section v-if="sections.length" class="py-5" style="background: #ffffff;">
            <div class="auto-container">
                <div v-for="sec in sections" :key="sec.id" class="mb-5 pb-4 border-bottom">
                    <div class="row align-items-center g-4">
                        <div :class="sec.image_url ? 'col-lg-7' : 'col-12'">
                            <span v-if="sec.badge_text" class="stream-section-badge">{{ sec.badge_text }}</span>
                            <h2 v-if="sec.title" class="mt-2 mb-2" style="font-family: var(--font-serif); color: #092145; font-weight: 700;">
                                {{ sec.title }}
                            </h2>
                            <p v-if="sec.subtitle" class="lead text-secondary fs-6">{{ sec.subtitle }}</p>
                            <div v-if="sec.description" class="text-secondary" style="line-height: 1.75;">
                                <p v-for="(para, pIdx) in toCleanParagraphs(sec.description)" :key="pIdx">{{ para }}</p>
                            </div>
                            <div v-if="sec.button_text && sec.button_link" class="mt-4">
                                <a :href="sec.button_link" class="btn text-white rounded-pill px-4 fw-semibold" style="background: #092145;">
                                    {{ sec.button_text }}
                                </a>
                            </div>
                        </div>
                        <div v-if="sec.image_url" class="col-lg-5">
                            <img :src="sec.image_url" :alt="sec.image_alt || sec.title" class="img-fluid rounded-4 shadow-sm" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-else class="py-5 text-center">
            <div class="auto-container py-5">
                <p class="text-muted">Content for this page is being curated.</p>
            </div>
        </section>
    </PublicLayout>
</template>
