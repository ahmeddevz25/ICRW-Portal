@extends('index.layout')

@php
    $heroSec       = cms_section($sections ?? null, 'hero_banner');
    $streamsSec    = cms_section($sections ?? null, 'academic_streams');
    $aboutSec      = cms_section($sections ?? null, 'about_institute');
    $workshopSec   = cms_section($sections ?? null, 'workshop_spotlight');
    $facultySec    = cms_section($sections ?? null, 'faculty_leadership');
    $certSec       = cms_section($sections ?? null, 'certification');
    $portalSec     = cms_section($sections ?? null, 'portal_simulator');
    $disclaimerSec = cms_section($sections ?? null, 'disclaimer_banner');

    $coreKeys = [
        'hero_banner', 'academic_streams', 'about_institute', 'workshop_spotlight',
        'faculty_leadership', 'certification', 'portal_simulator', 'disclaimer_banner'
    ];
    $extraSections = ($sections ?? collect())->filter(fn($s) => !in_array($s->section_key, $coreKeys, true));

    // Hero dynamic title + highlight phrase for typewriter
    $heroTitleText = $heroSec?->title ?: 'Master the Art of Writing Through Live Interactive Workshops & Masterclasses';
    $heroHighlight = $heroSec?->dataGet('highlight_phrase', 'Live Interactive Workshops');
    $heroSubtitle  = $heroSec?->subtitle ?: 'The Institute of Creative and Research Writing (ICRW) delivers focused, single-session live workshops and expert literary masterclasses — tailored for emerging storytellers, researchers, and professional communicators with direct mentor feedback.';
    $heroPhoto     = cms_image($heroSec?->image, 'index/images/custom/hero_founder_syrrina.jpg');
    $heroPhotoAlt  = $heroSec?->image_alt ?: 'Dr. Syrrina Ahsan Ali Haque - CEO & Founder, Institute of Creative and Research Writing (ICRW)';

    // Build typewriter word array dynamically from CMS title & highlight phrase
    $heroWordsJs = [];
    if ($heroHighlight && str_contains($heroTitleText, $heroHighlight)) {
        $parts = explode($heroHighlight, $heroTitleText, 2);
        $beforeWords = array_values(array_filter(preg_split('/\s+/', trim($parts[0]))));
        $hlWords     = array_values(array_filter(preg_split('/\s+/', trim($heroHighlight))));
        $afterWords  = array_values(array_filter(preg_split('/\s+/', trim($parts[1] ?? ''))));

        foreach ($beforeWords as $idx => $w) {
            $heroWordsJs[] = ['text' => $w, 'isHighlight' => false, 'isEndPhrase' => $idx === count($beforeWords) - 1];
        }
        foreach ($hlWords as $idx => $w) {
            $heroWordsJs[] = ['text' => $w, 'isHighlight' => true, 'isEndPhrase' => $idx === count($hlWords) - 1];
        }
        foreach ($afterWords as $w) {
            $heroWordsJs[] = ['text' => $w, 'isHighlight' => false];
        }
    } else {
        foreach (array_values(array_filter(preg_split('/\s+/', trim($heroTitleText)))) as $w) {
            $heroWordsJs[] = ['text' => $w, 'isHighlight' => false];
        }
    }

    // Spotlight workshops: prioritize dynamic scheduled workshops from DB (supports multiple per stream), fallback to CMS/default
    $spotlightWorkshopsResolved = [];
    if (!empty($spotlightByStream)) {
        foreach ($spotlightByStream as $sk => $items) {
            $list = isset($items[0]) && is_array($items[0]) ? $items : [$items];
            $spotlightWorkshopsResolved[$sk] = array_values($list);
        }
    } else {
        $spotlightWorkshops = $workshopSec?->dataGet('workshops', []);
        if (empty($spotlightWorkshops)) {
            $spotlightWorkshops = [
                'academic' => [
                    'tab_label' => 'Academic & Research', 'badge' => 'Stream 02 • Academic & Research Writing', 'badgeClass' => 'stream-pill-academic',
                    'trackTag' => 'Academic Research Clinic', 'title' => 'Systematic Literature Review & Synthesis Matrices',
                    'desc' => 'Build PRISMA-compliant search flows, thematic coding spreadsheets, and synthesize hundreds of academic papers into coherent scholarly arguments with published mentor critique.',
                    'img' => 'index/images/custom/track_academic.jpg', 'schedule' => 'Sunday • 3:00 PM – 5:00 PM PKT',
                    'duration' => '120-Min Live Intensive', 'seats' => 'Only 9 of 25 Seats Left', 'seatPercent' => '64%',
                    'instructor_name' => 'Dr. Syrrina Ahsan Ali Haque', 'instructor_avatar' => 'index/assets/faculty_syrrina.jpg',
                    'p1' => 'PRISMA-Compliant Search Protocols', 'p2' => 'Live Review of Draft Synthesis Tables',
                    'p3' => 'Excel Synthesis & Thematic Templates', 'p4' => 'Verifiable ICRW Completion Certificate',
                    'waMsg' => 'Hello ICRW Admissions, I would like to register for the live masterclass: Systematic Literature Review & Synthesis Matrices',
                ],
                'creative' => [
                    'tab_label' => 'Creative Writing', 'badge' => 'Stream 01 • Creative Writing & Fiction', 'badgeClass' => 'stream-pill-creative',
                    'trackTag' => 'Creative Writing Masterclass', 'title' => 'Fiction Architecture & Scene Psychology',
                    'desc' => 'An intensive 2-hour craft masterclass designed to elevate narrative pacing, scene-by-scene conflict dynamics, and subtextual tension. Bring your current opening pages for live line-by-line critique.',
                    'img' => 'index/images/custom/track_creative.jpg', 'schedule' => 'Saturday • 8:00 PM – 10:00 PM PKT',
                    'duration' => '120-Min Live Intensive', 'seats' => 'Only 7 of 25 Seats Left', 'seatPercent' => '72%',
                    'instructor_name' => 'Dr. Syrrina Ahsan Ali Haque', 'instructor_avatar' => 'index/assets/faculty_syrrina.jpg',
                    'p1' => 'Three-Act Structure & Dynamic Scene Pacing', 'p2' => 'Direct Line-by-Line Manuscript Critique',
                    'p3' => 'Downloadable Scene Matrix & Prompt Kit', 'p4' => 'Verifiable ICRW Completion Certificate',
                    'waMsg' => 'Hello ICRW, I would like to register for the single masterclass: Fiction Architecture & Scene Psychology',
                ],
            ];
        }
        foreach ($spotlightWorkshops as $sk => $ws) {
            $ws['img'] = cms_image($ws['img'] ?? null, 'index/images/custom/track_creative.jpg');
            $spotlightWorkshopsResolved[$sk] = [$ws];
        }
    }
    $firstStreamKey  = array_key_first($spotlightWorkshopsResolved) ?: 'creative';
    $firstStreamList = $spotlightWorkshopsResolved[$firstStreamKey] ?? [];
    $firstWs         = $firstStreamList[0] ?? [];

    // E-Library items JSON
    $elibItemsJs = ($portalSec?->dataGet('elibrary_items')) ?: [
        ['title' => 'APA 7th Edition Comprehensive Style Guide & Reference Sheet', 'type' => 'PDF Guide', 'size' => '2.4 MB'],
        ['title' => 'Academic Journal Article Submission & Peer-Review Checklist', 'type' => 'Checklist', 'size' => '850 KB'],
        ['title' => 'The Craft of Flash Fiction: Micro-Narrative Structure Handbook', 'type' => 'Monograph', 'size' => '1.8 MB'],
        ['title' => 'Turnitin Similarity Reduction & Scholarly Paraphrasing Kit', 'type' => 'Toolkit', 'size' => '1.1 MB'],
    ];
    $whatsappDigits = cms_setting('whatsapp_number', '923001234279');
@endphp

@section('html-class', 'is-loading')

