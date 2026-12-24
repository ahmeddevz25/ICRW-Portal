<script setup>
import { ref, computed, provide, watch, onMounted, onUnmounted } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useToast';
import { useFormat } from '@/composables/useFormat';

const props = defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const { user, isAuthenticated, isAdmin } = useAuth();
const toast = useToast();
const { appLink, assetUrl, formatPkr } = useFormat();

const settings = computed(() => page.props.siteSettings || {});
const nav = computed(() => page.props.nav || {});
const dossiers = computed(() => page.props.facultyDossiers || {});
const currentPath = computed(() => (page.props.currentPath || '/').replace(/^\/demo/, '') || '/');

const mobileMenuOpen = ref(false);
const headerScrolled = ref(false);
const showScrollTop = ref(false);

function handleWindowScroll() {
    headerScrolled.value = window.scrollY > 15;
    showScrollTop.value = window.scrollY > 300;
}

function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function scrollElementIntoView(sectionId) {
    if (!sectionId || sectionId === 'home') {
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return true;
    }
    const el = document.getElementById(sectionId);
    if (!el) return false;
    const headerOffset = 90;
    const top = el.getBoundingClientRect().top + window.scrollY - headerOffset;
    window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
    try {
        window.history.replaceState(null, '', `#${sectionId}`);
    } catch {}
    return true;
}

function goToSection(sectionId, event) {
    if (event) event.preventDefault();
    mobileMenuOpen.value = false;

    if (scrollElementIntoView(sectionId)) {
        return;
    }

    window.__icrwPendingScrollSection = sectionId;
    router.visit(appLink('/'), {
        preserveScroll: false,
    });
}

// Auth Modal state
const authModalOpen = ref(false);
const authTab = ref('login');
const authBusy = ref(false);
const showLoginPassword = ref(false);
const loginForm = ref({ email: '', password: '', remember: true });
const regForm = ref({ name: '', email: '', phone: '', education: '', password: '' });

// Join Workshop Modal state
const joinModalOpen = ref(false);
const joinWorkshop = ref(null);
const joinBusy = ref(false);
const joinForm = ref({
    workshop_id: null,
    student_name: '',
    student_email: '',
    student_phone: '',
    student_education: '',
});

// Faculty Dossier & Disclaimer Modals
const activeDossier = ref(null);
const disclaimerOpen = ref(false);

function openAuth(tab = 'login') {
    authTab.value = tab;
    authModalOpen.value = true;
}

function openFaculty(anchor = 'syrrina') {
    const map = dossiers.value || {};
    const keys = Object.keys(map);
    activeDossier.value = map[anchor] || map.syrrina || (keys.length ? map[keys[0]] : null);
}

function openDisclaimer() {
    disclaimerOpen.value = true;
}

async function openJoin(workshopIdOrCode) {
    if (!workshopIdOrCode) return;
    try {
        const res = await fetch(appLink(`/api/workshops/${encodeURIComponent(workshopIdOrCode)}/info`), {
            headers: { 'Accept': 'application/json' },
        });
        if (!res.ok) throw new Error('Workshop not found');
        const ws = await res.json();

        if (ws.is_enrolled) {
            toast.info(`You are already registered for "${ws.title}". Redirecting to your Student Dashboard...`, 'Already Enrolled');
            router.visit(appLink('/student/dashboard'));
            return;
        }

        joinWorkshop.value = ws;
        joinForm.value = {
            workshop_id: ws.id,
            student_name: user.value?.name || '',
            student_email: user.value?.email || '',
            student_phone: user.value?.phone || '',
            student_education: user.value?.education || '',
        };
        joinModalOpen.value = true;
    } catch (e) {
        toast.error('Unable to load masterclass details. Please try again.');
    }
}

