@php
    $siteLogo = cms_image(cms_setting('site_logo'), 'index/welcome/logo.png');
    $brandL1 = cms_setting('brand_line_1', 'Institute of Creative');
    $brandL2 = cms_setting('brand_line_2', 'and Research Writing');
    $brandMotto = cms_setting('brand_motto', 'Where Ideas become Words');
    $contactEmail = cms_setting('contact_email', 'icrwofficial@gmail.com');
    $contactPhone = cms_setting('contact_phone', '+92 (300) 123-4279');
    $whatsappDigits = cms_setting('whatsapp_number', '923001234279');
    $socialFb = cms_setting('social_facebook', 'https://www.facebook.com/profile.php?id=61594750606831&sk=directory_intro');
    $socialIg = cms_setting('social_instagram', 'https://www.instagram.com/icrwofficial?igsh=ZDN1bTU2cGl4bzB6');
    $socialLi = cms_setting('social_linkedin', 'https://www.linkedin.com/company/institute-of-creative-and-research-writing/');

    $showHome         = cms_page_active('home');
    $showFaculty      = cms_page_active('faculty');
    $showAbout        = $showHome && cms_section_active('home', 'about_institute');
    $showElibrary     = $showHome && cms_section_active('home', 'portal_simulator');
    $showVerification = $showHome && cms_section_active('home', 'certification');
    $showWorkshopCta  = $showHome && cms_section_active('home', 'workshop_spotlight');
    $customNavPages   = cms_custom_nav_pages();
@endphp
<!-- =======================================================
     MAIN HEADER (STICKY & REFINED DROPDOWN)
     ======================================================= -->
