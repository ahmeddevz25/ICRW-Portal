@php
    $overrideTitle = trim($__env->yieldContent('seo_title'));
    $overrideDesc  = trim($__env->yieldContent('seo_description'));
    $overrideRobots = trim($__env->yieldContent('robots'));
    $overrideCanonical = trim($__env->yieldContent('canonical'));

    $seoTitle = $overrideTitle
        ?: ($cmsPage->meta_title ?? null)
        ?: trim($__env->yieldContent('title'))
        ?: cms_setting('seo_default_title', 'Institute of Creative and Research Writing (ICRW) | Where Ideas Become Words');

    $seoDescription = $overrideDesc
        ?: ($cmsPage->meta_description ?? null)
        ?: trim($__env->yieldContent('meta_description'))
        ?: cms_setting('seo_default_description', 'Institute of Creative and Research Writing (ICRW) — Premier international learning platform offering live interactive cohorts, 1-on-1 manuscript critiques, academic publishing mentorship, and verifiable credentials.');

    $seoKeywords = ($cmsPage->meta_keywords ?? null)
        ?: cms_setting('seo_default_keywords', 'ICRW, Creative Writing Workshops, Research Writing, Academic Publishing, Live Masterclasses');

    $isNonIndexablePath = request()->is('demo') || request()->is('demo/*') || request()->is('student') || request()->is('student/*');
    $seoRobots = $isNonIndexablePath
        ? 'noindex, nofollow'
        : ($overrideRobots ?: (($cmsPage->robots ?? null) ?: 'index, follow'));

    $seoCanonical = $overrideCanonical ?: (($cmsPage->canonical_url ?? null) ?: url()->current());
    $ogTitle = $overrideTitle ?: (($cmsPage->og_title ?? null) ?: $seoTitle);
    $ogDescription = $overrideDesc ?: (($cmsPage->og_description ?? null) ?: $seoDescription);
    $ogImage = cms_image($cmsPage->og_image ?? null, cms_setting('seo_default_og_image', 'index/images/custom/hero_founder_syrrina.jpg'));
    $faviconUrl = cms_image(cms_setting('site_favicon'), 'index/welcome/logo.png');
    $siteName = cms_setting('site_name', 'Institute of Creative and Research Writing (ICRW)');
    $googleVerify = cms_setting('google_site_verification');
    $gaId = cms_setting('google_analytics_id');
@endphp
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">

<!-- Primary SEO Meta Tags -->
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
@if(!empty($seoKeywords))
<meta name="keywords" content="{{ $seoKeywords }}">
@endif
<meta name="robots" content="{{ $seoRobots }}">
<link rel="canonical" href="{{ $seoCanonical }}">

<!-- Open Graph / Facebook / WhatsApp / LinkedIn -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
@if($ogImage)
<meta property="og:image" content="{{ $ogImage }}">
@endif

<!-- Twitter Card -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $ogDescription }}">
@if($ogImage)
<meta name="twitter:image" content="{{ $ogImage }}">
@endif

@if(!empty($googleVerify))
<!-- Google Search Console Verification -->
<meta name="google-site-verification" content="{{ $googleVerify }}">
@endif

<!-- Structured Data (Schema.org JSON-LD for Google Rich Results) -->
<script type="application/ld+json">{!! \App\Services\CmsService::buildSchemaJson($cmsPage ?? null) !!}</script>

@if(!empty($gaId))
<!-- Google Analytics 4 -->
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '{{ $gaId }}');
</script>
@endif

<!-- Stylesheets -->
<link rel="preload" href="{{ asset('index/css/custom.css?v=6.5') }}" as="style">
<link href="{{ asset('index/css/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('index/css/style.css') }}" rel="stylesheet">
<link href="{{ asset('index/css/responsive.css') }}" rel="stylesheet">
<link href="{{ asset('index/css/custom.css?v=6.5') }}" rel="stylesheet">

<!-- Font Awesome 6.5.1 CDN -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<!-- Toastr Notifications CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
    /* ICRW Custom Toastr Styling */
    #toast-container {
        z-index: 9999999 !important;
        font-family: 'Plus Jakarta Sans', var(--font-sans, sans-serif);
    }
    #toast-container > div {
        border-radius: 12px !important;
        box-shadow: 0 10px 25px rgba(9, 33, 69, 0.2) !important;
        opacity: 0.98 !important;
        padding: 16px 18px 16px 50px !important;
        font-size: 13.5px !important;
        line-height: 1.5 !important;
    }
    #toast-container > .toast-success {
        background-color: #059669 !important;
    }
    #toast-container > .toast-error {
        background-color: #dc2626 !important;
    }
    #toast-container > .toast-warning {
        background-color: #d97706 !important;
    }
    #toast-container > .toast-info {
        background-color: #092145 !important;
    }
    .toast-title {
        font-weight: 700 !important;
        font-size: 14px !important;
        margin-bottom: 4px !important;
    }
</style>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,400;1,600&family=DM+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- Favicon -->
<link rel="shortcut icon" href="{{ $faviconUrl }}" type="image/png">
<link rel="icon" href="{{ $faviconUrl }}" type="image/png">

<meta name="icrw-spa-styles-start" content="1">
@stack('styles')
<meta name="icrw-spa-styles-end" content="1">

<script>
  // Lock scrollbar while preloader is active & prime reveal animation state
  document.documentElement.classList.add('js-reveal-ready');
</script>