async function submitLogin() {
    authBusy.value = true;
    try {
        const res = await fetch(appLink('/student/login'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(loginForm.value),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            toast.error(data.message || 'Invalid email or password.', 'Sign In Failed');
            return;
        }
        authModalOpen.value = false;
        toast.success(data.message || 'Welcome back!');
        window.location.href = data.redirect || appLink('/student/dashboard');
    } catch (e) {
        toast.error('Sign in failed. Please try again.');
    } finally {
        authBusy.value = false;
    }
}

async function submitRegister() {
    authBusy.value = true;
    try {
        const res = await fetch(appLink('/student/register'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(regForm.value),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            toast.error(data.message || 'Registration failed.', 'Registration Error');
            return;
        }
        authModalOpen.value = false;
        toast.success(data.message || 'Account created!');
        window.location.href = data.redirect || appLink('/student/dashboard');
    } catch (e) {
        toast.error('Registration failed. Please try again.');
    } finally {
        authBusy.value = false;
    }
}

async function submitJoin() {
    joinBusy.value = true;
    try {
        const res = await fetch(appLink('/workshops/enroll'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': page.props.csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                ...joinForm.value,
                payment_method: 'bank_transfer',
            }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            toast.error(data.message || 'Unable to complete registration.', 'Enrollment Notice');
            return;
        }
        joinModalOpen.value = false;
        toast.success(data.message || 'Registration received! Check your email for payment instructions.', 'Registration Received');
        setTimeout(() => {
            window.location.href = appLink('/student/dashboard');
        }, 1200);
    } catch (e) {
        toast.error('Network error while enrolling.');
    } finally {
        joinBusy.value = false;
    }
}

function logoutStudent() {
    router.post(appLink('/student/logout'));
}

// Show flash messages via Toastr automatically
watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return;
        if (flash.success) toast.success(flash.success);
        if (flash.error) toast.error(flash.error);
        if (flash.info) toast.info(flash.info);
    },
    { immediate: true, deep: true }
);

onMounted(() => {
    const preloader = document.getElementById('icrwPreloader');
    if (!preloader || preloader.style.display === 'none' || preloader.classList.contains('loaded')) {
        document.documentElement.classList.remove('is-loading');
    }
    window.addEventListener('scroll', handleWindowScroll, { passive: true });
    handleWindowScroll();
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleWindowScroll);
});

provide('publicModals', { openAuth, openJoin, openFaculty, openDisclaimer });
</script>