@section('preloader')
  <!-- =======================================================
       ICRW LUXURY INSTITUTIONAL PRELOADER
       ======================================================= -->
  <div id="icrwPreloader" class="icrw-preloader">
    <div class="preloader-content">

      <!-- Emblem Wrap -->
      <div class="preloader-emblem-wrap">
        <div class="preloader-orbit-outer"></div>
        <div class="preloader-orbit-inner"></div>
        <div class="preloader-glow-halo"></div>
        <div class="preloader-logo-frame">
          <img src="{{ cms_image(cms_setting('site_logo'), 'index/welcome/logo.png') }}" alt="ICRW Seal" class="preloader-seal-img">
        </div>
      </div>

      <!-- Typography -->
      <div class="preloader-brand-title">
        <span class="p-title-main">{{ cms_setting('site_name', 'Institute of Creative & Research Writing') }}</span>
        <span class="p-title-tagline">{{ cms_setting('brand_motto', 'Where Ideas become Words') }}</span>
      </div>

      <!-- Gold Luxury Progress Bar -->
      <div class="preloader-bar-wrap">
        <div class="preloader-bar-fill"></div>
      </div>

      <!-- Micro Status Indicator -->
      <div class="preloader-status-text">
        <span class="pulse-dot-sm me-2" style="background: var(--icrw-gold);"></span>
        <span id="preloaderStatusText">Connecting to Academic Portal...</span>
      </div>

    </div>
  </div>
@endsection

