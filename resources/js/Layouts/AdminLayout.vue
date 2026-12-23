<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useToast';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    title: { type: String, default: 'Dashboard' },
});

const page = usePage();
const { user, can, canAny } = useAuth();
const toast = useToast();
const { assetUrl, appLink } = useFormat();

const isCollapsed = ref(false);
const mobileOpen = ref(false);
const profileDropdownOpen = ref(false);
const clearingCache = ref(false);
const pendingCount = ref(page.props.nav?.pendingRegistrationsCount ?? 0);

const currentPath = computed(() => page.props.currentPath || window.location.pathname);
const todayVisitors = computed(() => page.props.nav?.todayVisitorsCount ?? 0);
const userInitials = computed(() => (user.value?.name || 'AD').substring(0, 2).toUpperCase());

function isActive(prefixes) {
    const path = currentPath.value.replace(/^\/demo/, '') || '/';
    const list = Array.isArray(prefixes) ? prefixes : [prefixes];
    return list.some((p) => path === p || path.startsWith(p + '/'));
}

function toggleSidebar() {
    isCollapsed.value = !isCollapsed.value;
    document.documentElement.classList.toggle('layout-menu-collapsed', isCollapsed.value);
    try {
        localStorage.setItem('icrw_sidebar_collapsed', isCollapsed.value ? 'true' : 'false');
    } catch (e) {}
}

function toggleMobile() {
    mobileOpen.value = !mobileOpen.value;
    document.documentElement.classList.toggle('layout-menu-expanded', mobileOpen.value);
}

function closeMobile() {
    mobileOpen.value = false;
    document.documentElement.classList.remove('layout-menu-expanded');
}

function handleLogout() {
    router.post(appLink('/logout'));
}

