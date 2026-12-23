<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    groupedSettings: { type: Object, required: true },
});

const { appLink } = useFormat();

const groupKeys = computed(() => Object.keys(props.groupedSettings));
const activeGroup = ref(groupKeys.value[0] || 'general');
const saving = ref(false);

const values = ref({});
const files = ref({});
const previews = ref({});

Object.values(props.groupedSettings).forEach((items) => {
    items.forEach((item) => {
        values.value[item.key] = item.value ?? '';
        if (item.image_url) {
            previews.value[item.key] = item.image_url;
        }
    });
});

function onFileSelect(key, e) {
    const file = e.target.files?.[0];
    if (!file) return;
    files.value[key] = file;
    previews.value[key] = URL.createObjectURL(file);
}

function submitSettings() {
    saving.value = true;
    const fd = new FormData();
    Object.entries(values.value).forEach(([k, v]) => fd.append(`settings[${k}]`, v ?? ''));
    Object.entries(files.value).forEach(([k, f]) => {
        if (f) fd.append(`setting_files[${k}]`, f);
    });

    router.post(appLink('/admin/cms/settings'), fd, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            saving.value = false;
        },
    });
}
</script>

<template>
    <AdminLayout title="Site Settings & Global SEO">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold text-dark mb-1">Site Settings &amp; Global SEO</h4>
                <small class="text-muted">Manage institutional branding, contact details, payment accounts, and search engine settings</small>
            </div>
        </div>

        <form @submit.prevent="submitSettings">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom pt-3 pb-0 px-4">
                    <ul class="nav nav-tabs border-bottom-0">
                        <li v-for="g in groupKeys" :key="g" class="nav-item">
                            <button
                                type="button"
                                class="nav-link text-capitalize fw-semibold"
                                :class="{ active: activeGroup === g }"
                                @click="activeGroup = g"
                            >
                                {{ g }}
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="card-body p-4">
                    <div v-for="(items, g) in groupedSettings" :key="g" v-show="activeGroup === g" class="row g-3">
                        <div v-for="item in items" :key="item.key" :class="item.type === 'textarea' ? 'col-12' : 'col-md-6'">
                            <label class="form-label small fw-semibold text-dark">{{ item.label }}</label>
                            <textarea
                                v-if="item.type === 'textarea'"
                                v-model="values[item.key]"
                                class="form-control"
                                rows="3"
                            ></textarea>
                            <div v-else-if="item.type === 'image'" class="d-flex align-items-center gap-3">
                                <img v-if="previews[item.key]" :src="previews[item.key]" alt="" class="rounded border p-1 bg-light" style="height: 48px; width: 48px; object-fit: contain;" />
                                <input type="file" class="form-control form-control-sm" accept="image/*" @change="onFileSelect(item.key, $event)" />
                            </div>
                            <input
                                v-else
                                v-model="values[item.key]"
                                :type="item.type === 'email' ? 'email' : item.type === 'url' ? 'url' : 'text'"
                                class="form-control"
                            />
                            <small class="text-muted font-monospace" style="font-size: 11px;">{{ item.key }}</small>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-light border-top px-4 py-3 d-flex justify-content-end rounded-bottom-4">
                    <button type="submit" class="btn btn-primary fw-bold px-4" :disabled="saving">
                        <i class="bx bx-save me-1"></i> {{ saving ? 'Saving Settings...' : 'Save Site Settings' }}
                    </button>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>