<template>
    <Head v-if="title" :title="title" />

    <div class="page-wrapper">
        <!-- Sticky Public Header -->
        <header class="main-header header-style-one" :class="{ scrolled: headerScrolled }" id="home">
            <div class="main-box">
                <div class="logo-box">
                    <Link :href="appLink('/')" class="header-brand-link" :title="settings.site_name">
                        <img :src="settings.site_logo" alt="ICRW Seal" />
                        <div class="header-brand-text">
                            <span class="brand-line-1">{{ settings.brand_line_1 }}</span>
                            <span class="brand-line-2">{{ settings.brand_line_2 }}</span>
                            <span class="brand-motto">{{ settings.brand_motto }}</span>
                        </div>
                    </Link>
                </div>

                <div class="nav-outer">
                    <nav class="nav main-menu">
                        <ul class="navigation">
                            <li v-if="nav.showHome" :class="{ current: currentPath === '/' }">
                                <Link :href="appLink('/')">Home</Link>
                            </li>
                            <li v-if="nav.showAbout">
                                <a :href="currentPath === '/' ? '#about' : appLink('/#about')" @click="goToSection('about', $event)">About Us</a>
                            </li>
                            <li v-if="nav.showFaculty" :class="{ current: currentPath === '/faculty' }">
                                <Link :href="appLink('/faculty')">Faculty</Link>
                            </li>
                            <li v-if="nav.showElibrary">
                                <a :href="currentPath === '/' ? '#elibrary-section' : appLink('/#elibrary-section')" @click="goToSection('elibrary-section', $event)">E-Library</a>
                            </li>
                            <li v-if="nav.showVerification">
                                <a :href="currentPath === '/' ? '#certification' : appLink('/#certification')" @click="goToSection('certification', $event)">Verification</a>
                            </li>
                            <li v-for="cp in nav.customNavPages || []" :key="cp.slug" :class="{ current: currentPath === `/page/${cp.slug}` }">
                                <Link :href="cp.url">{{ cp.title }}</Link>
                            </li>
                        </ul>
                    </nav>

                    <div class="outer-box">
                        <a
                            v-if="nav.showWorkshopCta"
                            :href="currentPath === '/' ? '#single-workshop' : appLink('/#single-workshop')"
                            class="header-cta-btn d-none d-xl-inline-flex"
                            @click="goToSection('single-workshop', $event)"
                        >
                            Upcoming Workshop
                        </a>
                        <div v-if="nav.showWorkshopCta" class="header-nav-divider d-none d-xl-block"></div>

                        <template v-if="isAuthenticated">
                            <a v-if="isAdmin" :href="appLink('/admin/dashboard')" class="header-auth-btn header-login-btn text-decoration-none">
                                <i class="fa-solid fa-gauge-high"></i> <span>Console</span>
                            </a>
                            <Link v-else :href="appLink('/student/dashboard')" class="header-auth-btn header-login-btn text-decoration-none">
                                <i class="fa-solid fa-graduation-cap"></i>
                                <span>{{ (user?.name || '').slice(0, 12) }}</span>
                            </Link>
                            <button
                                type="button"
                                class="header-auth-btn header-register-btn"
                                style="background: rgba(220, 53, 69, 0.15); border-color: rgba(220, 53, 69, 0.35); color: #f87171;"
                                @click="logoutStudent"
                            >
                                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                <span class="d-none d-xxl-inline">Logout</span>
                            </button>
                        </template>
                        <template v-else>
                            <button type="button" class="header-auth-btn header-login-btn" @click="openAuth('login')">
                                <i class="fa-regular fa-user"></i> <span>Login</span>
                            </button>
                            <button type="button" class="header-auth-btn header-register-btn" @click="openAuth('register')">
                                <i class="fa-solid fa-user-plus"></i> <span>Register</span>
                            </button>
                        </template>

                        <button type="button" class="mobile-nav-toggler border-0 bg-transparent" @click="mobileMenuOpen = true">
                            <i class="fa fa-bars"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Drawer -->
            <div v-if="mobileMenuOpen" class="mobile-menu visible" style="opacity: 1; visibility: visible;">
                <div class="menu-backdrop" @click="mobileMenuOpen = false"></div>
                <nav class="menu-box" style="right: 0; opacity: 1; visibility: visible;">
                    <div class="upper-box d-flex justify-content-between align-items-center p-3 border-bottom border-secondary">
                        <span class="fw-bold text-white">ICRW Navigation</span>
                        <button type="button" class="btn btn-sm text-white" @click="mobileMenuOpen = false">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>
                    <ul class="list-unstyled p-3 d-flex flex-column gap-2">
                        <li v-if="nav.showHome"><Link :href="appLink('/')" class="text-white text-decoration-none d-block py-2" @click="mobileMenuOpen = false">Home</Link></li>
                        <li v-if="nav.showAbout"><a href="#about" class="text-white text-decoration-none d-block py-2" @click="goToSection('about', $event)">About Us</a></li>
                        <li v-if="nav.showFaculty"><Link :href="appLink('/faculty')" class="text-white text-decoration-none d-block py-2" @click="mobileMenuOpen = false">Faculty &amp; Leadership</Link></li>
                        <li v-if="nav.showElibrary"><a href="#elibrary-section" class="text-white text-decoration-none d-block py-2" @click="goToSection('elibrary-section', $event)">E-Library</a></li>
                        <li v-if="nav.showVerification"><a href="#certification" class="text-white text-decoration-none d-block py-2" @click="goToSection('certification', $event)">Verification</a></li>
                        <li v-if="nav.showWorkshopCta"><a href="#single-workshop" class="text-warning text-decoration-none d-block py-2" @click="goToSection('single-workshop', $event)">Upcoming Workshop</a></li>
                        <li v-if="isAuthenticated && !isAdmin"><Link :href="appLink('/student/dashboard')" class="text-warning text-decoration-none d-block py-2" @click="mobileMenuOpen = false">Student Dashboard</Link></li>
                        <li v-if="!isAuthenticated">
                            <button type="button" class="btn btn-outline-light btn-sm w-100 mt-2" @click="mobileMenuOpen = false; openAuth('login')">Login / Register</button>
                        </li>
                    </ul>
                </nav>
            </div>
        </header>

        <!-- Page Slot -->
        <main>
            <slot
                :open-auth="openAuth"
                :open-join="openJoin"
                :open-faculty="openFaculty"
                :open-disclaimer="openDisclaimer"
            />
        </main>

        <!-- EXACT ORIGINAL LUXURY ACADEMIC FOOTER -->
        <footer class="main-footer" id="siteFooter">
            <div class="bg-image zoom-two" :style="{ backgroundImage: `url('${assetUrl('index/images/background/4.jpg')}')`, opacity: 0.10 }"></div>

            <div class="widgets-section">
                <div class="auto-container">
                    <div class="row clearfix">
                        <!-- Column 1: Brand & Identity -->
                        <div class="footer-column col-xl-4 col-lg-5 col-md-12 col-sm-12">
                            <div class="footer-widget about-widget">
                                <Link :href="appLink('/')" class="footer-brand-wrap text-decoration-none">
                                    <img :src="settings.site_logo" alt="ICRW Seal" class="footer-brand-logo" loading="lazy" />
                                    <div class="footer-brand-text">
                                        <span class="footer-brand-l1">{{ settings.brand_line_1 }}</span>
                                        <span class="footer-brand-l2">{{ settings.brand_line_2 }}</span>
                                        <span class="footer-brand-motto">{{ settings.brand_motto }}</span>
                                    </div>
                                </Link>
                                <p class="footer-about-desc">{{ settings.footer_about }}</p>
                                <ul class="footer-social-links">
                                    <li v-if="settings.social_facebook"><a :href="settings.social_facebook" target="_blank" rel="noopener" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a></li>
                                    <li v-if="settings.social_instagram"><a :href="settings.social_instagram" target="_blank" rel="noopener" title="Instagram"><i class="fa-brands fa-instagram"></i></a></li>
                                    <li v-if="settings.social_linkedin"><a :href="settings.social_linkedin" target="_blank" rel="noopener" title="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a></li>
                                    <li v-if="settings.whatsapp_number"><a :href="'https://wa.me/' + settings.whatsapp_number" target="_blank" rel="noopener" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a></li>
                                </ul>
                            </div>
                        </div>

                        <!-- Column 2: Institutional -->
                        <div class="footer-column col-xl-2 col-lg-3 col-md-6 col-sm-6">
                            <div class="footer-widget">
                                <h4 class="footer-widget-heading">Institutional</h4>
                                <ul class="footer-links-list">
                                    <li v-if="nav.showHome"><Link :href="appLink('/')">Home</Link></li>
                                    <li v-if="nav.showAbout"><a :href="currentPath === '/' ? '#about' : appLink('/#about')" @click="goToSection('about', $event)">About ICRW</a></li>
                                    <li v-if="nav.showFaculty"><Link :href="appLink('/faculty')">Faculty &amp; Leadership</Link></li>
                                    <li><a :href="currentPath === '/' ? '#single-workshop' : appLink('/#single-workshop')" @click="goToSection('single-workshop', $event)">Upcoming Workshops</a></li>
                                    <li v-if="nav.showVerification"><a :href="currentPath === '/' ? '#certification' : appLink('/#certification')" @click="goToSection('certification', $event)">Verify Certificate</a></li>
                                    <li><a :href="currentPath === '/' ? '#home' : appLink('/#home')" class="text-gold" @click="goToSection('home', $event)">Back to Top &uarr;</a></li>
                                </ul>
                            </div>
                        </div>

                        <!-- Column 3: Curriculum Tracks -->
                        <div class="footer-column col-xl-3 col-lg-4 col-md-6 col-sm-6">
                            <div class="footer-widget">
                                <h4 class="footer-widget-heading">Curriculum Tracks</h4>
                                <ul class="footer-links-list">
                                    <li><a :href="currentPath === '/' ? '#academic-streams' : appLink('/#academic-streams')" @click="goToSection('academic-streams', $event)">Track 1: Creative Writing &amp; Fiction</a></li>
                                    <li><a :href="currentPath === '/' ? '#academic-streams' : appLink('/#academic-streams')" @click="goToSection('academic-streams', $event)">Track 2: Academic &amp; Research</a></li>
                                    <li><a :href="currentPath === '/' ? '#academic-streams' : appLink('/#academic-streams')" @click="goToSection('academic-streams', $event)">Track 3: Reading &amp; Critical Thinking</a></li>
                                    <li><a :href="currentPath === '/' ? '#academic-streams' : appLink('/#academic-streams')" @click="goToSection('academic-streams', $event)">Track 4: Interdisciplinary Studies</a></li>
                                    <li><a :href="currentPath === '/' ? '#academic-streams' : appLink('/#academic-streams')" @click="goToSection('academic-streams', $event)">Track 5: Specialised Writing &amp; IELTS</a></li>
                                    <li><a :href="currentPath === '/' ? '#elibrary-section' : appLink('/#elibrary-section')" @click="goToSection('elibrary-section', $event)">Digital E-Library Resources</a></li>
                                </ul>
                            </div>
                        </div>

                        <!-- Column 4: Admissions & Contact -->
                        <div class="footer-column col-xl-3 col-lg-6 col-md-12 col-sm-12">
                            <div class="footer-widget contact-widget">
                                <h4 class="footer-widget-heading">Admissions &amp; Contact</h4>
                                <ul class="footer-contact-details">
                                    <li>
                                        <i class="fa fa-envelope text-warning"></i>
                                        <a :href="'mailto:' + settings.contact_email">{{ settings.contact_email }}</a>
                                    </li>
                                    <li>
                                        <i class="fa-brands fa-whatsapp text-success"></i>
                                        <a :href="'https://wa.me/' + settings.whatsapp_number" target="_blank" rel="noopener">{{ settings.contact_phone }}</a>
                                    </li>
                                    <li>
                                        <i class="fa-solid fa-globe text-info"></i>
                                        <a :href="settings.website_url" target="_blank" rel="noopener">{{ settings.website_display }}</a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="footer-bottom-wrap">
                <div class="auto-container">
                    <div class="footer-bottom-inner">
                        <div class="copyright-info">
                            &copy; {{ new Date().getFullYear() }} {{ settings.footer_copyright }}
                            <span class="tagline-highlight">{{ settings.brand_motto }}.</span>
                        </div>
                        <div class="footer-legal-links">
                            <a href="javascript:void(0)" @click="openDisclaimer">Guest Speakers Disclaimer</a>
                            <span class="sep">&bull;</span>
                            <a :href="currentPath === '/' ? '#academic-streams' : appLink('/#academic-streams')" @click="goToSection('academic-streams', $event)">Workshops Directory</a>
                            <span class="sep">&bull;</span>
                            <a :href="currentPath === '/' ? '#about' : appLink('/#about')" @click="goToSection('about', $event)">About Us</a>
                        </div>
                    </div>
                </div>
            </div>
        </footer>

        <!-- Floating Scroll-To-Top Button -->
        <button
            id="scrollTopBtn"
            type="button"
            class="scroll-to-top-btn"
            :class="{ visible: showScrollTop }"
            aria-label="Scroll to top"
            @click="scrollToTop"
        >
            <i class="fa-solid fa-chevron-up"></i>
        </button>
    </div>

    <!-- All Global Public Modals Teleported to Body (Exact Original ICRW Luxury Classes) -->
    <Teleport to="body">
        <!-- Student Login / Register Modal -->
        <div v-if="authModalOpen" class="modal-overlay-custom" style="display: flex; z-index: 9999999;" @click.self="authModalOpen = false">
            <div class="modal-card-custom" style="max-width: 580px;">
                <div class="modal-header-custom">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa fa-graduation-cap text-warning fs-4"></i>
                        <div>
                            <h3 style="margin: 0; font-size: 1.25rem;">Student Virtual Campus</h3>
                            <small style="color: #cbd5e1; font-size: 0.78rem;">Live Zoom Classes &bull; Class Recordings &bull; Manuscript Reviews</small>
                        </div>
                    </div>
                    <button type="button" class="modal-close-custom" aria-label="Close modal" @click="authModalOpen = false">&times;</button>
                </div>

                <!-- Auth Tabs -->
                <div class="auth-tabs-row d-flex border-bottom" style="background: #f8fafc;">
                    <button type="button" class="auth-tab-btn" :class="{ active: authTab === 'login' }" @click="authTab = 'login'">
                        <i class="fa-solid fa-lock me-1"></i> Student Login
                    </button>
                    <button type="button" class="auth-tab-btn" :class="{ active: authTab === 'register' }" @click="authTab = 'register'">
                        <i class="fa-solid fa-user-plus me-1"></i> Register New Student
                    </button>
                </div>

                <div class="modal-body-custom" style="padding: 26px 28px;">
                    <!-- Login View -->
                    <div v-if="authTab === 'login'">
                        <form @submit.prevent="submitLogin">
                            <div class="mb-3">
                                <label class="auth-form-label">Email or Student ID</label>
                                <div class="auth-input-wrapper">
                                    <i class="fa-regular fa-envelope auth-field-icon"></i>
                                    <input v-model="loginForm.email" type="email" class="auth-form-control with-icon" placeholder="student@icrw.net" required />
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="auth-form-label mb-0">Password</label>
                                </div>
                                <div class="auth-input-wrapper">
                                    <i class="fa-solid fa-key auth-field-icon"></i>
                                    <input
                                        v-model="loginForm.password"
                                        :type="showLoginPassword ? 'text' : 'password'"
                                        class="auth-form-control with-icon with-eye"
                                        placeholder="••••••••"
                                        required
                                    />
                                    <button type="button" class="auth-eye-btn" aria-label="Toggle password visibility" @click="showLoginPassword = !showLoginPassword">
                                        <i class="fa-regular" :class="showLoginPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-3 form-check d-flex align-items-center gap-2">
                                <input id="pubRemember" v-model="loginForm.remember" type="checkbox" class="form-check-input mt-0" style="cursor: pointer;" />
                                <label class="form-check-label" for="pubRemember" style="font-size: 0.84rem; color: #64748b; cursor: pointer;">Remember this device</label>
                            </div>
                            <button
                                type="submit"
                                class="btn w-100 rounded-pill py-2 text-white"
                                style="background: var(--icrw-navy, #092145); font-weight: 600; font-size: 0.95rem; box-shadow: 0 4px 14px rgba(13, 35, 58, 0.25);"
                                :disabled="authBusy"
                            >
                                <i class="fa-solid fa-arrow-right-to-bracket me-2"></i>
                                {{ authBusy ? 'Signing In...' : 'Sign In to Student Portal' }}
                            </button>
                        </form>

                        <div class="text-center mt-3 pt-3 border-top" style="font-size: 0.84rem; color: #64748b;">
                            Don't have an enrolled account?
                            <a href="javascript:void(0)" style="color: var(--icrw-sage, #5b7b68); font-weight: 600; text-decoration: none;" @click.prevent="authTab = 'register'">
                                Register Now &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Register View -->
                    <div v-else>
                        <form @submit.prevent="submitRegister">
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="auth-form-label">Full Name</label>
                                    <input v-model="regForm.name" type="text" class="auth-form-control" placeholder="Dr. / Mr. / Ms. Name" required />
                                </div>
                                <div class="col-sm-6">
                                    <label class="auth-form-label">Email Address</label>
                                    <input v-model="regForm.email" type="email" class="auth-form-control" placeholder="your.name@domain.com" required />
                                </div>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="auth-form-label">WhatsApp / Phone</label>
                                    <input v-model="regForm.phone" type="tel" class="auth-form-control" placeholder="+92 300 1234567" required />
                                </div>
                                <div class="col-sm-6">
                                    <label class="auth-form-label">Your Education</label>
                                    <input v-model="regForm.education" type="text" class="auth-form-control" placeholder="e.g. BS English, MPhil, O/A-Levels" />
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="auth-form-label">Create Password</label>
                                <input v-model="regForm.password" type="password" class="auth-form-control" placeholder="At least 6 characters" required minlength="6" />
                            </div>
                            <button
                                type="submit"
                                class="btn w-100 rounded-pill py-2 text-white"
                                style="background: #5b7b68; font-weight: 700; font-size: 0.95rem; box-shadow: 0 4px 14px rgba(91, 123, 104, 0.28);"
                                :disabled="authBusy"
                            >
                                <i class="fa-solid fa-user-check me-2"></i>
                                {{ authBusy ? 'Creating Account...' : 'Register Student Account' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Workshop Enrollment Modal (No Seats Concept) -->
        <div v-if="joinModalOpen && joinWorkshop" class="modal-overlay-custom" style="display: flex; z-index: 9999999;" @click.self="joinModalOpen = false">
            <div class="modal-card-custom" style="max-width: 640px;">
                <div class="modal-header-custom">
                    <div>
                        <span class="badge bg-warning text-dark mb-1" style="font-size: 11px;">{{ joinWorkshop.category }} &bull; {{ joinWorkshop.type }}</span>
                        <h3 style="margin: 0; font-size: 1.2rem;">{{ joinWorkshop.title }}</h3>
                    </div>
                    <button type="button" class="modal-close-custom" aria-label="Close modal" @click="joinModalOpen = false">&times;</button>
                </div>

                <form class="modal-body-custom" style="padding: 26px 28px;" @submit.prevent="submitJoin">
                    <div class="p-3 mb-4 rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light border">
                        <span class="small text-muted"><i class="fa-regular fa-clock text-primary me-1"></i>{{ joinWorkshop.schedule_time }}</span>
                        <span class="fw-bold fs-5 text-dark">{{ joinWorkshop.fee_formatted }}</span>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="auth-form-label">Full Name <span class="text-danger">*</span></label>
                            <input v-model="joinForm.student_name" type="text" class="auth-form-control" required />
                        </div>
                        <div class="col-md-6">
                            <label class="auth-form-label">Email Address <span class="text-danger">*</span></label>
                            <input v-model="joinForm.student_email" type="email" class="auth-form-control" required />
                        </div>
                        <div class="col-md-6">
                            <label class="auth-form-label">WhatsApp / Phone <span class="text-danger">*</span></label>
                            <input v-model="joinForm.student_phone" type="text" class="auth-form-control" required />
                        </div>
                        <div class="col-md-6">
                            <label class="auth-form-label">Your Education</label>
                            <input v-model="joinForm.student_education" type="text" class="auth-form-control" placeholder="e.g. BS English, MPhil, O/A-Levels" />
                        </div>
                    </div>

                    <div class="p-3 rounded-3 mb-4 small" style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #14532d;">
                        <i class="fa-solid fa-envelope-circle-check text-success me-1"></i>
                        Official bank deposit accounts (Meezan Bank, IBAN, Easypaisa &amp; JazzCash) will be sent directly to your registered email upon submitting.
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" @click="joinModalOpen = false">Cancel</button>
                        <button type="submit" class="btn rounded-pill text-white fw-bold px-4" style="background: #092145;" :disabled="joinBusy">
                            <i class="fa-solid fa-paper-plane me-1"></i>
                            {{ joinBusy ? 'Submitting...' : 'Register & Receive Fee Details' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Faculty Dossier Popup Modal -->
        <div v-if="activeDossier" class="modal-overlay-custom" style="display: flex; z-index: 9999999;" @click.self="activeDossier = null">
            <div class="modal-card-custom" style="max-width: 600px;">
                <div class="modal-header-custom" style="padding: 14px 22px;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-graduation-cap text-warning fs-5"></i>
                        <h3 style="margin: 0; font-size: 1.15rem;">Faculty Profile &amp; Credentials</h3>
                    </div>
                    <button type="button" class="modal-close-custom" aria-label="Close modal" @click="activeDossier = null">&times;</button>
                </div>
                <div class="modal-body-custom" style="padding: 24px;">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img :src="activeDossier.image" :alt="activeDossier.name" style="width: 72px; height: 90px; object-fit: cover; border-radius: 10px; border: 2px solid #5b7b68;" />
                        <div>
                            <h4 class="mb-1 fw-bold" style="color: #092145;">{{ activeDossier.name }}</h4>
                            <span class="badge bg-success mb-1">{{ activeDossier.role }}</span>
                            <p class="small text-muted mb-0">{{ activeDossier.subtitle }}</p>
                        </div>
                    </div>
                    <p class="small text-secondary mb-4" style="line-height: 1.65;">{{ activeDossier.bio }}</p>
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <Link :href="activeDossier.link" class="btn btn-sm btn-outline-primary rounded-pill px-3" @click="activeDossier = null">
                            Read Full Faculty Profile &amp; Books &rarr;
                        </Link>
                        <button type="button" class="btn btn-dark btn-sm rounded-pill px-4" @click="activeDossier = null">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Guest Speakers Disclaimer Modal -->
        <div v-if="disclaimerOpen" class="modal-overlay-custom" style="display: flex; z-index: 9999999;" @click.self="disclaimerOpen = false">
            <div class="modal-card-custom" style="max-width: 620px;">
                <div class="modal-header-custom">
                    <h3 style="margin: 0; font-size: 1.2rem;">Disclaimer &ndash; Guest Speakers &amp; Contributors</h3>
                    <button type="button" class="modal-close-custom" aria-label="Close modal" @click="disclaimerOpen = false">&times;</button>
                </div>
                <div class="modal-body-custom" style="padding: 24px;">
                    <div style="font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--icrw-sage); font-weight: 700; margin-bottom: 12px;">
                        Institute of Creative and Research Writing (ICRW)
                    </div>
                    <p>
                        The Institute of Creative and Research Writing (ICRW) regularly hosts live online workshops, lectures, and
                        interactive sessions featuring internationally renowned poets, writers, academicians, scholars, and industry
                        experts to enrich the learning experience of our participants.
                    </p>
                    <div class="p-3 my-3 rounded" style="background: #f8faf9; border-left: 4px solid var(--icrw-gold); font-size: 0.92rem; color: var(--icrw-navy);">
                        <strong>Important Notice:</strong> Views, opinions, beliefs, ideologies, and creative expressions shared by
                        our guest speakers and contributors during these sessions are strictly their own and do not necessarily
                        reflect the official views, policies, or positions of ICRW, its management, faculty, or affiliates.
                    </div>
                    <p>
                        ICRW is an independent educational platform committed to academic freedom, creative expression, and open
                        intellectual dialogue. Participation in these sessions is voluntary, and participants are encouraged to engage
                        critically while maintaining mutual respect and professional decorum.
                    </p>
                    <div class="text-end mt-4">
                        <button type="button" class="btn btn-dark rounded-pill px-4" @click="disclaimerOpen = false">Understood &amp; Close</button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.icrw-pub-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(9, 24, 48, 0.72);
    backdrop-filter: blur(5px);
    z-index: 9999999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
}
.icrw-pub-modal-card {
    background: #ffffff;
    border-radius: 16px;
    width: 100%;
    max-height: 88vh;
    overflow-y: auto;
}
</style>
