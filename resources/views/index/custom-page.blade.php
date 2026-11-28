@extends('index.layout')

@section('title', $cmsPage->meta_title ?: $cmsPage->title)
@section('meta_description', $cmsPage->meta_description ?: '')

@section('content')
  <!-- Dynamic Page Hero Header -->
  <section style="background: linear-gradient(135deg, #06162e 0%, #092145 60%, #153452 100%); padding: 90px 0 60px; color: #fff;">
    <div class="auto-container text-center">
      <nav aria-label="Breadcrumb" class="mb-3" style="font-size: 0.85rem; color: #cbd5e1;">
        <a href="{{ route('home') }}" style="color: #c5a869; text-decoration: none;">Home</a>
        <span class="mx-2">/</span>
        <span>{{ $cmsPage->title }}</span>
      </nav>
      <h1 style="font-family: var(--font-serif); font-size: clamp(2rem, 4vw, 3rem); font-weight: 700; color: #fff;">
        {{ $cmsPage->title }}
      </h1>
      @if($cmsPage->meta_description)
        <p style="max-width: 720px; margin: 12px auto 0; color: #cbd5e1; font-size: 1rem;">
          {{ $cmsPage->meta_description }}
        </p>
      @endif
    </div>
  </section>

  @forelse($sections as $section)
    @include('index.partials.custom-section', ['section' => $section])
  @empty
    <section class="py-5 text-center">
      <div class="auto-container py-5">
        <p class="text-muted">Content for this page is being curated.</p>
      </div>
    </section>
  @endforelse
@endsection
