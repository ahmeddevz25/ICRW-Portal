@php
    $isAdminArea = request()->is('admin*')
        || request()->is('users*')
        || request()->is('roles*')
        || request()->is('permissions*')
        || request()->is('logs*')
        || request()->is('visitors*')
        || request()->is('demo/admin*')
        || request()->is('demo/users*')
        || request()->is('demo/roles*')
        || request()->is('demo/permissions*')
        || request()->is('demo/logs*')
        || request()->is('demo/visitors*');

    $showPreloader = !$isAdminArea && (request()->is('/') || request()->is('demo'));

    $seo = $seo ?? [];
    $cmsPage = $cmsPage ?? null;

    $seoTitle = $seo['title']
        ?? ($cmsPage->meta_title ?? null)
        ?? cms_setting('seo_default_title', 'Institute of Creative and Research Writing (ICRW) | Where Ideas Become Words');

    $seoDescription = $seo['description']
        ?? ($cmsPage->meta_description ?? null)
        ?? cms_setting('seo_default_description', 'Institute of Creative and Research Writing (ICRW) — Premier international learning platform offering live interactive cohorts, 1-on-1 manuscript critiques, academic publishing mentorship, and verifiable credentials.');

    $seoKeywords = $seo['keywords']
        ?? ($cmsPage->meta_keywords ?? null)
        ?? cms_setting('seo_default_keywords', 'ICRW, Creative Writing Workshops, Research Writing, Academic Publishing, Live Masterclasses');

    $isNonIndexablePath = $isAdminArea
        || request()->is('demo') || request()->is('demo/*')
        || request()->is('student') || request()->is('student/*');

    $seoRobots = $isNonIndexablePath
        ? 'noindex, nofollow'
        : ($seo['robots'] ?? ($cmsPage->robots ?? 'index, follow'));

    $seoCanonical = $seo['canonical'] ?? ($cmsPage->canonical_url ?? url()->current());
    $ogTitle = $seo['og_title'] ?? ($cmsPage->og_title ?? $seoTitle);
    $ogDescription = $seo['og_description'] ?? ($cmsPage->og_description ?? $seoDescription);
    $ogImage = cms_image($cmsPage->og_image ?? null, cms_setting('seo_default_og_image', 'index/images/custom/hero_founder_syrrina.jpg'));
    $faviconUrl = cms_image(cms_setting('site_favicon'), 'index/welcome/logo.png');
    $siteName = cms_setting('site_name', 'Institute of Creative and Research Writing (ICRW)');
    $googleVerify = cms_setting('google_site_verification');
    $gaId = cms_setting('google_analytics_id');
