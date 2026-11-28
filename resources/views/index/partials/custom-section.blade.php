<section class="py-5 reveal-on-scroll" id="section-{{ $section->section_key }}" style="background: #ffffff; border-top: 1px solid #eef2f0;">
  <div class="auto-container py-3">
    <div class="row align-items-center g-4 g-lg-5">
      @if($section->imageUrl())
        <div class="col-lg-5">
          <img src="{{ $section->imageUrl() }}" alt="{{ $section->image_alt ?: ($section->title ?: $section->name) }}"
               class="img-fluid rounded-4 shadow-sm w-100" style="object-fit: cover; max-height: 420px;" loading="lazy">
        </div>
      @endif

      <div class="{{ $section->imageUrl() ? 'col-lg-7' : 'col-12' }}">
        @if($section->badge_text)
          <span class="stream-section-badge">{{ $section->badge_text }}</span>
        @endif

        @if($section->title)
          <h2 class="stream-section-title mt-2 mb-3">{{ $section->title }}</h2>
        @endif

        @if($section->subtitle)
          <p class="lead text-muted mb-3" style="font-size: 1.05rem;">{{ $section->subtitle }}</p>
        @endif

        @if($section->description)
          <div style="color: #334155; line-height: 1.75; font-size: 0.96rem;">
            {!! nl2br(e($section->description)) !!}
          </div>
        @endif

        @php $items = $section->dataGet('custom_items', []); @endphp
        @if(!empty($items))
          <div class="row g-3 mt-3">
            @foreach($items as $item)
              <div class="col-md-6">
                <div class="p-3 rounded-3 h-100" style="background: #f8faf9; border: 1px solid #e2ece6;">
                  <div class="d-flex align-items-start gap-2">
                    <i class="{{ $item['icon'] ?? 'fa-solid fa-star' }} text-warning mt-1"></i>
                    <div>
                      <strong class="d-block" style="color: var(--icrw-navy);">{{ $item['title'] ?? '' }}</strong>
                      <span class="small text-muted">{{ $item['body'] ?? '' }}</span>
                    </div>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        @endif

        @if($section->button_text || $section->secondary_button_text)
          <div class="d-flex flex-wrap gap-2 mt-4">
            @if($section->button_text)
              <a href="{{ $section->button_link ?: '#' }}" class="header-cta-btn">{{ $section->button_text }}</a>
            @endif
            @if($section->secondary_button_text)
              <a href="{{ $section->secondary_button_link ?: '#' }}" class="btn btn-outline-dark rounded-pill px-4">{{ $section->secondary_button_text }}</a>
            @endif
          </div>
        @endif
      </div>
    </div>
  </div>
</section>
