@extends('index.layout')

@php
    $heroSec     = cms_section($sections ?? null, 'faculty_hero');
    $profilesSec = cms_section($sections ?? null, 'faculty_profiles');
    $visitingSec = cms_section($sections ?? null, 'visiting_faculty');

    $coreKeys = ['faculty_hero', 'faculty_profiles', 'visiting_faculty'];
    $extraSections = ($sections ?? collect())->filter(fn($s) => !in_array($s->section_key, $coreKeys, true));
    $profiles = ($profilesSec?->dataGet('profiles')) ?: [];
@endphp

@push('styles')
  <link rel="stylesheet" href="{{ asset('index/css/faculty.css?v=2.0') }}">
@endpush

@section('content')

  @if($heroSec || !$cmsPage)
  <!-- Page Hero Banner -->
  <section class="hero-section" style="padding: 70px 0 50px;">
    <div class="hero-bg-overlay"></div>
    <div class="container text-center" style="max-width: 860px; margin: 0 auto; text-align: center; position: relative; z-index: 2;">
      <span class="hero-badge-tag">
        <span class="pulse"></span>
        <span>{{ $heroSec?->badge_text ?: 'Distinguished Academic Leadership' }}</span>
      </span>
      <h1 class="hero-title" style="font-size: clamp(2rem, 3.5vw, 2.9rem); margin-bottom: 16px;">
        {{ $heroSec?->title ?: 'Faculty & Experts on Board' }}
      </h1>
      <p class="hero-subtitle" style="font-size: 1.05rem; margin-bottom: 24px;">
        {{ $heroSec?->subtitle ?: '"The Institute brings together internationally acclaimed writers, poets, scholars, researchers, professors, educationists, and special needs experts."' }}
      </p>
      <p style="color: #b0d8c2; font-size: 0.88rem; font-style: italic;">
        {{ $heroSec?->description ?: 'Bringing World-Class Authors and Research Supervisors Directly Into Your Classroom' }}
      </p>
    </div>
  </section>
  @endif

  <!-- Leadership Detailed Section -->
  <section class="section-py" style="background: #ffffff;">
    <div class="container" style="max-width: 1100px;">

      @if($profilesSec || !$cmsPage)
        @foreach($profiles as $pi => $profile)
          <div class="faculty-spotlight-card card-3d-interactive" id="{{ $profile['anchor'] ?? ('faculty-' . $pi) }}" style="margin-bottom: 40px; padding: 36px;">
            <div class="faculty-header-row" style="align-items: flex-start; gap: 28px;">
              <div class="faculty-photo-wrap" style="width: 140px; height: 180px; border-radius: 16px;">
                <img src="{{ cms_image($profile['image'] ?? null, 'index/assets/faculty_syrrina.jpg') }}" alt="{{ $profile['image_alt'] ?? ($profile['name'] ?? '') }}" loading="{{ $pi === 0 ? 'eager' : 'lazy' }}">
              </div>
              <div class="faculty-meta">
                <h2 class="faculty-name-highlight">
                  <span>{{ $profile['name'] ?? '' }}</span>
                  <span class="faculty-verified-badge" title="Verified Distinguished Faculty"><i class="fa-solid fa-circle-check"></i></span>
                </h2>
                <div class="faculty-role-pill-wrap">
                  <span class="faculty-role-badge-prominent">
                    <i class="fa-solid {{ $pi === 0 ? 'fa-award' : 'fa-laptop-code' }}" style="color: {{ $pi === 0 ? '#d4af37' : '#0284c7' }}; font-size: 0.95rem;"></i>
                    <span>{{ $profile['role'] ?? '' }}</span>
                  </span>
                </div>
                <p class="faculty-affiliations" style="font-size: 0.9rem; line-height: 1.65;">
                  @if(!empty($profile['position_heading']))
                    <strong style="color: #0d233a; font-weight: 700; font-size: 0.96rem; display: block; margin-bottom: 4px;">{{ $profile['position_heading'] }}</strong>
                  @endif
                  {{ $profile['affiliations'] ?? '' }}
                </p>
              </div>
            </div>

            @if(!empty($profile['bio']))
              <div style="font-size: 0.9rem; color: var(--text-body); line-height: 1.7; margin: 20px 0;">
                @foreach(array_filter(preg_split('/\R\R+/', trim($profile['bio']))) as $para)
                  <p style="margin-bottom: 12px;">{{ $para }}</p>
                @endforeach
              </div>
            @endif

            @if(!empty($profile['publications']))
              <div class="faculty-books-box" style="padding: 20px;">
                <div class="faculty-books-title" style="font-size: 0.85rem; margin-bottom: 12px;">
                  <span><i class="fa-solid fa-book-open me-1" style="color: var(--icrw-sage);"></i> {{ $profile['list_heading'] ?? 'Published Books & Literary Works:' }}</span>
                </div>
                <ul class="faculty-books-list" style="font-size: 0.85rem; gap: 10px;">
                  @foreach($profile['publications'] as $pub)
                    <li>
                      <span class="bullet" style="color: var(--icrw-sage); font-size: 1rem;">✦</span>
                      <span>{{ $pub }}</span>
                    </li>
                  @endforeach
                </ul>
              </div>
            @endif
          </div>
        @endforeach
      @endif

      @if($visitingSec || !$cmsPage)
      <!-- Section: Visiting Faculty & Scholars Panel -->
      <div style="background: var(--bg-card-subtle); border: 1px solid var(--border-subtle); border-radius: 16px; padding: 32px; text-align: center;">
        <span class="section-tag">{{ $visitingSec?->badge_text ?: 'Global Collaboration' }}</span>
        <h3 style="font-family: var(--font-serif); font-size: 1.4rem; color: var(--icrw-navy); margin-bottom: 10px;">
          {{ $visitingSec?->title ?: 'Distinguished Guest Authors & Visiting Scholars' }}
        </h3>
        <p style="max-width: 780px; margin: 0 auto 24px; font-size: 0.88rem; color: var(--text-muted); line-height: 1.6;">
          {{ $visitingSec?->description ?: 'In addition to core leadership, ICRW collaborates with guest novelists, PEN awardees, British Council master trainers, Cambridge assessors, and journal peer-reviewers across South Asia, the UK, and North America.' }}
        </p>
        <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
          <a href="{{ $visitingSec?->button_link ?: (route('home') . '#single-workshop') }}" class="btn btn-primary">{{ $visitingSec?->button_text ?: 'Browse Workshop Offerings' }}</a>
          <a href="{{ $visitingSec?->secondary_button_link ?: ('mailto:' . cms_setting('contact_email', 'icrwofficial@gmail.com')) }}" class="btn btn-secondary">{{ $visitingSec?->secondary_button_text ?: 'Apply as a Visiting Guest Speaker' }}</a>
        </div>
      </div>
      @endif

    </div>
  </section>

  @foreach($extraSections as $extra)
    @include('index.partials.custom-section', ['section' => $extra])
  @endforeach

@endsection
