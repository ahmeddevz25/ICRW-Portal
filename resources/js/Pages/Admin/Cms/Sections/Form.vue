<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useToast } from '@/composables/useToast';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    page: { type: Object, required: true },
    section: { type: Object, required: true },
    sectionTypes: { type: Object, required: true },
    isEdit: { type: Boolean, default: false },
    masterFacultyProfiles: { type: Array, default: () => [] },
    facultyProfilesManageUrl: { type: String, default: null },
    liveWorkshops: { type: Array, default: () => [] },
    academicStreams: { type: Array, default: () => [] },
});

const inertiaPage = usePage();
const toast = useToast();
const { cmsImage, formatPkr, appLink } = useFormat();

const rawData = props.section.data || {};

// Initialize unified checkbox selections
const initialCheckedFaculty = (() => {
    if (Array.isArray(rawData.selected_faculty_anchors)) return [...rawData.selected_faculty_anchors];
    if (Array.isArray(rawData.members) && rawData.members.length) {
        return rawData.members.map((m) => m.anchor).filter(Boolean);
    }
    return props.masterFacultyProfiles.map((p) => p.anchor);
})();

const initialFeaturedWorkshops = props.liveWorkshops.filter((w) => w.is_featured).map((w) => w.id);

const form = ref({
    name: props.section.name || '',
    section_key: props.section.section_key || '',
    section_type: props.section.section_type || 'custom_content',
    badge_text: props.section.badge_text || '',
    title: props.section.title || '',
    subtitle: props.section.subtitle || '',
    description: props.section.description || '',
    image_alt: props.section.image_alt || '',
    button_text: props.section.button_text || '',
    button_link: props.section.button_link || '',
    secondary_button_text: props.section.secondary_button_text || '',
    secondary_button_link: props.section.secondary_button_link || '',
    sort_order: props.section.sort_order ?? 1,
    is_active: props.section.is_active !== false,
    remove_image: false,
});

const mainImageFile = ref(null);
const mainImagePreview = ref(props.section.image_url || null);
const saving = ref(false);

// Dynamic block states
const heroData = ref({
    highlight_phrase: rawData.highlight_phrase || '',
    founder_anchor: rawData.founder_anchor || 'custom',
    founder_name: rawData.founder_name || '',
    founder_role: rawData.founder_role || '',
    award_badge: rawData.award_badge || 'Winner',
    award_title: rawData.award_title || '',
    award_subtitle: rawData.award_subtitle || '',
});

const streamItems = ref((rawData.items || []).map((i) => ({ ...i, _file: null })));
const aboutFeatures = ref((rawData.features || []).map((f) => ({ ...f })));
const selectedFacultyAnchors = ref(initialCheckedFaculty);
const selectedWorkshopIds = ref(initialFeaturedWorkshops);

const facultyProfiles = ref(
    (rawData.profiles || []).map((p) => ({
        anchor: p.anchor || '',
        name: p.name || '',
        role: p.role || '',
        position_heading: p.position_heading || '',
        affiliations: p.affiliations || '',
        bio: p.bio || '',
        quote: p.quote || '',
        highlights_text: Array.isArray(p.highlights) ? p.highlights.join(', ') : '',
        list_heading: p.list_heading || 'Published Works & Credentials:',
        publications_text: Array.isArray(p.publications) ? p.publications.join('\n') : '',
        existing_image: p.image || '',
        image_alt: p.image_alt || '',
        _file: null,
    }))
);

const certData = ref({
    input_label: rawData.input_label || 'Enter Certificate Verification ID:',
    placeholder: rawData.placeholder || 'e.g. ICRW-2026-CW01',
    sample_codes_text: Array.isArray(rawData.sample_codes) ? rawData.sample_codes.join(', ') : '',
    image_caption: rawData.image_caption || '',
});

const portalData = ref({
    portal_features: (rawData.portal_features || []).map((f) => ({ ...f })),
    elibrary_badge: rawData.elibrary_badge || '',
    elibrary_title: rawData.elibrary_title || '',
    elibrary_button: rawData.elibrary_button || '',
    elibrary_description: rawData.elibrary_description || '',
    elibrary_items: (rawData.elibrary_items || []).map((e) => ({ ...e })),
});