async function handleClearCache() {
    if (clearingCache.value) return;
    clearingCache.value = true;
    profileDropdownOpen.value = false;
    try {
        const res = await fetch(appLink('/clear-cache'), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json();
        if (res.ok && data.success) {
            toast.success(data.message || 'System cache cleared successfully!');
        } else {
            toast.error(data.message || 'Failed to clear cache.');
        }
    } catch (e) {
        toast.error('Failed to clear cache.');
    } finally {
        clearingCache.value = false;
    }
}

// Live New Registration Polling (every 25s)
let pollTimer = null;
let lastKnownRegId = 0;

async function pollRegistrations() {
    if (!can('registrations.view')) return;
    try {
        const res = await fetch(appLink(`/admin/registrations/live-poll?last_id=${lastKnownRegId}`), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) return;
        const data = await res.json();
        if (typeof data.pending_count === 'number') {
            pendingCount.value = data.pending_count;
        }
        if (lastKnownRegId > 0 && Array.isArray(data.new_registrations) && data.new_registrations.length > 0) {
            data.new_registrations.forEach((reg) => {
                toast.info(
                    `${reg.student_name} enrolled in ${reg.workshop_title || 'a workshop'} (${reg.registration_code}).`,
                    'New Workshop Registration'
                );
            });
        }
        if (data.latest_id) {
            lastKnownRegId = Math.max(lastKnownRegId, Number(data.latest_id));
        }
    } catch (e) {}
}

// Idle Auto-Logout Timer
let idleTimer = null;
const idleEvents = ['mousemove', 'keydown', 'click', 'scroll'];

function resetIdleTimer() {
    clearTimeout(idleTimer);
    const minutes = Number(page.props.siteSettings?.admin_idle_timeout_minutes || 15);
    idleTimer = setTimeout(() => {
        router.post(appLink('/logout'), { reason: 'idle' });
    }, minutes * 60 * 1000);
}

function handleOutsideClick(e) {
    if (!e.target.closest('.icrw-profile-dropdown-wrap')) {
        profileDropdownOpen.value = false;
    }
}

onMounted(() => {
    try {
        isCollapsed.value = window.innerWidth >= 1200 && localStorage.getItem('icrw_sidebar_collapsed') === 'true';
        document.documentElement.classList.toggle('layout-menu-collapsed', isCollapsed.value);
    } catch (e) {}

    pollRegistrations();
    pollTimer = setInterval(pollRegistrations, 25000);

    idleEvents.forEach((ev) => window.addEventListener(ev, resetIdleTimer, { passive: true }));
    document.addEventListener('click', handleOutsideClick);
    resetIdleTimer();
});

onUnmounted(() => {
    clearInterval(pollTimer);
    clearTimeout(idleTimer);
    idleEvents.forEach((ev) => window.removeEventListener(ev, resetIdleTimer));
    document.removeEventListener('click', handleOutsideClick);
});
</script>

<template>
    <Head :title="title" />

    <!-- EXACT ORIGINAL TOP NAVBAR (Direct child — breakzone-luxury-theme.css applies margin-left: 260px / 76px) -->
    <nav class="layout-navbar navbar navbar-expand-xl align-items-center" id="layout-navbar">
        <div class="d-flex align-items-center justify-content-between w-100">
            <!-- Left: Mobile Toggle & Page Title -->
            <div class="d-flex align-items-center gap-3">
                <a class="nav-item nav-link px-0 d-xl-none" href="javascript:void(0)" id="saas-mobile-toggle" title="Toggle Sidebar" @click.prevent="toggleMobile">
                    <i class="bx bx-menu fs-3 text-dark"></i>
                </a>
                <div class="d-flex flex-column justify-content-center">
                    <span class="text-muted fw-bold" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.8px; line-height: 1;">ICRW Portal</span>
                    <h4 id="adminPageTitle" class="mb-0 fw-bold text-dark mt-1 text-nowrap" style="font-size: 16px; letter-spacing: -0.3px; line-height: 1.2;">{{ title }}</h4>
                </div>
            </div>

            <!-- Right Controls: Public Site + User Profile Pill -->
            <div class="d-flex align-items-center gap-3 ms-auto">
                <a :href="appLink('/')" target="_blank" class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex align-items-center gap-1" title="View Public Portal">
                    <i class="bx bx-globe fs-6"></i>
                    <span>Public Site</span>
                </a>

                <div class="dropdown icrw-profile-dropdown-wrap position-relative">
                    <a class="bz-profile-pill hide-arrow" href="javascript:void(0);" @click.prevent="profileDropdownOpen = !profileDropdownOpen">
                        <div class="bz-profile-avatar" style="background: linear-gradient(135deg, #092145, #c5a869); color: #fff;">
                            {{ userInitials }}
                        </div>
                        <div class="d-none d-sm-flex flex-column text-start me-1">
                            <span class="fw-bold text-dark" style="font-size: 13px; line-height: 1.2;">{{ user?.name }}</span>
                            <span class="text-muted" style="font-size: 11px; font-weight: 500; line-height: 1.2;">{{ user?.role_name || 'Administrator' }}</span>
                        </div>
                        <i class="bx bx-chevron-down text-muted fs-6 d-none d-sm-inline-block"></i>
                    </a>

                    <ul v-if="profileDropdownOpen" class="dropdown-menu dropdown-menu-end show shadow-lg border-0 mt-2" style="border-radius: 12px; min-width: 210px; padding: 8px; right: 0; left: auto; position: absolute;">
                        <li>
                            <div class="px-3 py-2 border-bottom">
                                <div class="fw-bold text-dark" style="font-size: 13px;">{{ user?.name }}</div>
                                <small class="text-muted" style="font-size: 11px;">{{ user?.email }}</small>
                                <div class="mt-1">
                                    <span class="badge bg-label-primary rounded-pill px-2 py-0.5 fw-bold" style="font-size: 10px;">
                                        {{ user?.role_name || 'Administrator' }}
                                    </span>
                                </div>
                            </div>
                        </li>
                        <li><div class="dropdown-divider my-1"></div></li>
                        <li v-if="can('logs.view')">
                            <Link :href="appLink('/admin/logs')" class="dropdown-item d-flex align-items-center gap-2 py-2 rounded" @click="profileDropdownOpen = false">
                                <i class="bx bx-history text-primary"></i> Activity Logs
                            </Link>
                        </li>
                        <li v-if="can('settings.edit')">
                            <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-2 rounded" @click="handleClearCache">
                                <i class="bx bx-refresh text-warning"></i> Clear System Cache
                            </button>
                        </li>
                        <li><div class="dropdown-divider my-1"></div></li>
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-2 rounded text-danger" @click="handleLogout">
                                <i class="bx bx-log-out"></i> Logout
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Backdrop -->
    <div v-if="mobileOpen" class="layout-overlay d-xl-none" style="position: fixed; inset: 0; background: rgba(6, 22, 46, 0.55); z-index: 1045;" @click="closeMobile"></div>

    <!-- EXACT ORIGINAL SAAS DARK NAVY SIDEBAR -->
    <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme saas-sidebar">
                <!-- SAAS BRAND HEADER -->
                <div class="saas-brand-header">
                    <Link :href="appLink('/admin/dashboard')" class="saas-brand-link" @click="closeMobile">
                        <div class="saas-brand-logo-container">
                            <img :src="assetUrl('index/welcome/logo.png')" alt="ICRW Logo" class="saas-brand-img" />
                        </div>
                        <div class="saas-brand-details">
                            <div class="saas-brand-name">ICRW Portal</div>
                            <div class="saas-brand-status">
                                <span class="saas-pulse-dot"></span>
                                <span class="saas-status-text">Executive &bull; Active</span>
                            </div>
                        </div>
                    </Link>

                    <a href="javascript:void(0);" id="saas-sidebar-toggle" class="saas-toggle-btn" title="Toggle Sidebar" @click.prevent="toggleSidebar">
                        <i class="bx bx-sm align-middle" :class="isCollapsed ? 'bx-chevron-right' : 'bx-chevron-left'"></i>
                    </a>
                </div>

                <!-- SIDEBAR MENU SCROLLABLE BODY -->
                <ul class="menu-inner py-1 saas-menu-inner">
                    <!-- SECTION: MAIN -->
                    <li class="saas-section-header">
                        <span class="saas-header-text">MAIN</span>
                        <span class="saas-header-line"></span>
                    </li>

                    <!-- Dashboard -->
                    <li class="menu-item saas-menu-item" :class="{ active: isActive(['/admin/dashboard']) }" data-title="Dashboard">
                        <Link :href="appLink('/admin/dashboard')" class="menu-link" title="Dashboard" @click="closeMobile">
                            <span class="saas-icon-badge icon-badge-emerald">
                                <i class="bx bx-grid-alt"></i>
                            </span>
                            <span class="saas-link-text">Dashboard</span>
                            <span class="saas-active-pill"></span>
                        </Link>
                    </li>

                    <!-- SECTION: CONTENT & SEO -->
                    <template v-if="canAny(['cms.view', 'settings.view'])">
                        <li class="saas-section-header">
                            <span class="saas-header-text">CONTENT &amp; SEO</span>
                            <span class="saas-header-line"></span>
                        </li>

                        <li v-if="can('cms.view')" class="menu-item saas-menu-item" :class="{ active: isActive(['/admin/cms/pages']) }" data-title="Pages & Sections">
                            <Link :href="appLink('/admin/cms/pages')" class="menu-link" title="Pages & Sections" @click="closeMobile">
                                <span class="saas-icon-badge icon-badge-amber">
                                    <i class="bx bx-book-content"></i>
                                </span>
                                <span class="saas-link-text">Pages &amp; Sections</span>
                                <span class="saas-active-pill"></span>
                            </Link>
                        </li>

                        <li v-if="can('settings.view')" class="menu-item saas-menu-item" :class="{ active: isActive(['/admin/cms/settings']) }" data-title="Site Settings">
                            <Link :href="appLink('/admin/cms/settings')" class="menu-link" title="Site Settings & Global SEO" @click="closeMobile">
                                <span class="saas-icon-badge icon-badge-cyan">
                                    <i class="bx bx-cog"></i>
                                </span>
                                <span class="saas-link-text">Site Settings</span>
                                <span class="saas-active-pill"></span>
                            </Link>
                        </li>
                    </template>

                    <!-- SECTION: WORKSHOPS & ENROLLMENT -->
                    <template v-if="canAny(['workshops.view', 'curriculum.view', 'registrations.view'])">
                        <li class="saas-section-header">
                            <span class="saas-header-text">WORKSHOPS &amp; ENROLLMENT</span>
                            <span class="saas-header-line"></span>
                        </li>

                        <li v-if="can('workshops.view')" class="menu-item saas-menu-item" :class="{ active: isActive(['/admin/workshops']) }" data-title="Live Workshops">
                            <Link :href="appLink('/admin/workshops')" class="menu-link" title="Live Workshops (Zoom)" @click="closeMobile">
                                <span class="saas-icon-badge icon-badge-blue">
                                    <i class="bx bx-calendar-event"></i>
                                </span>
                                <span class="saas-link-text">Live Workshops</span>
                                <span class="saas-active-pill"></span>
                            </Link>
                        </li>

                        <li v-if="can('curriculum.view')" class="menu-item saas-menu-item" :class="{ active: isActive(['/admin/curriculum']) }" data-title="Curriculum Directory">
                            <Link :href="appLink('/admin/curriculum')" class="menu-link" title="Curriculum Directory" @click="closeMobile">
                                <span class="saas-icon-badge icon-badge-teal">
                                    <i class="bx bx-book-bookmark"></i>
                                </span>
                                <span class="saas-link-text">Curriculum Directory</span>
                                <span class="saas-active-pill"></span>
                            </Link>
                        </li>

                        <li v-if="can('registrations.view')" class="menu-item saas-menu-item" :class="{ active: isActive(['/admin/registrations']) }" data-title="Registrations Desk">
                            <Link :href="appLink('/admin/registrations')" class="menu-link" title="Registrations Desk" @click="closeMobile">
                                <span class="saas-icon-badge icon-badge-purple">
                                    <i class="bx bx-receipt"></i>
                                </span>
                                <span class="saas-link-text">Registrations Desk</span>
                                <span
                                    v-if="pendingCount > 0"
                                    id="sidebarPendingRegBadge"
                                    class="badge rounded-pill ms-auto me-1"
                                    style="background: linear-gradient(135deg, #ef4444 0%, #f59e0b 100%); color: #fff; font-size: 10px; font-weight: 800; padding: 3px 7px;"
                                >
                                    {{ pendingCount }} New
                                </span>
                                <span class="saas-active-pill"></span>
                            </Link>
                        </li>
                    </template>

                    <!-- SECTION: ACCESS CONTROL -->
                    <template v-if="canAny(['users.view', 'roles.view', 'permissions.view'])">
                        <li class="saas-section-header">
                            <span class="saas-header-text">ACCESS CONTROL</span>
                            <span class="saas-header-line"></span>
                        </li>

                        <li v-if="can('users.view')" class="menu-item saas-menu-item" :class="{ active: isActive(['/users', '/admin/users']) }" data-title="Users">
                            <Link :href="appLink('/users')" class="menu-link" title="Users" @click="closeMobile">
                                <span class="saas-icon-badge icon-badge-blue">
                                    <i class="bx bx-user-pin"></i>
                                </span>
                                <span class="saas-link-text">Users</span>
                                <span class="saas-active-pill"></span>
                            </Link>
                        </li>

                        <li v-if="can('roles.view')" class="menu-item saas-menu-item" :class="{ active: isActive(['/roles', '/admin/roles']) }" data-title="Roles">
                            <Link :href="appLink('/roles')" class="menu-link" title="Roles" @click="closeMobile">
                                <span class="saas-icon-badge icon-badge-indigo">
                                    <i class="bx bx-shield-quarter"></i>
                                </span>
                                <span class="saas-link-text">Roles</span>
                                <span class="saas-active-pill"></span>
                            </Link>
                        </li>

                        <li v-if="can('permissions.view')" class="menu-item saas-menu-item" :class="{ active: isActive(['/permissions', '/admin/permissions']) }" data-title="Permissions">
                            <Link :href="appLink('/permissions')" class="menu-link" title="Permissions" @click="closeMobile">
                                <span class="saas-icon-badge icon-badge-pink">
                                    <i class="bx bx-key"></i>
                                </span>
                                <span class="saas-link-text">Permissions</span>
                                <span class="saas-active-pill"></span>
                            </Link>
                        </li>
                    </template>

                    <!-- SECTION: SYSTEM -->
                    <template v-if="canAny(['logs.view', 'settings.edit'])">
                        <li class="saas-section-header">
                            <span class="saas-header-text">SYSTEM</span>
                            <span class="saas-header-line"></span>
                        </li>

                        <li v-if="can('logs.view')" class="menu-item saas-menu-item" :class="{ active: isActive(['/admin/visitors']) }" data-title="Website Visitors">
                            <Link :href="appLink('/admin/visitors')" class="menu-link" title="Website Visitor Analytics & Traffic" @click="closeMobile">
                                <span class="saas-icon-badge icon-badge-blue">
                                    <i class="bx bx-radar"></i>
                                </span>
                                <span class="saas-link-text">Website Visitors</span>
                                <span
                                    v-if="todayVisitors > 0"
                                    class="badge rounded-pill ms-auto me-1"
                                    style="background: rgba(16, 185, 129, 0.22); color: #6ee7b7; font-size: 10px; font-weight: 700;"
                                >
                                    {{ todayVisitors }}
                                </span>
                                <span class="saas-active-pill"></span>
                            </Link>
                        </li>

                        <li v-if="can('logs.view')" class="menu-item saas-menu-item" :class="{ active: isActive(['/admin/logs', '/logs']) }" data-title="Activity Logs">
                            <Link :href="appLink('/admin/logs')" class="menu-link" title="Activity Logs" @click="closeMobile">
                                <span class="saas-icon-badge icon-badge-teal">
                                    <i class="bx bx-history"></i>
                                </span>
                                <span class="saas-link-text">Activity Logs</span>
                                <span class="saas-active-pill"></span>
                            </Link>
                        </li>

                        <li v-if="can('settings.edit')" class="menu-item saas-menu-item" data-title="Cache Clear">
                            <a href="javascript:void(0);" class="menu-link" title="Cache Clear" @click.prevent="handleClearCache">
                                <span class="saas-icon-badge icon-badge-cyan">
                                    <i class="bx bx-refresh" :class="{ 'bx-spin': clearingCache }"></i>
                                </span>
                                <span class="saas-link-text">{{ clearingCache ? 'Clearing...' : 'Cache Clear' }}</span>
                                <span class="saas-active-pill"></span>
                            </a>
                        </li>
                    </template>
                </ul>

                <!-- SAAS SIDEBAR FOOTER (USER & SYSTEM CARD) -->
                <div class="saas-sidebar-footer">
                    <div class="saas-user-card" :title="`${user?.name || 'Administrator'} (${user?.role_name || 'Administrator'})`">
                        <div class="saas-user-avatar-wrap">
                            <div class="saas-user-avatar" style="background: linear-gradient(135deg, #092145, #c5a869); color: #fff;">
                                {{ userInitials }}
                            </div>
                            <span class="saas-avatar-dot"></span>
                        </div>
                        <div class="saas-user-details">
                            <div class="saas-user-name">{{ user?.name || 'Administrator' }}</div>
                            <div class="saas-user-subtitle">{{ user?.role_name || 'Administrator' }}</div>
                        </div>
                        <div class="saas-footer-actions">
                            <a :href="appLink('/')" target="_blank" class="saas-footer-icon-btn" title="View Public Website">
                                <i class="bx bx-globe"></i>
                            </a>
                            <button type="button" class="saas-footer-icon-btn text-danger" title="Logout" style="border: none; background: transparent; cursor: pointer;" @click="handleLogout">
                                <i class="bx bx-log-out"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </aside>

    <!-- Layout Wrapper & Page Content (breakzone-luxury-theme.css applies padding-left: 260px / 76px) -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <div class="layout-page">
                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        <slot />
                    </div>

                    <!-- Footer -->
                    <footer class="content-footer footer bg-footer-theme border-top">
                        <div class="container-xxl d-flex flex-wrap justify-content-between py-2 flex-md-row flex-column">
                            <div class="mb-2 mb-md-0 text-muted small">
                                &copy; {{ new Date().getFullYear() }} Institute of Creative and Research Writing (ICRW). All Rights Reserved.
                            </div>
                            <div class="text-muted small">Executive Console</div>
                        </div>
                    </footer>
                </div>
            </div>
        </div>
    </div>
</template>