<header class="main-header header-style-one" id="home">
  <div class="main-box">

    <!-- Logo Box -->
    <div class="logo-box">
      <a href="{{ route('home') }}" class="header-brand-link" title="{{ cms_setting('site_name', 'Institute of Creative and Research Writing') }}">
        <img src="{{ $siteLogo }}" alt="ICRW Seal">
        <div class="header-brand-text">
          <span class="brand-line-1">{{ $brandL1 }}</span>
          <span class="brand-line-2">{{ $brandL2 }}</span>
          <span class="brand-motto">{{ $brandMotto }}</span>
        </div>
      </a>
    </div>

    <!-- Navigation Outer -->
    <div class="nav-outer">
      <nav class="nav main-menu">
        <ul class="navigation">
          @if($showHome)
            <li class="{{ request()->routeIs('home') ? 'current' : '' }}"><a href="{{ route('home') }}/">Home</a></li>
          @endif
          @if($showAbout)
            <li><a href="{{ request()->routeIs('home') ? '#about' : route('home').'/#about' }}">About Us</a></li>
          @endif
          @if($showFaculty)
            <li class="{{ request()->routeIs('faculty') ? 'current' : '' }}"><a href="{{ route('faculty') }}">Faculty</a></li>
          @endif
          @if($showElibrary)
            <li><a href="{{ request()->routeIs('home') ? '#elibrary-section' : route('home').'/#elibrary-section' }}">E-Library</a></li>
          @endif
          @if($showVerification)
            <li><a href="{{ request()->routeIs('home') ? '#certification' : route('home').'/#certification' }}">Verification</a></li>
          @endif
          @foreach($customNavPages as $navPage)
            <li class="{{ request()->is('page/' . $navPage->slug) ? 'current' : '' }}">
              <a href="{{ route('cms.page.show', $navPage->slug) }}">{{ $navPage->title }}</a>
            </li>
          @endforeach
        </ul>
      </nav>

      <!-- Outer Box (Auth Buttons & Mobile Toggler) -->
      <div class="outer-box">
        @if($showWorkshopCta)
          <a href="{{ request()->routeIs('home') ? '#single-workshop' : route('home').'/#single-workshop' }}" class="header-cta-btn d-none d-xl-inline-flex">
            Upcoming Workshop
          </a>
          <div class="header-nav-divider d-none d-xl-block"></div>
        @endif
        
        <!-- Student / User Auth Controls -->
        @auth
          @if(auth()->user()->isSuperAdmin() || auth()->user()->hasRole(['academic-admin', 'auditor']))
            <a href="{{ route('admin.dashboard') }}" class="header-auth-btn header-login-btn text-decoration-none" title="Admin Console">
              <i class="fa-solid fa-gauge-high"></i> <span>Console</span>
            </a>
          @else
            <a href="{{ route('student.dashboard') }}" class="header-auth-btn header-login-btn text-decoration-none" title="My Student Portal">
              <i class="fa-solid fa-graduation-cap"></i> <span>{{ Str::limit(auth()->user()->name, 12) }}</span>
            </a>
          @endif
          <form action="{{ route('student.logout') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="header-auth-btn header-register-btn" title="Sign Out" style="background: rgba(220, 53, 69, 0.15); border-color: rgba(220, 53, 69, 0.35); color: #f87171;">
              <i class="fa-solid fa-arrow-right-from-bracket"></i> <span class="d-none d-xxl-inline">Logout</span>
            </button>
          </form>
        @else
          <button type="button" onclick="openAuthModal('login')" class="header-auth-btn header-login-btn" title="Sign In">
            <i class="fa-regular fa-user"></i> <span>Login</span>
          </button>
          <button type="button" onclick="openAuthModal('register')" class="header-auth-btn header-register-btn" title="Register New Student Account">
            <i class="fa-solid fa-user-plus"></i> <span>Register</span>
          </button>
        @endauth

        <!-- Mobile Nav Toggler -->
        <div class="mobile-nav-toggler" onclick="openMobileMenu()"><i class="fa fa-bars"></i></div>
      </div>
    </div>

  </div>

  <!-- Mobile Menu Drawer -->
  <div class="mobile-menu" id="customMobileMenu">
    <div class="menu-backdrop" onclick="closeMobileMenu()" role="button" aria-label="Close menu backdrop"></div>
    <nav class="menu-box">
      <div class="upper-box">
        <div class="nav-logo">
          <a href="{{ route('home') }}" onclick="closeMobileMenu()" class="d-flex align-items-center gap-2 text-decoration-none">
            <img src="{{ $siteLogo }}" alt="ICRW Seal" style="height: 44px; width: 44px; object-fit: contain;">
            <span style="font-family: var(--font-serif); font-size: 1.1rem; color: #fff; font-weight: 700;">ICRW</span>
          </a>
        </div>
        <div class="close-btn" onclick="closeMobileMenu()"><i class="fa fa-times"></i></div>
      </div>

      <!-- Mobile Student Auth Action Box -->
      <div class="mobile-auth-box p-3" style="background: rgba(255, 255, 255, 0.05); border-radius: 12px; margin: 12px 18px 16px; border: 1px solid rgba(255, 255, 255, 0.1);">
        <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: var(--icrw-gold); font-weight: 700; margin-bottom: 8px;">
          Student Virtual Campus
        </div>
        @auth
          <div class="d-flex align-items-center justify-content-between">
            <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.dashboard') : route('student.dashboard') }}" onclick="closeMobileMenu()" class="btn btn-warning btn-sm rounded-pill text-dark fw-bold">
              <i class="fa-solid fa-graduation-cap me-1"></i> My Portal
            </a>
            <form action="{{ route('student.logout') }}" method="POST" class="d-inline">
              @csrf
              <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">
                <i class="fa-solid fa-arrow-right-from-bracket me-1"></i> Logout
              </button>
            </form>
          </div>
        @else
          <div class="d-flex gap-2">
            <button type="button" onclick="closeMobileMenu(); openAuthModal('login');" class="btn btn-outline-light btn-sm w-50 rounded-pill" style="font-weight: 600; font-size: 13px;">
              <i class="fa-regular fa-user me-1"></i> Login
            </button>
            <button type="button" onclick="closeMobileMenu(); openAuthModal('register');" class="btn btn-warning btn-sm w-50 rounded-pill text-dark" style="font-weight: 700; font-size: 13px; background: var(--icrw-gold); border-color: var(--icrw-gold);">
              <i class="fa-solid fa-user-plus me-1"></i> Register
            </button>
          </div>
        @endauth
      </div>

      <ul class="navigation clearfix">
        <li><a href="javascript:void(0)" onclick="closeMobileMenu(); openStudentPortal();" style="color: var(--icrw-gold) !important; font-weight: 700;"><i class="fa-solid fa-video me-1"></i> Live Zoom &amp; Recordings</a></li>
        @if($showHome)
          <li><a href="{{ route('home') }}/" onclick="closeMobileMenu()">Home</a></li>
        @endif
        @if($showAbout)
          <li><a href="{{ request()->routeIs('home') ? '#about' : route('home').'/#about' }}" onclick="closeMobileMenu()">About Us</a></li>
        @endif
        @if($showFaculty)
          <li><a href="{{ route('faculty') }}" onclick="closeMobileMenu()">Faculty &amp; Leadership</a></li>
        @endif
        @if($showElibrary)
          <li><a href="{{ request()->routeIs('home') ? '#elibrary-section' : route('home').'/#elibrary-section' }}" onclick="closeMobileMenu()">E-Library</a></li>
        @endif
        @if($showVerification)
          <li><a href="{{ request()->routeIs('home') ? '#certification' : route('home').'/#certification' }}" onclick="closeMobileMenu()">Certificate Verification</a></li>
        @endif
        @foreach($customNavPages as $navPage)
          <li><a href="{{ route('cms.page.show', $navPage->slug) }}" onclick="closeMobileMenu()">{{ $navPage->title }}</a></li>
        @endforeach
      </ul>
      <ul class="contact-list-one">
        <li>
          <div class="contact-info-box">
            <i class="fa-solid fa-phone"></i>
            <span class="title">WhatsApp Admissions</span>
            <a href="https://wa.me/{{ $whatsappDigits }}">{{ $contactPhone }}</a>
          </div>
        </li>
        <li>
          <div class="contact-info-box">
            <i class="fa-solid fa-envelope"></i>
            <span class="title">Official Email</span>
            <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
          </div>
        </li>
      </ul>
      <ul class="social-links d-flex gap-3 justify-content-center p-3">
        @if($socialFb)<li><a href="{{ $socialFb }}" target="_blank" rel="noopener" aria-label="Facebook" style="color: #fff; font-size: 18px;"><i class="fa-brands fa-facebook-f"></i></a></li>@endif
        @if($socialIg)<li><a href="{{ $socialIg }}" target="_blank" rel="noopener" aria-label="Instagram" style="color: #fff; font-size: 18px;"><i class="fa-brands fa-instagram"></i></a></li>@endif
        @if($socialLi)<li><a href="{{ $socialLi }}" target="_blank" rel="noopener" aria-label="LinkedIn" style="color: #fff; font-size: 18px;"><i class="fa-brands fa-linkedin-in"></i></a></li>@endif
      </ul>
    </nav>
  </div>
</header>
<!-- End Main Header -->