const customItems = ref((rawData.custom_items || []).map((c) => ({ ...c })));

function onMainImageChange(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    mainImageFile.value = file;
    mainImagePreview.value = URL.createObjectURL(file);
}

function onHeroFacultyChange() {
    if (heroData.value.founder_anchor && heroData.value.founder_anchor !== 'custom') {
        const p = props.masterFacultyProfiles.find((m) => m.anchor === heroData.value.founder_anchor);
        if (p) {
            heroData.value.founder_name = p.name || '';
            heroData.value.founder_role = p.role || '';
        }
    }
}

function onStreamSelect(item) {
    const found = props.academicStreams.find((s) => s.slug === item.key);
    if (found && !item.title) item.title = found.name;
    if (item.key) {
        item.icon_class = `stream-icon-${item.key}`;
        item.pill_class = `stream-pill-${item.key}`;
    }
}

function addFacultyProfile() {
    facultyProfiles.value.push({
        anchor: '',
        name: '',
        role: '',
        position_heading: '',
        affiliations: '',
        bio: '',
        quote: '',
        highlights_text: '',
        list_heading: 'Published Books & Credentials:',
        publications_text: '',
        existing_image: '',
        image_alt: '',
        _file: null,
    });
}

function appendFormValue(fd, key, val) {
    if (val === undefined || val === null) return;
    if (typeof val === 'boolean') {
        fd.append(key, val ? '1' : '0');
    } else {
        fd.append(key, String(val));
    }
}

function submitSection() {
    saving.value = true;
    const fd = new FormData();
    Object.entries(form.value).forEach(([k, v]) => appendFormValue(fd, k, v));
    if (mainImageFile.value) fd.append('image_file', mainImageFile.value);
    if (props.isEdit) fd.append('_method', 'PUT');

    const t = form.value.section_type;
    if (t === 'hero') {
        Object.entries(heroData.value).forEach(([k, v]) => appendFormValue(fd, `data[${k}]`, v));
    } else if (t === 'academic_streams') {
        streamItems.value.forEach((item, i) => {
            ['key', 'title', 'icon', 'icon_class', 'pill_class', 'image_alt'].forEach((f) => appendFormValue(fd, `data[items][${i}][${f}]`, item[f] || ''));
            appendFormValue(fd, `data[items][${i}][existing_image]`, item.image || '');
            if (item._file) fd.append(`data_files[items][${i}][image]`, item._file);
        });
    } else if (t === 'about') {
        aboutFeatures.value.forEach((f, i) => {
            ['title', 'desc', 'icon', 'icon_class'].forEach((k) => appendFormValue(fd, `data[features][${i}][${k}]`, f[k] || ''));
        });
    } else if (t === 'workshop_spotlight') {
        fd.append('data[selection_mode]', 'workshops');
        selectedWorkshopIds.value.forEach((id) => fd.append('data[featured_workshop_ids][]', String(id)));
    } else if (t === 'faculty_showcase') {
        fd.append('data[selection_mode]', 'directory');
        selectedFacultyAnchors.value.forEach((a) => fd.append('data[selected_faculty_anchors][]', a));
    } else if (t === 'faculty_profiles') {
        facultyProfiles.value.forEach((p, i) => {
            ['anchor', 'name', 'role', 'position_heading', 'affiliations', 'bio', 'quote', 'highlights_text', 'list_heading', 'publications_text', 'existing_image', 'image_alt'].forEach((k) =>
                appendFormValue(fd, `data[profiles][${i}][${k}]`, p[k] || '')
            );
            if (p._file) fd.append(`data_files[profiles][${i}][image]`, p._file);
        });
    } else if (t === 'certification') {
        Object.entries(certData.value).forEach(([k, v]) => appendFormValue(fd, `data[${k}]`, v));
    } else if (t === 'portal_elibrary') {
        portalData.value.portal_features.forEach((pf, i) => {
            ['title', 'desc', 'icon'].forEach((k) => appendFormValue(fd, `data[portal_features][${i}][${k}]`, pf[k] || ''));
        });
        ['elibrary_badge', 'elibrary_title', 'elibrary_button', 'elibrary_description'].forEach((k) =>
            appendFormValue(fd, `data[${k}]`, portalData.value[k] || '')
        );
        portalData.value.elibrary_items.forEach((el, i) => {
            ['title', 'type', 'size'].forEach((k) => appendFormValue(fd, `data[elibrary_items][${i}][${k}]`, el[k] || ''));
        });
    } else {
        customItems.value.forEach((ci, i) => {
            ['title', 'body', 'icon'].forEach((k) => appendFormValue(fd, `data[custom_items][${i}][${k}]`, ci[k] || ''));
        });
    }

    const url = props.isEdit
        ? appLink(`/admin/cms/pages/${props.page.id}/sections/${props.section.id}`)
        : appLink(`/admin/cms/pages/${props.page.id}/sections`);

    router.post(url, fd, {
        forceFormData: true,
        onError: (errors) => {
            const first = Object.values(errors)[0];
            if (first) toast.error(first);
        },
        onFinish: () => {
            saving.value = false;
        },
    });
}
</script>