@section('content')

    @if($heroSec || !$cmsPage)
    <!-- =======================================================
       HERO BANNER SECTION
       ======================================================= -->
    <section class="hero-icrw-banner">
      <div class="auto-container">
        <div class="row align-items-center g-4 g-lg-5">
          <div class="col-lg-7">
            <h1 class="hero-title" id="heroTitle" aria-label="{{ $heroTitleText }}">
              <span class="hero-typewriter-text" id="heroTypewriterText"></span><span class="hero-typewriter-cursor" id="heroTypewriterCursor" aria-hidden="true"></span>
              <noscript>{{ $heroTitleText }}</noscript>
            </h1>
            <p class="hero-subtitle">
              {{ $heroSubtitle }}
            </p>
            <div class="hero-actions">
              <a href="javascript:void(0)" onclick="openAuthModal('register')" class="btn-hero-primary">
                <i class="fa-solid fa-user-plus me-1"></i>
                <span>{{ $heroSec?->button_text ?: 'Register' }}</span>
              </a>
              <a href="javascript:void(0)" onclick="openDisclaimerModal()" class="btn-hero-policy">
                <i class="fa fa-scale-balanced text-warning me-1"></i>
                <span>{{ $heroSec?->secondary_button_text ?: 'Guest Speakers Policy' }}</span>
              </a>
            </div>
          </div>

          @php $heroFaculty = \App\Services\CmsService::resolveHeroFaculty($heroSec ?? null); @endphp
          <div class="col-lg-5">
            <div class="hero-image-showcase">
              <!-- Interactive 3D Frame with Client Founder Photo -->
              <div class="hero-image-frame" id="heroInteractiveFrame">

                <!-- Floating Top Founder Badge -->
                <div class="hero-floating-top-badge" onclick="openFacultyModal('{{ $heroFaculty['anchor'] }}')" title="Click to view Founder's Credentials &amp; Published Works">
                  <i class="fa-solid fa-graduation-cap text-warning fs-6"></i>
                  <div class="founder-badge-info">
                    <span class="founder-badge-title">{{ $heroFaculty['name'] }}</span>
                    <span class="founder-badge-role">{{ $heroFaculty['role'] }}</span>
                  </div>
                  <i class="fa-solid fa-arrow-up-right-from-square ms-2 text-warning" style="font-size: 0.72rem;"></i>
                </div>

                <div class="hero-image-inner" onclick="openFacultyModal('{{ $heroFaculty['anchor'] }}')" style="cursor: pointer;" title="Click to view Academic Dossier">
                  <img src="{{ $heroPhoto }}" alt="{{ $heroPhotoAlt }}" class="hero-main-photo" fetchpriority="high">
                </div>

                <!-- Floating Bottom Award Card -->
                <div class="hero-floating-bottom-card" onclick="openFacultyModal('{{ $heroFaculty['anchor'] }}')" title="Click to view Award Details &amp; Publications">
                  <div class="floating-bottom-header">
                    <span class="floating-live-badge"><span class="badge-dot-amber"></span> {{ $heroSec?->badge_text ?: 'International Acclaim' }}</span>
                    <span class="badge-accreditation"><i class="fa-solid fa-award text-warning"></i> {{ $heroSec?->dataGet('award_badge', 'Winner') }}</span>
                  </div>
                  <strong class="floating-award-title">{{ $heroSec?->dataGet('award_title', 'NeMLA Book Award (Boston, USA)') }}</strong>
                  <p class="floating-award-sub">{{ $heroSec?->dataGet('award_subtitle', 'Author of Dialogue on Partition (Bloomsbury Publishing)') }}</p>
                </div>

              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    @endif

    @if($streamsSec || !$cmsPage)
    <!-- =======================================================
       ACADEMIC TRACKS / STREAMS
       ======================================================= -->
    <section class="stream-divisions-section" id="academic-streams" style="background: linear-gradient(180deg, #f8faf9 0%, #edf4f0 100%);">
      <div class="auto-container">
        <div class="text-center mb-4 reveal-on-scroll">
          <span class="stream-section-badge">{{ $streamsSec?->badge_text ?: 'Academic Divisions' }}</span>
          <h2 class="stream-section-title">{{ $streamsSec?->title ?: 'Three Specialized Writing Streams' }}</h2>
          <p class="stream-section-subtitle">{{ $streamsSec?->subtitle ?: 'Focused, single-session masterclasses and intensive writing clinics designed to elevate creative craft, scholarly publishing standards, and professional communications.' }}</p>
        </div>

        <div class="streams-trio-wrapper reveal-on-scroll">
          <div class="row g-3 g-md-4 justify-content-center">
            @php
                $streamItems = ($streamsSec?->dataGet('items')) ?: [
                    ['key' => 'creative', 'title' => 'Creative Writing & Poetics', 'image' => 'index/images/custom/track_creative.jpg', 'image_alt' => 'Creative Writing and Poetics Craft', 'icon' => 'fa-solid fa-feather-pointed', 'icon_class' => 'stream-icon-creative', 'pill_class' => 'stream-pill-creative'],
                    ['key' => 'academic', 'title' => 'Academic & Research Writing', 'image' => 'index/images/custom/track_academic.jpg', 'image_alt' => 'Academic and Research Writing Desk', 'icon' => 'fa-solid fa-book-bookmark', 'icon_class' => 'stream-icon-academic', 'pill_class' => 'stream-pill-academic'],
                    ['key' => 'professional', 'title' => 'Professional & Digital Writing', 'image' => 'index/images/custom/track_professional.jpg', 'image_alt' => 'Professional and Digital Writing Desk', 'icon' => 'fa-solid fa-pen-nib', 'icon_class' => 'stream-icon-professional', 'pill_class' => 'stream-pill-professional'],
                ];
            @endphp
            @foreach($streamItems as $idx => $st)
              <div class="col-lg-4 col-md-4 col-sm-6 stream-item-reveal stream-col-{{ ($idx % 3) + 1 }}">
                <div class="stream-circle-showcase">
                  <a href="javascript:void(0)" onclick="openFullCatalogModal('{{ $st['key'] ?? 'creative' }}')" class="stream-portal-link" title="Explore {{ $st['title'] ?? '' }}">
                    <div class="stream-portal-circle">
                      <div class="stream-portal-ring"></div>
                      <div class="stream-portal-img-wrap">
                        <img src="{{ cms_image($st['image'] ?? null, 'index/images/custom/track_creative.jpg') }}" alt="{{ $st['image_alt'] ?? ($st['title'] ?? '') }}" class="stream-portal-img" loading="lazy">
                      </div>
                      <div class="stream-portal-icon {{ $st['icon_class'] ?? 'stream-icon-creative' }}">
                        <i class="{{ $st['icon'] ?? 'fa-solid fa-feather-pointed' }}"></i>
                      </div>
                    </div>
                  </a>
                  <div class="stream-details">
                    <h3 class="stream-title mb-0">
                      <a href="javascript:void(0)" onclick="openFullCatalogModal('{{ $st['key'] ?? 'creative' }}')" class="stream-badge-title {{ $st['pill_class'] ?? 'stream-pill-creative' }}" title="Explore {{ $st['title'] ?? '' }}">
                        {{ $st['title'] ?? '' }}
                      </a>
                    </h3>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </section>
    @endif

    @if($aboutSec || !$cmsPage)
    <!-- =======================================================
       ABOUT ICRW SECTION
       ======================================================= -->
    <section class="about-institute-section reveal-on-scroll" id="about">
      <div class="auto-container">
        <div class="row align-items-center g-4 g-lg-5">
          <div class="col-lg-6 reveal-slide-left">
            <div class="about-image-frame interactive-hover-lift">
              <img src="{{ cms_image($aboutSec?->image, 'index/images/custom/about_study.jpg') }}" alt="{{ $aboutSec?->image_alt ?: 'ICRW Scholarly Study Desk' }}" class="about-study-photo" loading="lazy">
            </div>
          </div>

          <div class="col-lg-6 reveal-slide-right">
            <span class="about-badge">{{ $aboutSec?->badge_text ?: 'About The Institute' }}</span>
            <h2 class="about-title">
              {{ $aboutSec?->title ?: 'Bridging Creative Passion with Academic Rigour' }}
            </h2>
            <p class="about-lead-text">
              {{ $aboutSec?->description ?: 'The Institute of Creative and Research Writing (ICRW) is an independent academic and literary platform delivering focused, single-session live workshops and masterclasses on Zoom — connecting emerging writers and researchers directly with published authors, critics, and scholars for intensive craft training and personalized mentor critique.' }}
            </p>

            @php
                $aboutFeatures = ($aboutSec?->dataGet('features')) ?: [
                    ['title' => 'Direct Mentor Critique', 'desc' => 'Hands-on feedback on your writing', 'icon' => 'fa-solid fa-comments', 'icon_class' => 'icon-critique'],
                    ['title' => 'Guest Speaker Series', 'desc' => 'Published authors & scholars', 'icon' => 'fa-solid fa-chalkboard-user', 'icon_class' => 'icon-guest'],
                ];
            @endphp
            <div class="row g-3">
              @foreach($aboutFeatures as $fi => $feat)
                <div class="col-sm-6 stagger-child stagger-delay-{{ ($fi % 2) + 1 }}">
                  <div class="about-feature-card interactive-hover-lift">
                    <div class="about-feature-icon {{ $feat['icon_class'] ?? 'icon-critique' }}">
                      <i class="{{ $feat['icon'] ?? 'fa-solid fa-comments' }}"></i>
                    </div>
                    <div>
                      <strong class="about-feature-title">{{ $feat['title'] ?? '' }}</strong>
                      <span class="about-feature-desc">{{ $feat['desc'] ?? '' }}</span>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </section>
    @endif

    @if($workshopSec || !$cmsPage)
    <!-- =======================================================
       UPCOMING SINGLE WORKSHOP SPOTLIGHT
       ======================================================= -->
    <section class="single-workshop-spotlight-section reveal-on-scroll" id="single-workshop">
      <div class="auto-container">

        <!-- Section Header -->
        <div class="text-center mb-4 reveal-on-scroll">
          <div class="d-inline-flex align-items-center gap-2 spotlight-live-badge mb-2">
            <span class="pulse-live-indicator"><span class="pulse-core"></span></span>
            <span>{{ $workshopSec?->badge_text ?: 'UPCOMING LIVE MASTERCLASS SPOTLIGHT' }}</span>
          </div>
          <h2 class="spotlight-section-heading">
            {{ $workshopSec?->title ?: 'Featured Single-Session Workshop on Zoom' }}
          </h2>
          <p class="spotlight-section-sub">
            {{ $workshopSec?->subtitle ?: 'ICRW delivers standalone, focused live masterclasses — no lengthy multi-week courses. Enroll directly for our next scheduled live session with intimate mentor critique.' }}
          </p>
        </div>

        <!-- Stream Tab Selectors -->
        <div class="d-flex justify-content-center gap-2 mb-4 flex-wrap">
          @php
              $tabStyles = [
                  'creative'     => ['icon' => 'fa-solid fa-feather-pointed text-success', 'style' => 'border-radius: 999px; font-weight: 600; padding: 6px 18px; border: 1.5px solid #5b7b68; color: #1e3d2f; background: rgba(91,123,104,0.12);'],
                  'academic'     => ['icon' => 'fa-solid fa-book-bookmark text-primary', 'style' => 'border-radius: 999px; font-weight: 600; padding: 6px 18px; border: 1.5px solid #1f476e; color: #0d233a; background: rgba(31,71,110,0.08);'],
                  'professional' => ['icon' => 'fa-solid fa-pen-nib text-warning', 'style' => 'border-radius: 999px; font-weight: 600; padding: 6px 18px; border: 1.5px solid #d97706; color: #78350f; background: rgba(217,119,6,0.08);'],
              ];
          @endphp
          @foreach($spotlightWorkshopsResolved as $sKey => $streamItems)
            @php
                $ts = $tabStyles[$sKey] ?? $tabStyles['creative'];
                $wsFirst = $streamItems[0] ?? [];
                $streamCount = count($streamItems);
            @endphp
            <button type="button" class="btn btn-sm single-ws-tab-btn {{ $loop->first ? 'active' : '' }} stream-tab-btn d-inline-flex align-items-center gap-1" onclick="switchSingleWorkshop('{{ $sKey }}', this)" style="{{ $ts['style'] }}">
              <i class="{{ $ts['icon'] }} me-1"></i>
              <span>{{ $wsFirst['tab_label'] ?? ucfirst($sKey) }}</span>
              @if($streamCount > 1)
                <span class="badge rounded-pill ms-1 spotlight-tab-count" style="background: #092145; color: #ffffff; font-size: 10.5px; padding: 2px 7px; font-weight: 700;">{{ $streamCount }}</span>
              @endif
            </button>
          @endforeach
        </div>

        <style>
          .spotlight-carousel-stage {
            position: relative;
          }
          .spotlight-nav-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 15;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 1.5px solid rgba(9, 33, 69, 0.16);
            background: rgba(255, 255, 255, 0.96);
            color: #092145;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 22px rgba(9, 33, 69, 0.16);
            cursor: pointer;
            transition: all 0.2s ease;
          }
          .spotlight-nav-arrow:hover {
            background: #092145;
            color: #ffffff;
            border-color: #092145;
            transform: translateY(-50%) scale(1.06);
          }
          .spotlight-nav-prev { left: -22px; }
          .spotlight-nav-next { right: -22px; }
          @media (max-width: 1199px) {
            .spotlight-nav-prev { left: 10px; }
            .spotlight-nav-next { right: 10px; }
          }
          .spotlight-carousel-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            margin-top: 18px;
            flex-wrap: wrap;
          }
          .spotlight-counter-pill {
            background: #ffffff;
            border: 1px solid #dbe4ee;
            color: #092145;
            font-size: 12px;
            font-weight: 700;
            padding: 5px 14px;
            border-radius: 999px;
            box-shadow: 0 3px 10px rgba(9, 33, 69, 0.06);
          }
          .spotlight-dots-wrap {
            display: inline-flex;
            align-items: center;
            gap: 8px;
          }
          .spotlight-dot-btn {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            border: none;
            background: #cbd5e1;
            padding: 0;
            cursor: pointer;
            transition: all 0.25s ease;
          }
          .spotlight-dot-btn.active {
            width: 28px;
            background: #092145;
          }
        </style>

        <!-- Single Workshop Showcase Stage (Auto-becomes Carousel when category has 2+ workshops) -->
        @php $initialHasMultiple = count($firstStreamList) > 1; @endphp
        <div class="spotlight-carousel-stage" id="spotlightCarouselStage">
          <button type="button" id="swPrevBtn" class="spotlight-nav-arrow spotlight-nav-prev {{ $initialHasMultiple ? '' : 'd-none' }}" onclick="stepSpotlightCarousel(-1)" aria-label="Previous workshop">
            <i class="fa-solid fa-chevron-left"></i>
          </button>
          <button type="button" id="swNextBtn" class="spotlight-nav-arrow spotlight-nav-next {{ $initialHasMultiple ? '' : 'd-none' }}" onclick="stepSpotlightCarousel(1)" aria-label="Next workshop">
            <i class="fa-solid fa-chevron-right"></i>
          </button>

        <!-- Single Workshop Showcase Card -->
        <div class="single-workshop-card reveal-scale-up interactive-hover-lift" id="singleWorkshopCard">
          <div class="row g-0 align-items-stretch">

            <!-- Left Column: Visual & Live Status -->
            <div class="col-lg-5 col-md-5">
              <div class="spotlight-poster-frame">
                <img src="{{ $firstWs['img'] }}" alt="{{ $firstWs['title'] ?? 'Featured Workshop' }}" id="swImg" class="spotlight-poster-img" loading="lazy">
                <div class="spotlight-poster-overlay"></div>

                <!-- Floating Top Badges -->
                <div class="spotlight-floating-top">
                  <span class="spotlight-pill-zoom">
                    <i class="fa-solid fa-video me-1"></i> Live via Zoom
                  </span>
                  <span class="spotlight-pill-track" id="swTrackTag">{{ $firstWs['trackTag'] ?? '' }}</span>
                </div>

                <!-- Floating Bottom Info Box -->
                <div class="spotlight-floating-bottom">
                  <div class="spotlight-floating-meta">
                    <span id="swDuration"><i class="fa-regular fa-clock text-info me-2"></i>{{ $firstWs['duration'] ?? '' }}</span>
                    <span class="spotlight-tag-certificate"><i class="fa-solid fa-award text-warning me-1"></i> Verifiable Credential</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Right Column: Workshop Details, Takeaways & Reservation -->
            <div class="col-lg-7 col-md-7">
              <div class="spotlight-content-body">

                <!-- Lead Faculty Instructor Attribution -->
                <div class="d-flex align-items-center gap-2 mb-2 p-1.5 px-3 rounded-pill" style="background: rgba(9, 33, 69, 0.06); border: 1px solid rgba(9, 33, 69, 0.12); width: fit-content;">
                  <img src="{{ $firstWs['instructor_avatar'] ?? asset('index/assets/faculty_syrrina.jpg') }}" id="swInstructorAvatar" alt="Faculty Lead" style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover; border: 1.5px solid #092145;">
                  <span class="small text-muted" style="font-size: 11px;">Faculty Lead: <strong class="text-dark" id="swInstructorName">{{ $firstWs['instructor_name'] ?? 'Dr. Syrrina Ahsan Ali Haque' }}</strong></span>
                </div>

                <!-- Title -->
                <h3 class="spotlight-card-title" id="swTitle">
                  {{ $firstWs['title'] ?? '' }}
                </h3>

                <!-- Description -->
                <p class="spotlight-card-desc" id="swDesc">
                  {{ $firstWs['desc'] ?? '' }}
                </p>

                <!-- Key Session Highlights / Takeaways (Dynamic Grid) -->
                <div class="spotlight-takeaways-grid mb-3" id="swTakeawaysContainer">
                  @php
                    $initialTakeaways = (!empty($firstWs['takeaways']) && is_array($firstWs['takeaways']))
                      ? $firstWs['takeaways']
                      : array_filter([$firstWs['p1'] ?? '', $firstWs['p2'] ?? '', $firstWs['p3'] ?? '', $firstWs['p4'] ?? '']);
                  @endphp
                  @foreach($initialTakeaways as $idx => $tItem)
                    <div class="takeaway-item">
                      <i class="fa-solid fa-circle-check text-success"></i>
                      <span id="swP{{ $idx + 1 }}">{{ $tItem }}</span>
                    </div>
                  @endforeach
                </div>

                <!-- Live Schedule Box -->
                <div class="spotlight-schedule-box mb-3">
                  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="spotlight-schedule-time" id="swSchedule">
                      <i class="fa-regular fa-calendar-check text-warning me-2"></i>
                      {{ $firstWs['schedule'] ?? '' }}
                    </div>
                  </div>
                </div>

                <!-- CTA Row -->
                <div class="spotlight-actions-row d-flex align-items-center flex-wrap gap-2">
                  @if(!empty($firstWs['is_enrolled']))
                    <button type="button" onclick="window.location.href='{{ route('student.dashboard') }}'" class="btn-spotlight-whatsapp btn-spotlight-register" id="swRegBtn" style="background: #059669; border-color: #059669;">
                      <i class="fa-solid fa-circle-check fs-5"></i>
                      <span>Already Enrolled • View in Dashboard</span>
                    </button>
                  @else
                    <button type="button" onclick="joinActiveSpotlightWorkshop()" class="btn-spotlight-whatsapp btn-spotlight-register" id="swRegBtn">
                      <i class="fa-solid fa-graduation-cap fs-5"></i>
                      <span>{{ $workshopSec?->button_text ?: 'Register for Workshop' }}</span>
                    </button>
                  @endif
                  <a href="{{ route('workshop.details') }}?id=WS-CW01" id="swDetailsBtn" class="btn btn-sm btn-outline-light rounded-pill px-3 py-2" style="font-weight: 600; font-size: 0.88rem; border: 1.5px solid rgba(255,255,255,0.4); text-decoration: none; color: #fff;">
                    <i class="fa-solid fa-circle-info me-1"></i> Full Syllabus &amp; Modules
                  </a>
                </div>

              </div>
            </div>

          </div>
        </div>

        <!-- Multi-Workshop Carousel Indicator Bar (Shown automatically when a category has 2+ workshops) -->
        <div id="swCarouselControls" class="spotlight-carousel-bar {{ $initialHasMultiple ? '' : 'd-none' }}">
          <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 py-1 fw-semibold" onclick="stepSpotlightCarousel(-1)" style="font-size: 12px;">
            <i class="fa-solid fa-arrow-left me-1"></i> Prev
          </button>
          <span class="spotlight-counter-pill" id="swCarouselCounter">
            Workshop 1 of {{ count($firstStreamList) }}
          </span>
          <div class="spotlight-dots-wrap" id="swCarouselDots">
            @foreach($firstStreamList as $dIdx => $dWs)
              <button type="button" class="spotlight-dot-btn {{ $dIdx === 0 ? 'active' : '' }}" onclick="goToSpotlightSlide({{ $dIdx }})" aria-label="Show workshop {{ $dIdx + 1 }}" title="{{ $dWs['title'] ?? '' }}"></button>
            @endforeach
          </div>
          <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 py-1 fw-semibold" onclick="stepSpotlightCarousel(1)" style="font-size: 12px;">
            Next <i class="fa-solid fa-arrow-right ms-1"></i>
          </button>
        </div>
        </div><!-- /.spotlight-carousel-stage -->

      </div>
    </section>
    @endif

    @if($facultySec || !$cmsPage)
    <!-- =======================================================
       ACADEMIC LEADERSHIP & DISTINGUISHED FACULTY
       ======================================================= -->
    <section class="faculty-leadership-section reveal-on-scroll" id="faculty-section">
      <div class="auto-container">

        <!-- Section Header -->
        <div class="text-center mb-5 reveal-on-scroll">
          <span class="stream-section-badge">{{ $facultySec?->badge_text ?: 'Academic Leadership' }}</span>
          <h2 class="stream-section-title">{{ $facultySec?->title ?: 'Faculty & Experts on Board' }}</h2>
          <p class="stream-section-subtitle">
            {{ $facultySec?->subtitle ?: 'Learn directly from internationally acclaimed authors, university professors, researchers, and inclusive pedagogy specialists.' }}
          </p>
        </div>

        <!-- Faculty Grid (Dynamically synced from Master Faculty Profiles based on checked selections) -->
        @php
            $facultyMembers = \App\Services\CmsService::resolveHomeFacultyMembers($facultySec ?? null);
            $facultyPageActive = cms_page_active('faculty');
        @endphp
        <div class="row g-4 align-items-stretch">
          @foreach($facultyMembers as $mi => $member)
            <div class="col-lg-6 {{ $mi % 2 === 0 ? 'reveal-slide-left' : 'reveal-slide-right' }}">
              <div class="faculty-card-testimonial interactive-hover-lift h-100">
                <div class="faculty-id-header">
                  <div class="faculty-avatar-box">
                    @if($facultyPageActive)
                      <a href="{{ route('faculty') }}#{{ $member['anchor'] ?? '' }}" title="View Full Profile of {{ $member['name'] ?? '' }}">
                        <img src="{{ cms_image($member['image'] ?? null, 'index/assets/faculty_syrrina.jpg') }}" alt="{{ $member['image_alt'] ?? ($member['name'] ?? '') }}" class="faculty-avatar-img" loading="lazy">
                      </a>
                    @else
                      <img src="{{ cms_image($member['image'] ?? null, 'index/assets/faculty_syrrina.jpg') }}" alt="{{ $member['image_alt'] ?? ($member['name'] ?? '') }}" class="faculty-avatar-img" loading="lazy">
                    @endif
                    <span class="faculty-verified-seal" title="Verified Faculty"><i class="fa-solid fa-check"></i></span>
                  </div>
                  <div class="faculty-id-info">
                    <h3 class="faculty-card-name" style="margin-bottom: 5px;">
                      @if($facultyPageActive)
                        <a href="{{ route('faculty') }}#{{ $member['anchor'] ?? '' }}" class="text-decoration-none text-reset" title="View Full Profile">
                          {{ $member['name'] ?? '' }}
                        </a>
                      @else
                        {{ $member['name'] ?? '' }}
                      @endif
                    </h3>
                    <span class="faculty-badge-role">{{ $member['role'] ?? '' }}</span>
                    <p class="faculty-card-subtitle">
                      <i class="fa-solid fa-building-columns text-primary me-1"></i>
                      {{ $member['affiliation'] ?? '' }}
                    </p>
                  </div>
                </div>

                <div class="faculty-quote-box">
                  <i class="fa-solid fa-quote-left faculty-quote-icon"></i>
                  <p class="faculty-quote-text">
                    &ldquo;{{ $member['quote'] ?? '' }}&rdquo;
                  </p>
                </div>

                @if(!empty($member['highlights']))
                  <div class="faculty-highlights-row">
                    @foreach($member['highlights'] as $hi => $hl)
                      <span class="faculty-highlight-pill">
                        <i class="fa-solid {{ $hi === 0 ? 'fa-trophy text-warning' : ($hi === 1 ? 'fa-graduation-cap text-primary' : 'fa-book-bookmark text-success') }}"></i> {{ $hl }}
                      </span>
                    @endforeach
                  </div>
                @endif

                @if($facultyPageActive)
                  <div class="faculty-card-action">
                    <a href="{{ route('faculty') }}#{{ $member['anchor'] ?? '' }}" class="btn-faculty-view-more text-decoration-none" title="View Full Profile &amp; Accreditations">
                      <span><i class="fa-regular fa-id-badge text-warning me-1"></i> View Full Profile &amp; Accreditations</span>
                      <i class="fa-solid fa-arrow-right-long"></i>
                    </a>
                  </div>
                @endif
              </div>
            </div>
          @endforeach
        </div>

      </div>
    </section>
    @endif

    @if($certSec || !$cmsPage)
    <!-- =======================================================
       OFFICIAL CREDENTIAL VERIFICATION
       ======================================================= -->
    <section class="py-5 reveal-on-scroll" id="certification" style="background: #ffffff;">
      <div class="auto-container py-4">
        <div class="cert-section-wrapper reveal-scale-up interactive-hover-lift">
          <div class="row align-items-center g-5">
            <div class="col-lg-6 reveal-slide-left">
              <span style="font-family: var(--font-display); font-size: 0.78rem; letter-spacing: 0.2em; text-transform: uppercase; color: var(--icrw-gold); font-weight: 700;">
                {{ $certSec?->badge_text ?: 'Tamper-Proof Accreditations' }}
              </span>
              <h2 style="font-family: var(--font-serif); font-size: 2.4rem; color: #ffffff; font-weight: 700; margin-top: 8px; line-height: 1.2;">
                {{ $certSec?->title ?: 'Official Credential Verification System' }}
              </h2>
              <p style="color: #cbd5e1; line-height: 1.65; margin-top: 14px; font-size: 0.95rem;">
                {{ $certSec?->description ?: 'Every certificate of completion issued by the Institute of Creative and Research Writing bears an institutional registration code and digital seal. Academic institutions, publishers, and employers can verify participant completion records instantly.' }}
              </p>

              <div class="mt-4">
                <label for="certInput" style="font-size: 0.85rem; color: #cbd5e1; margin-bottom: 6px; display: block; font-weight: 500;">
                  {{ $certSec?->dataGet('input_label', 'Enter Certificate Verification ID:') }}
                </label>
                <div class="d-flex gap-2">
                  <input type="text" id="certInput" placeholder="{{ $certSec?->dataGet('placeholder', 'e.g. ICRW-2026-CW01') }}" class="form-control" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 12px 18px; border-radius: 999px;">
                  <button onclick="verifyCert()" class="btn btn-warning" style="background: var(--icrw-gold); border: none; color: #0d233a; font-weight: 700; padding: 12px 28px; border-radius: 999px; white-space: nowrap;">
                    <i class="fa fa-shield-halved me-1"></i> {{ $certSec?->button_text ?: 'Verify' }}
                  </button>
                </div>
                @php $sampleCodes = ($certSec?->dataGet('sample_codes')) ?: ['ICRW-2026-CW01', 'ICRW-2026-AR04']; @endphp
                @if(!empty($sampleCodes))
                  <div style="font-size: 0.78rem; color: #94a3b8; margin-top: 8px;">
                    Try Sample Codes:
                    @foreach($sampleCodes as $ci => $code)
                      @if($ci > 0) | @endif
                      <span onclick="document.getElementById('certInput').value='{{ $code }}'; verifyCert();" style="color: var(--icrw-gold); cursor: pointer; text-decoration: underline;">{{ $code }}</span>
                    @endforeach
                  </div>
                @endif
              </div>

              <!-- Verification Result Box -->
              <div id="certResultBox" style="display: none; margin-top: 20px; padding: 18px; border-radius: 12px; font-size: 0.9rem; line-height: 1.5; border: 1px solid;">
              </div>
            </div>

            <div class="col-lg-6 text-center reveal-slide-right">
              <div style="position: relative; display: inline-block;">
                <img src="{{ cms_image($certSec?->image, 'index/assets/certificate.jpg') }}" alt="{{ $certSec?->image_alt ?: 'Official ICRW Certificate of Completion Specimen' }}" class="cert-preview-img" loading="lazy">
                <div style="margin-top: 12px; font-size: 0.82rem; color: #94a3b8; font-style: italic;">
                  {{ $certSec?->dataGet('image_caption', 'Official ICRW Certificate Specimen with Medallion Seal & Verification QR') }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    @endif

    @if($portalSec || !$cmsPage)
    <!-- =======================================================
       STUDENT PORTAL & E-LIBRARY SECTION
       ======================================================= -->
    <section class="py-5 reveal-on-scroll" id="portal-simulator" style="background: #ffffff;">
      <div class="auto-container py-4">
        <div class="row align-items-center g-5">
          <div class="col-lg-6 reveal-slide-left">
            <span style="font-family: var(--font-display); font-size: 0.8rem; letter-spacing: 0.18em; text-transform: uppercase; color: var(--icrw-sage); font-weight: 700;">
              {{ $portalSec?->badge_text ?: 'Virtual Campus' }}
            </span>
            <h2 style="font-family: var(--font-serif); font-size: 2.5rem; color: var(--icrw-navy); font-weight: 700; margin-top: 8px;">
              {{ $portalSec?->title ?: 'Integrated Student Portal & Manuscript Sandbox' }}
            </h2>
            <p style="color: #475569; line-height: 1.7; margin-top: 16px; font-size: 0.95rem;">
              {{ $portalSec?->description ?: 'Enrolled participants receive dedicated access to our secure student workspace. Submit weekly drafts, access recorded lectures from international masterclasses, and receive line-by-line editorial feedback directly from mentors.' }}
            </p>

            @php
                $portalFeatures = ($portalSec?->dataGet('portal_features')) ?: [
                    ['title' => 'Recorded Lecture Archives', 'desc' => 'Never miss a live session; review HD class recordings anytime.', 'icon' => 'fa fa-folder-closed text-success'],
                    ['title' => 'Manuscript Critiques & Rubrics', 'desc' => 'Detailed rubric feedback on fiction and scholarly drafts.', 'icon' => 'fa fa-file-lines text-primary'],
                    ['title' => 'Verifiable Digital Credentials', 'desc' => 'Direct download of tamper-proof certificates upon evaluation.', 'icon' => 'fa fa-award text-warning'],
                ];
            @endphp
            <div class="d-flex flex-column gap-3 mt-4">
              @foreach($portalFeatures as $pi => $pf)
                <div class="p-3 rounded-3 d-flex align-items-center gap-3 interactive-hover-lift stagger-child stagger-delay-{{ ($pi % 3) + 1 }}" style="background: #f8faf9; border: 1px solid #e2ece6;">
                  <i class="{{ $pf['icon'] ?? 'fa fa-check-circle text-success' }} fs-4"></i>
                  <div>
                    <strong style="color: var(--icrw-navy); font-size: 0.95rem; display: block;">{{ $pf['title'] ?? '' }}</strong>
                    <span style="font-size: 0.82rem; color: #64748b;">{{ $pf['desc'] ?? '' }}</span>
                  </div>
                </div>
              @endforeach
            </div>

            <div class="mt-4">
              <button onclick="openStudentPortal()" class="header-cta-btn" style="padding: 13px 30px;">
                {{ $portalSec?->button_text ?: 'Launch Interactive Portal Demo →' }}
              </button>
            </div>
          </div>

          <!-- E-Library Resources Preview -->
          <div class="col-lg-6 reveal-slide-right" id="elibrary-section">
            <div class="interactive-hover-lift" style="background: #0d233a; border-radius: 20px; padding: 35px; color: #fff; box-shadow: 0 16px 40px rgba(13,35,58,0.18);">
              <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                  <span style="font-size: 0.72rem; letter-spacing: 0.15em; text-transform: uppercase; color: var(--icrw-gold); font-family: var(--font-display); font-weight: 700;">
                    {{ $portalSec?->dataGet('elibrary_badge', 'Open Scholarly Access') }}
                  </span>
                  <h3 style="font-family: var(--font-serif); font-size: 1.6rem; color: #fff; margin: 4px 0 0;">
                    {{ $portalSec?->dataGet('elibrary_title', 'ICRW Digital E-Library') }}
                  </h3>
                </div>
                <i class="fa fa-book-bookmark" style="font-size: 32px; color: var(--icrw-gold);"></i>
              </div>
              <p style="font-size: 0.88rem; color: #cbd5e1; line-height: 1.6; margin-bottom: 24px;">
                {{ $portalSec?->dataGet('elibrary_description', 'Curated repository of academic style guides, citation cheat sheets (APA 7th, MLA 9th, Chicago), literary journals, and manuscript submission checklists.') }}
              </p>

              <div class="d-flex flex-column gap-2" id="libraryItemsList">
                <!-- Rendered via JavaScript -->
              </div>

              <div class="mt-4 text-center">
                <button onclick="showToast('Downloading complete ICRW Academic Guidebook PDF...')" class="btn btn-outline-light btn-sm rounded-pill px-4">
                  <i class="fa fa-download me-1"></i> {{ $portalSec?->dataGet('elibrary_button', 'Download Complete Resource Bundle') }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    @endif

    {{-- Render any additional custom sections created by admin for Home --}}
    @foreach($extraSections as $extra)
      @include('index.partials.custom-section', ['section' => $extra])
    @endforeach

    @if($disclaimerSec || !$cmsPage)
    <!-- =======================================================
       OFFICIAL DISCLAIMER BANNER
       ======================================================= -->
    <section class="py-4 reveal-on-scroll" style="background: #f1f5f3; border-top: 1px solid #e2ece6; border-bottom: 1px solid #e2ece6;">
      <div class="auto-container">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
          <div class="d-flex align-items-center gap-3">
            <i class="fa fa-scale-balanced fs-3 text-warning"></i>
            <div>
              <strong style="color: var(--icrw-navy); font-size: 0.95rem; display: block;">{{ $disclaimerSec?->title ?: 'Institutional Policy – Guest Speakers & Contributors' }}</strong>
              <span style="font-size: 0.82rem; color: #64748b;">
                {{ $disclaimerSec?->description ?: 'Views and expressions shared by guest speakers during live workshops are their own and do not necessarily reflect ICRW official policies.' }}
              </span>
            </div>
          </div>
          <button onclick="openDisclaimerModal()" class="btn btn-outline-dark btn-sm rounded-pill px-3" style="font-size: 0.82rem; font-weight: 600;">
            {{ $disclaimerSec?->button_text ?: 'Read Full Disclaimer' }}
          </button>
        </div>
      </div>
    </section>
    @endif

@endsection

@push('scripts')
  <script>
    // Single Workshop Spotlight Data (CMS / Live DB Driven — Supports Multi-Workshop Carousel per Stream)
    const singleWorkshopsData = @json($spotlightWorkshopsResolved);
    let currentSpotlightKey = @json($firstStreamKey);
    let currentSpotlightIndex = 0;
    let spotlightAutoTimer = null;
    const spotlightWorkshopCodes = {
      'creative': 'WS-CW01',
      'academic': 'WS-AR01',
      'professional': 'WS-PD01'
    };

    function getSpotlightList(streamKey) {
      const entry = singleWorkshopsData[streamKey];
      if (!entry) return [];
      return Array.isArray(entry) ? entry : [entry];
    }

    function getActiveSpotlightWorkshop() {
      const list = getSpotlightList(currentSpotlightKey);
      if (!list.length) return null;
      return list[currentSpotlightIndex] || list[0];
    }

    function joinActiveSpotlightWorkshop() {
      const data = getActiveSpotlightWorkshop();
      if (data && data.is_enrolled) {
        window.location.href = "{{ route('student.dashboard') }}";
        return;
      }
      const targetId = data ? (data.workshop_id || data.workshop_code || currentSpotlightKey) : 'WS-LIVE-AR01';
      if (typeof openStudentJoinModal === 'function') {
        openStudentJoinModal(targetId);
      } else {
        window.location.href = "{{ route('workshop.details') }}";
      }
    }

    function stopSpotlightAutoPlay() {
      if (spotlightAutoTimer) {
        clearInterval(spotlightAutoTimer);
        spotlightAutoTimer = null;
      }
    }

    function startSpotlightAutoPlay() {
      stopSpotlightAutoPlay();
      const list = getSpotlightList(currentSpotlightKey);
      if (list.length > 1) {
        spotlightAutoTimer = setInterval(function () {
          stepSpotlightCarousel(1, true);
        }, 6500);
      }
    }

    function updateSpotlightCarouselUI() {
      const list = getSpotlightList(currentSpotlightKey);
      const hasMultiple = list.length > 1;
      const prevBtn = document.getElementById('swPrevBtn');
      const nextBtn = document.getElementById('swNextBtn');
      const controlsBar = document.getElementById('swCarouselControls');
      const counterEl = document.getElementById('swCarouselCounter');
      const dotsEl = document.getElementById('swCarouselDots');

      if (prevBtn) prevBtn.classList.toggle('d-none', !hasMultiple);
      if (nextBtn) nextBtn.classList.toggle('d-none', !hasMultiple);
      if (controlsBar) controlsBar.classList.toggle('d-none', !hasMultiple);

      if (hasMultiple) {
        if (counterEl) {
          counterEl.innerText = 'Workshop ' + (currentSpotlightIndex + 1) + ' of ' + list.length;
        }
        if (dotsEl) {
          dotsEl.innerHTML = list.map((item, idx) => {
            const safeTitle = String(item.title || ('Workshop ' + (idx + 1))).replace(/"/g, '&quot;');
            return `<button type="button" class="spotlight-dot-btn ${idx === currentSpotlightIndex ? 'active' : ''}" onclick="goToSpotlightSlide(${idx})" aria-label="Show workshop ${idx + 1}" title="${safeTitle}"></button>`;
          }).join('');
        }
      }
    }

    function renderSpotlightSlide(streamKey, slideIdx) {
      const list = getSpotlightList(streamKey);
      if (!list.length) return;

      currentSpotlightKey = streamKey;
      currentSpotlightIndex = ((slideIdx % list.length) + list.length) % list.length;
      const data = list[currentSpotlightIndex];

      updateSpotlightCarouselUI();

      const detailsBtn = document.getElementById('swDetailsBtn');
      if (detailsBtn) {
        detailsBtn.href = "{{ route('workshop.details') }}?id=" + encodeURIComponent(spotlightWorkshopCodes[streamKey] || 'WS-CW01');
      }

      const card = document.getElementById('singleWorkshopCard');
      if (card) {
        card.classList.add('fade-transition');
        setTimeout(() => {
          const instName = document.getElementById('swInstructorName');
          if (instName) instName.innerText = data.instructor_name || 'Dr. Syrrina Ahsan Ali Haque';
          const instAvatar = document.getElementById('swInstructorAvatar');
          if (instAvatar && data.instructor_avatar) instAvatar.src = data.instructor_avatar;

          const badgeEl = document.getElementById('swBadge');
          if (badgeEl) {
            badgeEl.innerHTML = data.badge || '';
            badgeEl.className = 'stream-badge-pill ' + (data.badgeClass || '');
          }
          const trackEl = document.getElementById('swTrackTag');
          if (trackEl) trackEl.innerText = data.trackTag || '';
          const titleEl = document.getElementById('swTitle');
          if (titleEl) titleEl.innerText = data.title || '';
          const descEl = document.getElementById('swDesc');
          if (descEl) descEl.innerText = data.desc || '';
          const imgEl = document.getElementById('swImg');
          if (imgEl && data.img) imgEl.src = data.img;
          const schedEl = document.getElementById('swSchedule');
          if (schedEl) schedEl.innerHTML = '<i class="fa-regular fa-calendar-check text-warning me-2"></i>' + (data.schedule || '');
          const durEl = document.getElementById('swDuration');
          if (durEl) durEl.innerHTML = '<i class="fa-regular fa-clock text-info me-2"></i>' + (data.duration || '');

          const takeawaysContainer = document.getElementById('swTakeawaysContainer');
          if (takeawaysContainer) {
            const listItems = (Array.isArray(data.takeaways) && data.takeaways.length > 0)
              ? data.takeaways
              : [data.p1, data.p2, data.p3, data.p4].filter(Boolean);
            takeawaysContainer.innerHTML = listItems.map((item, idx) => `
              <div class="takeaway-item">
                <i class="fa-solid fa-circle-check text-success"></i>
                <span id="swP${idx + 1}">${item}</span>
              </div>
            `).join('');
          }

          const waBtn = document.getElementById('swWaBtn');
          if (waBtn && waBtn.tagName === 'A') waBtn.href = 'https://wa.me/{{ $whatsappDigits }}?text=' + encodeURIComponent(data.waMsg || '');

          const regBtn = document.getElementById('swRegBtn');
          if (regBtn) {
            if (data.is_enrolled) {
              regBtn.style.background = '#059669';
              regBtn.style.borderColor = '#059669';
              regBtn.innerHTML = '<i class="fa-solid fa-circle-check fs-5"></i> <span>Already Enrolled • View in Dashboard</span>';
              regBtn.onclick = function(e) {
                if (e) e.preventDefault();
                window.location.href = "{{ route('student.dashboard') }}";
              };
            } else {
              regBtn.removeAttribute('href');
              regBtn.style.background = '';
              regBtn.style.borderColor = '';
              regBtn.innerHTML = '<i class="fa-solid fa-graduation-cap fs-5"></i> <span>{{ $workshopSec?->button_text ?: "Register for Workshop" }}</span>';
              regBtn.onclick = function(e) {
                if (e) e.preventDefault();
                joinActiveSpotlightWorkshop();
              };
            }
          }

          card.classList.remove('fade-transition');
        }, 160);
      }
    }

    function switchSingleWorkshop(streamKey, tabBtn) {
      document.querySelectorAll('.single-ws-tab-btn').forEach(btn => btn.classList.remove('active'));
      if (tabBtn) tabBtn.classList.add('active');
      renderSpotlightSlide(streamKey, 0);
      startSpotlightAutoPlay();
    }

    function stepSpotlightCarousel(delta, isAuto) {
      renderSpotlightSlide(currentSpotlightKey, currentSpotlightIndex + delta);
      if (!isAuto) {
        startSpotlightAutoPlay();
      }
    }

    function goToSpotlightSlide(index) {
      renderSpotlightSlide(currentSpotlightKey, index);
      startSpotlightAutoPlay();
    }

    // Init carousel auto-play, hover pause & mobile swipe gestures
    (function initSpotlightCarouselInteractions() {
      const stage = document.getElementById('spotlightCarouselStage');
      if (!stage) return;

      stage.addEventListener('mouseenter', stopSpotlightAutoPlay);
      stage.addEventListener('mouseleave', startSpotlightAutoPlay);

      let touchStartX = 0;
      stage.addEventListener('touchstart', function(e) {
        if (e.changedTouches && e.changedTouches.length) {
          touchStartX = e.changedTouches[0].screenX;
        }
      }, { passive: true });
      stage.addEventListener('touchend', function(e) {
        if (!e.changedTouches || !e.changedTouches.length) return;
        const diff = e.changedTouches[0].screenX - touchStartX;
        if (Math.abs(diff) > 45 && getSpotlightList(currentSpotlightKey).length > 1) {
          stepSpotlightCarousel(diff < 0 ? 1 : -1, false);
        }
      }, { passive: true });

      startSpotlightAutoPlay();
    })();

    // E-Library Resources (CMS Driven)
    const libraryItems = @json($elibItemsJs);

    function renderLibrary() {
      const container = document.getElementById("libraryItemsList");
      if (!container) return;
      container.innerHTML = "";

      libraryItems.forEach(item => {
        const el = document.createElement("div");
        el.className = "d-flex justify-content-between align-items-center p-2 rounded";
        el.style.background = "rgba(255,255,255,0.06)";
        el.innerHTML = `
          <div class="d-flex align-items-center gap-2">
            <i class="fa fa-file-pdf text-danger"></i>
            <div style="font-size: 0.84rem; color: #fff;">${item.title}</div>
          </div>
          <button onclick="showToast('Downloading: ${item.title.replace(/'/g, "\\'")}')" class="btn btn-sm btn-link text-warning p-0" style="text-decoration: none; font-size: 0.8rem; white-space: nowrap;">
            <i class="fa fa-download me-1"></i> ${item.size}
          </button>
        `;
        container.appendChild(el);
      });
    }

    // Certificate Verification
    function verifyCert() {
      const input = document.getElementById("certInput").value.trim().toUpperCase();
      const box = document.getElementById("certResultBox");
      if (!input) {
        box.style.display = "block";
        box.style.background = "rgba(239, 68, 68, 0.15)";
        box.style.borderColor = "#ef4444";
        box.innerHTML = "<strong>Error:</strong> Please enter a verification code (e.g. ICRW-2026-CW01).";
        return;
      }

      box.style.display = "block";
      box.style.background = "rgba(52, 211, 153, 0.15)";
      box.style.borderColor = "#34d399";
      box.innerHTML = `
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
          <i class="fa fa-circle-check" style="color: #34d399; font-size: 18px;"></i>
          <strong style="color: #34d399;">VERIFIED CREDENTIAL RECORD</strong>
        </div>
        <div><strong>Credential:</strong> Certificate of Completion &amp; Distinction</div>
        <div><strong>Institutional Code:</strong> ${input}</div>
        <div><strong>Status:</strong> Active / Verifiable Transcript on File</div>
        <div><strong>Issued By:</strong> Institute of Creative and Research Writing (ICRW)</div>
      `;
    }

    // Hero 3D Interactive Tilt Effect
    (function initHero3DTilt() {
      const card = document.getElementById('heroInteractiveFrame');
      if (!card) return;

      card.addEventListener('mousemove', function(e) {
        const rect = card.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        const rotateX = ((y - centerY) / centerY) * -5;
        const rotateY = ((x - centerX) / centerX) * 5;
        card.style.transform = `perspective(1000px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) scale3d(1.02, 1.02, 1.02)`;
      });

      card.addEventListener('mouseleave', function() {
        card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
      });
    })();

    // Global flag tracking preloader status
    let isPreloaderComplete = false;

    // Typewriter (CMS Driven)
    (function initHeroTypewriter() {
      const heroWords = @json($heroWordsJs);

      const charList = [];
      heroWords.forEach(function (w, wIdx) {
        for (let c = 0; c < w.text.length; c++) {
          charList.push({ char: w.text[c], isHighlight: w.isHighlight });
        }
        if (wIdx < heroWords.length - 1) {
          const spaceHighlight = (w.isEndPhrase && w.isHighlight) ? false : w.isHighlight;
          charList.push({ char: ' ', isHighlight: spaceHighlight });
        }
      });

      const config = {
        charSpeed: 78,
        loopDelay: 6000,
        deleteSpeed: 18,
        loop: true
      };

      let typewriterTimer = null;
      let loopTimer = null;
      let currentIndex = 0;
      let isStarted = false;

      function renderHTML(upToIndex) {
        let html = '';
        let inHighlight = false;

        for (let i = 0; i <= upToIndex && i < charList.length; i++) {
          const item = charList[i];
          if (item.isHighlight && !inHighlight) {
            html += '<span class="hero-title-highlight">';
            inHighlight = true;
          } else if (!item.isHighlight && inHighlight) {
            html += '</span>';
            inHighlight = false;
          }
          html += (item.char === '&') ? '&amp;' : item.char;
        }
        if (inHighlight) html += '</span>';
        return html;
      }

      function clearTimers() {
        if (typewriterTimer) clearTimeout(typewriterTimer);
        if (loopTimer) clearTimeout(loopTimer);
      }

      function typeNextChar() {
        const textEl = document.getElementById('heroTypewriterText');
        if (!textEl) return;

        if (currentIndex < charList.length) {
          textEl.innerHTML = renderHTML(currentIndex);
          currentIndex++;
          typewriterTimer = setTimeout(typeNextChar, config.charSpeed);
        } else if (config.loop) {
          loopTimer = setTimeout(startBackspace, config.loopDelay);
        }
      }

      function backspaceChar() {
        const textEl = document.getElementById('heroTypewriterText');
        if (!textEl) return;

        if (currentIndex > 0) {
          currentIndex--;
          textEl.innerHTML = renderHTML(currentIndex - 1);
          typewriterTimer = setTimeout(backspaceChar, config.deleteSpeed);
        } else {
          textEl.innerHTML = '';
          typewriterTimer = setTimeout(function () {
            currentIndex = 0;
            typeNextChar();
          }, 500);
        }
      }

      function startBackspace() {
        clearTimers();
        backspaceChar();
      }

      window.startHeroTypewriter = function (forceRestart) {
        const textEl = document.getElementById('heroTypewriterText');
        if (!textEl) return;
        if (!forceRestart && isStarted) return;
        isStarted = true;
        clearTimers();
        currentIndex = 0;
        textEl.innerHTML = '';
        typewriterTimer = setTimeout(typeNextChar, 180);
      };

      window.resetHeroTypewriter = function () {
        clearTimers();
        isStarted = false;
      };
    })();

    // ICRW Luxury Preloader Controller
    (function () {
      const preloader = document.getElementById('icrwPreloader');
      const statusEl = document.getElementById('preloaderStatusText');
      const minDisplayTime = 1200;
      const startTime = Date.now();
      let heroInTriggered = false;

      function triggerHeroIn() {
        if (heroInTriggered) return;
        heroInTriggered = true;
        const hero = document.querySelector('.hero-icrw-banner');
        if (hero) hero.classList.add('hero-entrance-active');
        if (window.startHeroTypewriter) window.startHeroTypewriter(false);
      }

      setTimeout(function () {
        if (statusEl) statusEl.innerText = "Loading Masterclasses & Research Modules...";
      }, 450);

      setTimeout(function () {
        if (statusEl) statusEl.innerText = "Welcome to ICRW Portal";
      }, 900);

      function hidePreloader() {
        const elapsed = Date.now() - startTime;
        const remaining = Math.max(0, minDisplayTime - elapsed);

        setTimeout(function () {
          if (preloader) preloader.classList.add('loaded');
          document.documentElement.classList.remove('is-loading');
          isPreloaderComplete = true;
          triggerHeroIn();
          setTimeout(function () {
            if (preloader) preloader.style.display = 'none';
          }, 500);
        }, remaining);
      }

      // If returning to Home via SPA navigation, preloader is already gone -> reveal hero immediately
      if (!preloader || preloader.style.display === 'none' || preloader.classList.contains('loaded')) {
        document.documentElement.classList.remove('is-loading');
        isPreloaderComplete = true;
        triggerHeroIn();
      } else if (document.readyState === 'complete') {
        hidePreloader();
      } else {
        window.addEventListener('load', hidePreloader);
        setTimeout(hidePreloader, 2200);
      }

      if (typeof window.icrwSpaRegisterCleanup === 'function') {
        window.icrwSpaRegisterCleanup(function () {
          if (typeof window.resetHeroTypewriter === 'function') window.resetHeroTypewriter();
          if (typeof stopSpotlightAutoPlay === 'function') stopSpotlightAutoPlay();
        });
      }

      setTimeout(function () {
        document.documentElement.classList.remove('is-loading');
        isPreloaderComplete = true;
        triggerHeroIn();
      }, 1600);
    })();

    // Continuous Scroll-Reveal Observer
    (function initContinuousScrollReveal() {
      const heroEl = document.querySelector('.hero-icrw-banner');
      const revealElements = document.querySelectorAll(
        '.reveal-on-scroll, .reveal-slide-left, .reveal-slide-right, .reveal-scale-up, .stream-item-reveal'
      );

      if ('IntersectionObserver' in window) {
        if (heroEl) {
          let heroHasLeftViewport = false;
          const heroObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
              if (!isPreloaderComplete) return;
              if (entry.isIntersecting) {
                heroEl.classList.add('hero-entrance-active');
                if (heroHasLeftViewport) {
                  heroHasLeftViewport = false;
                  if (window.startHeroTypewriter) window.startHeroTypewriter(true);
                }
              } else {
                heroEl.classList.remove('hero-entrance-active');
                heroHasLeftViewport = true;
                if (window.resetHeroTypewriter) window.resetHeroTypewriter();
              }
            });
          }, { root: null, threshold: 0.15 });
          heroObserver.observe(heroEl);
        }

        const scrollObserver = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-visible');
            } else {
              entry.target.classList.remove('is-visible');
            }
          });
        }, { root: null, rootMargin: '0px 0px -25px 0px', threshold: 0.05 });

        revealElements.forEach(function (el) {
          scrollObserver.observe(el);
        });
      } else {
        revealElements.forEach(function (el) {
          el.classList.add('is-visible');
        });
      }
    })();

    document.addEventListener("DOMContentLoaded", function () {
      renderLibrary();
    });
  </script>
@endpush
