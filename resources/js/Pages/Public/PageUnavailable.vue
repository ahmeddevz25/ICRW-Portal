<script setup>
import { Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useFormat } from '@/composables/useFormat';

defineProps({
    pageTitle: { type: String, default: 'Page' },
});

const { appLink } = useFormat();
</script>

<template>
    <PublicLayout :title="pageTitle + ' Temporarily Unavailable | ICRW'">
        <section class="py-5" style="min-height: 68vh; display: flex; align-items: center; background: #f8fafc;">
            <div class="auto-container text-center py-5" style="max-width: 580px;">
                <div class="mx-auto mb-4 d-flex align-items-center justify-content-center rounded-circle" style="width: 78px; height: 78px; background: rgba(9, 33, 69, 0.08); color: #092145; font-size: 32px;">
                    <i class="fa-solid fa-wrench"></i>
                </div>
                <span class="badge rounded-pill bg-warning text-dark px-3 py-1.5 mb-2">503 &bull; Temporarily Offline</span>
                <h1 class="fw-bold mb-3" style="font-family: var(--font-serif); color: #092145;">{{ pageTitle }} Is Under Maintenance</h1>
                <p class="text-muted mb-4">
                    This section of the Institute of Creative and Research Writing portal has been temporarily paused by the administration. Please check back shortly.
                </p>
                <Link :href="appLink('/')" class="btn text-white rounded-pill px-4 fw-semibold" style="background: #092145;">
                    <i class="fa-solid fa-house me-1"></i> Return to Home
                </Link>
            </div>
        </section>
    </PublicLayout>
</template>