@endphp
<!DOCTYPE html>
<html lang="en" class="{{ $isAdminArea ? 'light-style layout-menu-fixed' : ($showPreloader ? 'is-loading' : '') }}" dir="ltr" @if($isAdminArea) data-theme="theme-default" data-template="vertical-menu-template-free" @endif>
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <title inertia>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}" />
    @if(!$isAdminArea && !empty($seoKeywords))
        <meta name="keywords" content="{{ $seoKeywords }}" />
    @endif
    <meta name="robots" content="{{ $seoRobots }}">
    @if(!$isAdminArea)
        <link rel="canonical" href="{{ $seoCanonical }}" />
        <meta property="og:type" content="website" />
        <meta property="og:site_name" content="{{ $siteName }}" />
        <meta property="og:title" content="{{ $ogTitle }}" />
        <meta property="og:description" content="{{ $ogDescription }}" />
        <meta property="og:url" content="{{ $seoCanonical }}" />
        @if($ogImage)
            <meta property="og:image" content="{{ $ogImage }}" />
        @endif
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" content="{{ $ogTitle }}" />
        <meta name="twitter:description" content="{{ $ogDescription }}" />
        @if($ogImage)
            <meta name="twitter:image" content="{{ $ogImage }}" />
        @endif
        @if(!empty($googleVerify))
            <meta name="google-site-verification" content="{{ $googleVerify }}" />
        @endif
        <script type="application/ld+json">{!! \App\Services\CmsService::buildSchemaJson($cmsPage ?? null) !!}</script>
        @if(!empty($gaId))
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', '{{ $gaId }}');
            </script>
        @endif
    @endif

    <link rel="icon" type="image/png" href="{{ $faviconUrl }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />

    @if($isAdminArea)
        <script>
            (function() {
                try {
                    if (window.innerWidth >= 1200 && localStorage.getItem('icrw_sidebar_collapsed') === 'true') {
                        document.documentElement.classList.add('layout-menu-collapsed');
                    }
                } catch (e) {}
            })();
        </script>
        <link
            href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
            rel="stylesheet"
        />
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" />
        <link rel="stylesheet" href="{{ asset('admin/assets/vendor/fonts/boxicons.css') }}" />
        <link rel="stylesheet" href="{{ asset('admin/assets/vendor/css/core.css?v=2.1') }}" class="template-customizer-core-css" />
        <link rel="stylesheet" href="{{ asset('admin/assets/vendor/css/theme-default.css?v=2.1') }}" class="template-customizer-theme-css" />
        <link rel="stylesheet" href="{{ asset('admin/assets/css/demo.css?v=2.1') }}" />
        <link rel="stylesheet" href="{{ asset('admin/assets/css/datatable.css') }}" />
        <link rel="stylesheet" href="{{ asset('admin/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
        <link rel="stylesheet" href="{{ asset('admin/assets/vendor/libs/apex-charts/apex-charts.css') }}" />
        <link rel="stylesheet" href="{{ asset('admin/assets/css/breakzone-luxury-theme.css?v=2.0') }}" />
        <style>
            :root {
                --bs-primary: #092145 !important;
                --bs-primary-rgb: 9, 33, 69 !important;
                --bs-link-color: #092145 !important;
                --bs-link-hover-color: #0d2f60 !important;
                --bs-purple: #092145 !important;
                --icrw-primary: #092145;
                --icrw-sage: #5f8170;
                --icrw-gold: #c5a869;
            }
            .btn-primary, button.btn-primary, a.btn-primary {
                background-color: #092145 !important;
                border-color: #092145 !important;
                color: #ffffff !important;
                box-shadow: 0 0.125rem 0.25rem 0 rgba(9, 33, 69, 0.3) !important;
            }
            .btn-primary:hover, button.btn-primary:hover, a.btn-primary:hover {
                background-color: #0d2f60 !important;
                border-color: #0d2f60 !important;
                color: #ffffff !important;
                transform: translateY(-1px);
            }
            .btn-outline-primary:not(:hover):not(:active) {
                background-color: transparent !important;
                border: 1.5px solid #092145 !important;
                color: #092145 !important;
            }
            .btn-outline-primary:hover, .btn-outline-primary:active {
                background-color: #092145 !important;
                border-color: #092145 !important;
                color: #ffffff !important;
            }
            .table tbody tr td, .table tbody tr th {
                color: #111827 !important;
                font-weight: 500 !important;
                font-size: 0.9375rem !important;
            }
            #toast-container { z-index: 9999999 !important; }
            #toast-container > div { opacity: 0.98 !important; border-radius: 10px !important; box-shadow: 0 10px 25px rgba(9, 33, 69, 0.22) !important; }
            #toast-container > .toast-success { background-color: #059669 !important; }
            #toast-container > .toast-error { background-color: #dc2626 !important; }
            #toast-container > .toast-warning { background-color: #d97706 !important; }
            #toast-container > .toast-info { background-color: #092145 !important; }
        </style>
    @else
        <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,400;1,600&family=DM+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
        <link href="{{ asset('index/css/bootstrap.min.css') }}" rel="stylesheet" />
        <link href="{{ asset('index/css/style.css') }}" rel="stylesheet" />
        <link href="{{ asset('index/css/responsive.css') }}" rel="stylesheet" />
        <link href="{{ asset('index/css/custom.css?v=6.5') }}" rel="stylesheet" />
        <link href="{{ asset('index/css/faculty.css?v=2.0') }}" rel="stylesheet" />
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" />
        <style>
            body {
                font-family: "DM Sans", "Inter", sans-serif !important;
            }
            #toast-container { z-index: 9999999 !important; font-family: 'Plus Jakarta Sans', var(--font-sans, sans-serif); }
            #toast-container > div { border-radius: 12px !important; box-shadow: 0 10px 25px rgba(9, 33, 69, 0.2) !important; opacity: 0.98 !important; padding: 16px 18px 16px 50px !important; font-size: 13.5px !important; line-height: 1.5 !important; }
            #toast-container > .toast-success { background-color: #059669 !important; }
            #toast-container > .toast-error { background-color: #dc2626 !important; }
            #toast-container > .toast-warning { background-color: #d97706 !important; }
            #toast-container > .toast-info { background-color: #092145 !important; }
            .toast-title { font-weight: 700 !important; font-size: 14px !important; margin-bottom: 4px !important; }
        </style>
    @endif

    @vite(['resources/js/app.js'])
    @inertiaHead
</head>
<body>
    @if($showPreloader)
        <!-- ICRW LUXURY INSTITUTIONAL PRELOADER -->
        <div id="icrwPreloader" class="icrw-preloader" style="z-index: 9999999 !important;">
            <div class="preloader-content">
                <div class="preloader-emblem-wrap">
                    <div class="preloader-orbit-outer"></div>
                    <div class="preloader-orbit-inner"></div>
                    <div class="preloader-glow-halo"></div>
                    <div class="preloader-logo-frame">
                        <img src="{{ cms_image(cms_setting('site_logo'), 'index/welcome/logo.png') }}" alt="ICRW Seal" class="preloader-seal-img">
                    </div>
                </div>
                <div class="preloader-brand-title">
                    <span class="p-title-main">{{ cms_setting('site_name', 'Institute of Creative & Research Writing') }}</span>
                    <span class="p-title-tagline">{{ cms_setting('brand_motto', 'Where Ideas become Words') }}</span>
                </div>
                <div class="preloader-bar-wrap">
                    <div class="preloader-bar-fill"></div>
                </div>
                <div class="preloader-status-text">
                    <span class="pulse-dot-sm me-2" style="background: var(--icrw-gold);"></span>
                    <span id="preloaderStatusText">Connecting to Academic Portal...</span>
                </div>
            </div>
        </div>
        <script>
            window.__icrwPreloaderStart = Date.now();
            // Safety fallback so preloader never gets stuck if JS fails
            setTimeout(function () {
                var p = document.getElementById('icrwPreloader');
                if (p && !p.classList.contains('loaded')) {
                    p.classList.add('loaded');
                    document.documentElement.classList.remove('is-loading');
                    setTimeout(function () { p.style.display = 'none'; }, 600);
                }
            }, 4500);
        </script>
    @endif

    @inertia

    @if($isAdminArea)
        <script src="{{ asset('admin/assets/vendor/libs/jquery/jquery.js') }}"></script>
        <script src="{{ asset('admin/assets/vendor/libs/popper/popper.js') }}"></script>
        <script src="{{ asset('admin/assets/vendor/js/bootstrap.js') }}"></script>
        <script src="{{ asset('admin/assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @else
        <script src="{{ asset('index/js/jquery.js') }}"></script>
        <script src="{{ asset('index/js/bootstrap.min.js') }}"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    @endif
</body>
</html>
