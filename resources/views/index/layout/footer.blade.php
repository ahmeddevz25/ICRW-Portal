@php
    $siteLogo = cms_image(cms_setting('site_logo'), 'index/welcome/logo.png');
    $brandL1 = cms_setting('brand_line_1', 'Institute of Creative');
    $brandL2 = cms_setting('brand_line_2', 'and Research Writing');
    $brandMotto = cms_setting('brand_motto', 'Where Ideas become Words');
    $footerAbout = cms_setting('footer_about', 'An online educational platform dedicated to nurturing creativity, strengthening research skills, and connecting minds across borders. Online | Live & Interactive | Certification Provided.');
    $footerCopyright = cms_setting('footer_copyright', 'Institute of Creative and Research Writing (ICRW). All Rights Reserved.');
    $contactEmail = cms_setting('contact_email', 'icrwofficial@gmail.com');
    $contactPhone = cms_setting('contact_phone', '+92 (300) 123-4279');
    $whatsappDigits = cms_setting('whatsapp_number', '923001234279');
    $websiteUrl = cms_setting('website_url', 'https://www.icrw.net');
    $websiteDisplay = cms_setting('website_display', 'www.icrw.net');
    $socialFb = cms_setting('social_facebook', 'https://www.facebook.com/profile.php?id=61594750606831&sk=directory_intro');
    $socialIg = cms_setting('social_instagram', 'https://www.instagram.com/icrwofficial?igsh=ZDN1bTU2cGl4bzB6');
    $socialLi = cms_setting('social_linkedin', 'https://www.linkedin.com/company/institute-of-creative-and-research-writing/');
@endphp
<!-- =======================================================
     SITE FOOTER (UNIFIED LUXURY ACADEMIC FOOTER)
     ======================================================= -->
<footer class="main-footer reveal-on-scroll" id="siteFooter">
  <div class="bg-image zoom-two" style="background-image: url('{{ asset('index/images/background/4.jpg') }}'); opacity: 0.10;"></div>

  <!-- Widgets Section -->
  <div class="widgets-section">
    <div class="auto-container">
      <div class="row clearfix">

        <!-- Column 1: Brand & Identity -->
        <div class="footer-column col-xl-4 col-lg-5 col-md-12 col-sm-12 stagger-child stagger-delay-1">
          <div class="footer-widget about-widget">
            <a href="{{ route('home') }}" class="footer-brand-wrap text-decoration-none">
              <img src="{{ $siteLogo }}" alt="ICRW Seal" class="footer-brand-logo" loading="lazy">
              <div class="footer-brand-text">
                <span class="footer-brand-l1">{{ $brandL1 }}</span>
                <span class="footer-brand-l2">{{ $brandL2 }}</span>
                <span class="footer-brand-motto">{{ $brandMotto }}</span>
              </div>
            </a>
            <p class="footer-about-desc">
              {{ $footerAbout }}
            </p>
            <!-- Social Icons -->
            <ul class="footer-social-links">
              @if($socialFb)<li><a href="{{ $socialFb }}" target="_blank" rel="noopener" title="Facebook" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a></li>@endif
              @if($socialIg)<li><a href="{{ $socialIg }}" target="_blank" rel="noopener" title="Instagram" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a></li>@endif
              @if($socialLi)<li><a href="{{ $socialLi }}" target="_blank" rel="noopener" title="LinkedIn" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a></li>@endif
              @if($whatsappDigits)<li><a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" title="WhatsApp Admissions" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a></li>@endif
            </ul>
          </div>
        </div>

        <!-- Column 2: Institutional -->
        <div class="footer-column col-xl-2 col-lg-3 col-md-6 col-sm-6 stagger-child stagger-delay-2">
          <div class="footer-widget">
            <h4 class="footer-widget-heading">Institutional</h4>
            <ul class="footer-links-list">
              @if(cms_page_active('home'))
                <li><a href="{{ route('home') }}/">Home</a></li>
              @endif
              @if(cms_page_active('home') && cms_section_active('home', 'about_institute'))
                <li><a href="{{ request()->routeIs('home') ? '#about' : route('home').'/#about' }}">About ICRW</a></li>
              @endif
              @if(cms_page_active('faculty'))
                <li><a href="{{ route('faculty') }}">Faculty &amp; Leadership</a></li>
              @endif
              <li><a href="javascript:void(0)" onclick="openFullCatalogModal()">All Upcoming Workshops</a></li>
              @if(cms_page_active('home') && cms_section_active('home', 'certification'))
                <li><a href="{{ request()->routeIs('home') ? '#certification' : route('home').'/#certification' }}">Verify Certificate</a></li>
              @endif
              <li><a href="{{ request()->routeIs('home') ? '#home' : route('home').'/#home' }}" class="text-gold">Back to Top ↑</a></li>
            </ul>
          </div>
        </div>

        <!-- Column 3: Curriculum Tracks -->
        <div class="footer-column col-xl-3 col-lg-4 col-md-6 col-sm-6 stagger-child stagger-delay-3">
          <div class="footer-widget">
            <h4 class="footer-widget-heading">Curriculum Tracks</h4>
            <ul class="footer-links-list">
              <li><a href="javascript:void(0)" onclick="openFullCatalogModal()">Track 1: Creative Writing &amp; Fiction</a></li>
              <li><a href="javascript:void(0)" onclick="openFullCatalogModal()">Track 2: Academic &amp; Research</a></li>
              <li><a href="javascript:void(0)" onclick="openFullCatalogModal()">Track 3: Reading &amp; Critical Thinking</a></li>
              <li><a href="javascript:void(0)" onclick="openFullCatalogModal()">Track 4: Interdisciplinary Studies</a></li>
              <li><a href="javascript:void(0)" onclick="openFullCatalogModal()">Track 5: Specialised Writing &amp; IELTS</a></li>
              <li><a href="{{ route('home') }}#elibrary-section">Digital E-Library Resources</a></li>
            </ul>
          </div>
        </div>

        <!-- Column 4: Admissions & Contact -->
        <div class="footer-column col-xl-3 col-lg-6 col-md-12 col-sm-12 stagger-child stagger-delay-4">
          <div class="footer-widget contact-widget">
            <h4 class="footer-widget-heading">Admissions &amp; Contact</h4>
            <ul class="footer-contact-details">
              <li>
                <i class="fa fa-envelope text-warning"></i>
                <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
              </li>
              <li>
                <i class="fa-brands fa-whatsapp text-success"></i>
                <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener">{{ $contactPhone }}</a>
              </li>
              <li>
                <i class="fa-solid fa-globe text-info"></i>
                <a href="{{ $websiteUrl }}" target="_blank" rel="noopener">{{ $websiteDisplay }}</a>
              </li>
            </ul>

          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Footer Bottom Copyright & Policies -->
  <div class="footer-bottom-wrap">
    <div class="auto-container">
      <div class="footer-bottom-inner">
        <div class="copyright-info">
          © {{ date('Y') }} {{ $footerCopyright }}
          <span class="tagline-highlight">{{ $brandMotto }}.</span>
        </div>
        <div class="footer-legal-links">
          <a href="javascript:void(0)" onclick="openDisclaimerModal()">Guest Speakers Disclaimer</a>
          <span class="sep">•</span>
          <a href="javascript:void(0)" onclick="openFullCatalogModal()">Workshops Directory</a>
          <span class="sep">•</span>
          <a href="{{ request()->routeIs('home') ? '#about' : route('home').'/#about' }}">About Us</a>
        </div>
      </div>
    </div>
  </div>
</footer>