<template>
    <AdminLayout :title="`${isEdit ? 'Edit' : 'Add'} Section — ${page.title}`">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <div class="small text-muted mb-1">
                    <Link :href="appLink('/admin/cms/pages')" class="text-decoration-none">CMS Pages</Link>
                    &nbsp;/&nbsp;
                    <Link :href="appLink(`/admin/cms/pages/${page.id}/sections`)" class="text-decoration-none">{{ page.title }}</Link>
                    &nbsp;/&nbsp; {{ isEdit ? 'Edit Section' : 'Add Section' }}
                </div>
                <h4 class="fw-bold text-dark mb-0">{{ isEdit ? `Edit Section: ${section.name}` : 'Create Section' }}</h4>
            </div>
            <Link :href="appLink(`/admin/cms/pages/${page.id}/sections`)" class="btn btn-sm btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i> Back to Sections
            </Link>
        </div>

        <form @submit.prevent="submitSection">
            <div class="row g-4">
                <!-- Left Main Column -->
                <div class="col-lg-8">
                    <!-- Section Content & Headings -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-light border-bottom py-3">
                            <h6 class="fw-bold text-dark mb-0">Section Content &amp; Headings</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold">Badge / Eyebrow Label</label>
                                    <input v-model="form.badge_text" type="text" class="form-control" />
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label small fw-semibold">Main Section Heading</label>
                                    <input v-model="form.title" type="text" class="form-control" />
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Subtitle / Lead Paragraph</label>
                                    <textarea v-model="form.subtitle" class="form-control" rows="2"></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Full Description / Body Content</label>
                                    <textarea v-model="form.description" class="form-control" rows="4"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Primary Button Text</label>
                                    <input v-model="form.button_text" type="text" class="form-control" />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Primary Button Link</label>
                                    <input v-model="form.button_link" type="text" class="form-control" />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Secondary Button Text</label>
                                    <input v-model="form.secondary_button_text" type="text" class="form-control" />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Secondary Button Link</label>
                                    <input v-model="form.secondary_button_link" type="text" class="form-control" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section-Specific Dynamic Blocks -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-light border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold text-dark mb-0">Section-Specific Dynamic Blocks</h6>
                            <span class="badge bg-label-primary">{{ sectionTypes[form.section_type]?.label || form.section_type }}</span>
                        </div>
                        <div class="card-body p-4">
                            <!-- HERO -->
                            <div v-if="form.section_type === 'hero'" class="row g-3">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Highlighted Phrase (Gold Typewriter)</label>
                                    <input v-model="heroData.highlight_phrase" type="text" class="form-control" />
                                </div>
                                <div class="col-12">
                                    <div class="p-3 rounded-3 bg-light border">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <label class="form-label small fw-bold mb-0">Spotlight Faculty Member (Synced from Faculty Directory)</label>
                                            <Link v-if="facultyProfilesManageUrl" :href="facultyProfilesManageUrl" class="btn btn-xs btn-outline-primary">Manage Faculty</Link>
                                        </div>
                                        <select v-model="heroData.founder_anchor" class="form-select form-select-sm" @change="onHeroFacultyChange">
                                            <option value="custom">-- Custom / Manual Entry --</option>
                                            <option v-for="fp in masterFacultyProfiles" :key="fp.anchor" :value="fp.anchor">
                                                {{ fp.name }} — {{ fp.role || 'Faculty' }}
                                            </option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Floating Founder Card — Name</label>
                                    <input v-model="heroData.founder_name" type="text" class="form-control" />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Floating Founder Card — Role</label>
                                    <input v-model="heroData.founder_role" type="text" class="form-control" />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Award Badge</label>
                                    <input v-model="heroData.award_badge" type="text" class="form-control" />
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label small fw-semibold">Award Title</label>
                                    <input v-model="heroData.award_title" type="text" class="form-control" />
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Award Subtitle</label>
                                    <input v-model="heroData.award_subtitle" type="text" class="form-control" />
                                </div>
                            </div>

                            <!-- ACADEMIC STREAMS -->
                            <div v-else-if="form.section_type === 'academic_streams'">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <small class="text-muted">Link each stream circle to an official Academic Stream.</small>
                                    <button type="button" class="btn btn-sm btn-outline-primary" @click="streamItems.push({ key: '', title: '', icon: 'fa-solid fa-feather-pointed', image: '', image_alt: '', _file: null })">
                                        <i class="bx bx-plus"></i> Add Stream
                                    </button>
                                </div>
                                <div v-for="(st, i) in streamItems" :key="i" class="p-3 border rounded-3 bg-light mb-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <strong class="small text-primary">Stream #{{ i + 1 }}</strong>
                                        <button type="button" class="btn btn-xs btn-link text-danger p-0" @click="streamItems.splice(i, 1)">Remove</button>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <select v-model="st.key" class="form-select form-select-sm" @change="onStreamSelect(st)">
                                                <option value="">-- Select Stream --</option>
                                                <option v-for="a in academicStreams" :key="a.slug" :value="a.slug">{{ a.name }} ({{ a.slug }})</option>
                                            </select>
                                        </div>
                                        <div class="col-md-8"><input v-model="st.title" type="text" class="form-control form-control-sm" placeholder="Stream Display Title" /></div>
                                        <div class="col-md-4"><input v-model="st.icon" type="text" class="form-control form-control-sm" placeholder="FA Icon" /></div>
                                        <div class="col-md-4"><input type="file" class="form-control form-control-sm" accept="image/*" @change="st._file = $event.target.files[0]" /></div>
                                        <div class="col-md-4"><input v-model="st.image_alt" type="text" class="form-control form-control-sm" placeholder="Image Alt (SEO)" /></div>
                                    </div>
                                </div>
                            </div>

                            <!-- ABOUT -->
                            <div v-else-if="form.section_type === 'about'">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <small class="text-muted">Feature highlight cards beneath the About paragraph.</small>
                                    <button type="button" class="btn btn-sm btn-outline-primary" @click="aboutFeatures.push({ title: '', desc: '', icon: 'fa-solid fa-comments', icon_class: 'icon-critique' })">
                                        <i class="bx bx-plus"></i> Add Feature
                                    </button>
                                </div>
                                <div v-for="(f, i) in aboutFeatures" :key="i" class="row g-2 p-2 border rounded bg-light mb-2 align-items-center">
                                    <div class="col-md-4"><input v-model="f.title" type="text" class="form-control form-control-sm" placeholder="Title" /></div>
                                    <div class="col-md-4"><input v-model="f.desc" type="text" class="form-control form-control-sm" placeholder="Description" /></div>
                                    <div class="col-md-3"><input v-model="f.icon" type="text" class="form-control form-control-sm" placeholder="FA Icon" /></div>
                                    <div class="col-md-1 text-end"><button type="button" class="btn btn-xs btn-link text-danger" @click="aboutFeatures.splice(i, 1)"><i class="bx bx-trash"></i></button></div>
                                </div>
                            </div>

                            <!-- WORKSHOP SPOTLIGHT CHECKBOX PICKER -->
                            <div v-else-if="form.section_type === 'workshop_spotlight'">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 p-3 rounded-3 bg-light border">
                                    <div>
                                        <div class="fw-bold small text-dark">Select Live Workshops to Feature on Home Spotlight</div>
                                        <small class="text-muted">All details sync automatically from Live Workshops (Zoom).</small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-label-primary">{{ selectedWorkshopIds.length }} of {{ liveWorkshops.length }} Featured</span>
                                        <button type="button" class="btn btn-xs btn-outline-primary" @click="selectedWorkshopIds = liveWorkshops.map((w) => w.id)">Select All</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary" @click="selectedWorkshopIds = []">Clear</button>
                                        <Link :href="appLink('/admin/workshops')" class="btn btn-xs btn-primary">Manage Workshops</Link>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div v-for="lw in liveWorkshops" :key="lw.id" class="col-md-6">
                                        <label class="pick-card" :class="{ selected: selectedWorkshopIds.includes(lw.id) }">
                                            <input v-model="selectedWorkshopIds" type="checkbox" class="form-check-input pick-card-check" :value="lw.id" />
                                            <div class="pick-card-body">
                                                <div class="d-flex flex-wrap gap-1 mb-1">
                                                    <span class="badge bg-label-primary" style="font-size: 10px;">{{ lw.category_name }}</span>
                                                    <span class="badge bg-label-secondary font-monospace" style="font-size: 10px;">{{ lw.code }}</span>
                                                </div>
                                                <div class="fw-bold text-dark small text-truncate" :title="lw.title">{{ lw.title }}</div>
                                                <div class="text-muted text-truncate" style="font-size: 11.5px;">{{ lw.instructor_name }} &bull; {{ lw.schedule_time }}</div>
                                                <div class="text-success fw-semibold" style="font-size: 11.5px;">{{ formatPkr(lw.fee) }} &bull; {{ lw.enrolled_count }} Enrolled</div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- FACULTY SHOWCASE CHECKBOX PICKER -->
                            <div v-else-if="form.section_type === 'faculty_showcase'">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 p-3 rounded-3 bg-light border">
                                    <div>
                                        <div class="fw-bold small text-dark">Select Faculty Members to Display on Home Page</div>
                                        <small class="text-muted">All profiles sync live from the Faculty &amp; Leadership directory.</small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-label-primary">{{ selectedFacultyAnchors.length }} of {{ masterFacultyProfiles.length }} Selected</span>
                                        <button type="button" class="btn btn-xs btn-outline-primary" @click="selectedFacultyAnchors = masterFacultyProfiles.map((p) => p.anchor)">Select All</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary" @click="selectedFacultyAnchors = []">Clear</button>
                                        <Link v-if="facultyProfilesManageUrl" :href="facultyProfilesManageUrl" class="btn btn-xs btn-primary">Manage Faculty</Link>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div v-for="fp in masterFacultyProfiles" :key="fp.anchor" class="col-md-6">
                                        <label class="pick-card" :class="{ selected: selectedFacultyAnchors.includes(fp.anchor) }">
                                            <input v-model="selectedFacultyAnchors" type="checkbox" class="form-check-input pick-card-check" :value="fp.anchor" />
                                            <img :src="cmsImage(fp.image, 'index/assets/faculty_syrrina.jpg')" alt="" class="rounded-3 border pick-card-avatar" />
                                            <div class="pick-card-body">
                                                <div class="fw-bold text-dark small text-truncate" :title="fp.name">{{ fp.name }}</div>
                                                <div class="text-primary small text-truncate" style="font-size: 11.5px;" :title="fp.role">{{ fp.role }}</div>
                                                <div class="text-muted text-truncate" style="font-size: 11px;" :title="fp.position_heading">{{ fp.position_heading }}</div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- FACULTY DETAILED PROFILES (MASTER DIRECTORY) -->
                            <div v-else-if="form.section_type === 'faculty_profiles'">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <small class="text-muted">Master Faculty Directory — automatically populates Home checkboxes &amp; Workshop Speaker dropdown.</small>
                                    <button type="button" class="btn btn-sm btn-primary" @click="addFacultyProfile">
                                        <i class="bx bx-plus"></i> Add Full Profile
                                    </button>
                                </div>
                                <div v-for="(p, i) in facultyProfiles" :key="i" class="p-3 border rounded-3 bg-light mb-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <strong class="small text-primary">Profile #{{ i + 1 }}</strong>
                                        <button type="button" class="btn btn-xs btn-link text-danger p-0" @click="facultyProfiles.splice(i, 1)">Remove</button>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-5"><input v-model="p.name" type="text" class="form-control form-control-sm" placeholder="Full Name" /></div>
                                        <div class="col-md-4"><input v-model="p.role" type="text" class="form-control form-control-sm" placeholder="Role Badge" /></div>
                                        <div class="col-md-3"><input v-model="p.anchor" type="text" class="form-control form-control-sm font-monospace" placeholder="anchor-id" /></div>
                                        <div class="col-md-6"><input v-model="p.position_heading" type="text" class="form-control form-control-sm" placeholder="Position Heading" /></div>
                                        <div class="col-md-3"><input type="file" class="form-control form-control-sm" accept="image/*" @change="p._file = $event.target.files[0]" /></div>
                                        <div class="col-md-3"><input v-model="p.image_alt" type="text" class="form-control form-control-sm" placeholder="Photo Alt" /></div>
                                        <div class="col-12"><textarea v-model="p.affiliations" class="form-control form-control-sm" rows="2" placeholder="Affiliations Line"></textarea></div>
                                        <div class="col-12"><textarea v-model="p.bio" class="form-control form-control-sm" rows="3" placeholder="Biography"></textarea></div>
                                        <div class="col-md-7"><input v-model="p.quote" type="text" class="form-control form-control-sm" placeholder="Home Card Quote / Statement (Optional)" /></div>
                                        <div class="col-md-5"><input v-model="p.highlights_text" type="text" class="form-control form-control-sm" placeholder="Home Highlights (comma separated)" /></div>
                                        <div class="col-12"><input v-model="p.list_heading" type="text" class="form-control form-control-sm" placeholder="Publications Heading" /></div>
                                        <div class="col-12"><textarea v-model="p.publications_text" class="form-control form-control-sm" rows="3" placeholder="One publication or credential per line"></textarea></div>
                                    </div>
                                </div>
                            </div>

                            <!-- CERTIFICATION -->
                            <div v-else-if="form.section_type === 'certification'" class="row g-3">
                                <div class="col-md-6"><label class="form-label small fw-semibold">Input Label</label><input v-model="certData.input_label" type="text" class="form-control" /></div>
                                <div class="col-md-6"><label class="form-label small fw-semibold">Placeholder</label><input v-model="certData.placeholder" type="text" class="form-control" /></div>
                                <div class="col-md-6"><label class="form-label small fw-semibold">Sample Codes (comma separated)</label><input v-model="certData.sample_codes_text" type="text" class="form-control" /></div>
                                <div class="col-md-6"><label class="form-label small fw-semibold">Specimen Caption</label><input v-model="certData.image_caption" type="text" class="form-control" /></div>
                            </div>

                            <!-- PORTAL & E-LIBRARY -->
                            <div v-else-if="form.section_type === 'portal_elibrary'">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="small text-primary">E-Library Downloadable Resources</strong>
                                    <button type="button" class="btn btn-xs btn-outline-primary" @click="portalData.elibrary_items.push({ title: '', type: 'PDF Guide', size: '1.0 MB' })">+ Add Resource</button>
                                </div>
                                <div v-for="(el, i) in portalData.elibrary_items" :key="i" class="row g-2 p-2 border rounded bg-light mb-2 align-items-center">
                                    <div class="col-md-6"><input v-model="el.title" type="text" class="form-control form-control-sm" placeholder="Resource Title" /></div>
                                    <div class="col-md-3"><input v-model="el.type" type="text" class="form-control form-control-sm" placeholder="Type" /></div>
                                    <div class="col-md-2"><input v-model="el.size" type="text" class="form-control form-control-sm" placeholder="Size" /></div>
                                    <div class="col-md-1 text-end"><button type="button" class="btn btn-xs btn-link text-danger" @click="portalData.elibrary_items.splice(i, 1)"><i class="bx bx-trash"></i></button></div>
                                </div>
                            </div>

                            <!-- CUSTOM / SIMPLE -->
                            <div v-else>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <small class="text-muted">Optional repeatable cards for this section.</small>
                                    <button type="button" class="btn btn-xs btn-outline-primary" @click="customItems.push({ title: '', body: '', icon: 'fa-solid fa-star' })">+ Add Item</button>
                                </div>
                                <div v-for="(ci, i) in customItems" :key="i" class="row g-2 p-2 border rounded bg-light mb-2 align-items-center">
                                    <div class="col-md-4"><input v-model="ci.title" type="text" class="form-control form-control-sm" placeholder="Title" /></div>
                                    <div class="col-md-5"><input v-model="ci.body" type="text" class="form-control form-control-sm" placeholder="Description" /></div>
                                    <div class="col-md-2"><input v-model="ci.icon" type="text" class="form-control form-control-sm" placeholder="FA Icon" /></div>
                                    <div class="col-md-1 text-end"><button type="button" class="btn btn-xs btn-link text-danger" @click="customItems.splice(i, 1)"><i class="bx bx-trash"></i></button></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Sidebar Column -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-light border-bottom py-3">
                            <h6 class="fw-bold text-dark mb-0">Section Identification</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Section Name <span class="text-danger">*</span></label>
                                <input v-model="form.name" type="text" class="form-control" required />
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Unique Section Key <span class="text-danger">*</span></label>
                                <input v-model="form.section_key" type="text" class="form-control font-monospace" required />
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Section Type <span class="text-danger">*</span></label>
                                <select v-model="form.section_type" class="form-select" required>
                                    <option v-for="(meta, key) in sectionTypes" :key="key" :value="key">{{ meta.label }}</option>
                                </select>
                            </div>
                            <div class="row g-2 align-items-center">
                                <div class="col-5">
                                    <label class="form-label small fw-semibold">Sort Order</label>
                                    <input v-model.number="form.sort_order" type="number" min="0" class="form-control" />
                                </div>
                                <div class="col-7 pt-3">
                                    <div class="form-check form-switch">
                                        <input id="vueSecActive" v-model="form.is_active" class="form-check-input" type="checkbox" />
                                        <label class="form-check-label small fw-semibold" for="vueSecActive">Visible on Site</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-light border-bottom py-3">
                            <h6 class="fw-bold text-dark mb-0">Section Image &amp; SEO Alt</h6>
                        </div>
                        <div class="card-body p-4">
                            <div v-if="mainImagePreview" class="mb-3 text-center p-2 border rounded bg-light">
                                <img :src="mainImagePreview" alt="" class="img-fluid rounded" style="max-height: 160px; object-fit: cover;" />
                                <div class="form-check mt-2 text-start">
                                    <input id="vueRemImg" v-model="form.remove_image" class="form-check-input" type="checkbox" />
                                    <label class="form-check-label small text-danger" for="vueRemImg">Remove image</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Upload Image</label>
                                <input type="file" class="form-control" accept="image/*" @change="onMainImageChange" />
                            </div>
                            <div>
                                <label class="form-label small fw-semibold">Image Alt Text (SEO)</label>
                                <input v-model="form.image_alt" type="text" class="form-control" />
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary fw-bold py-2.5" :disabled="saving">
                            <i class="bx bx-save me-1"></i> {{ saving ? 'Saving Changes...' : 'Save Section Changes' }}
                        </button>
                        <Link :href="appLink(`/admin/cms/pages/${page.id}/sections`)" class="btn btn-outline-secondary">Cancel</Link>
                    </div>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>

<style scoped>
.pick-card {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    width: 100%;
    max-width: 100%;
    overflow: hidden;
    padding: 12px 14px;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
    cursor: pointer;
    height: 100%;
    transition: all 0.16s ease;
}
.pick-card:hover {
    border-color: #94a3b8;
    background: #f8fafc;
}
.pick-card.selected {
    border-color: #092145;
    background: #f0f7ff;
    box-shadow: 0 4px 12px rgba(9, 33, 69, 0.08);
}
.pick-card-check {
    flex-shrink: 0 !important;
    width: 18px !important;
    height: 18px !important;
    min-width: 18px !important;
    margin-top: 2px;
    cursor: pointer;
}
.pick-card-avatar {
    width: 48px;
    height: 56px;
    object-fit: cover;
    flex-shrink: 0;
}
.pick-card-body {
    flex: 1 1 0%;
    min-width: 0;
    overflow: hidden;
}
</style>
