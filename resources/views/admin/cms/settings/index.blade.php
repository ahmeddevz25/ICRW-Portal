@extends('admin.layouts')
@section('title', 'Global Site Settings & SEO Console')

@section('content')
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <div class="layout-page">
            <div class="container-xxl flex-grow-1 container-p-y" style="padding-top: 1.5rem;">

                {{-- Page Header --}}
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                    <div>
                        <h4 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2">
                            <i class="bx bx-cog text-primary fs-3"></i>
                            Global Site Settings &amp; SEO Console
                        </h4>
                        <p class="text-muted small mb-0">Control brand identity, official payment accounts, contact numbers, social links, and global search engine defaults.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('sitemap') }}" target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="bx bx-sitemap me-1"></i> View Sitemap XML
                        </a>
                        <a href="{{ url('/robots.txt') }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                            <i class="bx bx-bot me-1"></i> View robots.txt
                        </a>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <form action="{{ route('cms.settings.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                        <div class="card-header bg-light border-bottom py-3">
                            <ul class="nav nav-pills gap-2" role="tablist">
                                <li class="nav-item">
                                    <button type="button" class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#tabGeneral">
                                        <i class="bx bx-building me-1"></i> Brand &amp; Identity
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tabContact">
                                        <i class="bx bx-phone me-1"></i> Contact &amp; Social
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tabSeo">
                                        <i class="bx bx-search-alt me-1"></i> Global SEO &amp; Analytics
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tabPayment">
                                        <i class="bx bx-wallet me-1"></i> Fee &amp; Payment Accounts
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <div class="card-body p-4">
                            <div class="tab-content p-0">

                                {{-- TAB 1: Brand & General --}}
                                <div class="tab-pane fade show active" id="tabGeneral">
                                    <div class="row g-3">
                                        @foreach(($groupedSettings['general'] ?? []) as $setting)
                                            <div class="{{ $setting->type === 'textarea' ? 'col-12' : 'col-md-6' }}">
                                                <label class="form-label fw-semibold">{{ $setting->label }}</label>
                                                @if($setting->type === 'textarea')
                                                    <textarea name="settings[{{ $setting->key }}]" class="form-control" rows="3">{{ $setting->value }}</textarea>
                                                @elseif($setting->type === 'image')
                                                    <div class="d-flex align-items-center gap-3">
                                                        @if($setting->value)
                                                            <img src="{{ cms_image($setting->value) }}" alt="{{ $setting->label }}" class="rounded border p-1 bg-white" style="height: 56px; width: 56px; object-fit: contain;">
                                                        @endif
                                                        <input type="file" name="setting_files[{{ $setting->key }}]" class="form-control" accept="image/*">
                                                    </div>
                                                @else
                                                    <input type="text" name="settings[{{ $setting->key }}]" class="form-control" value="{{ $setting->value }}">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- TAB 2: Contact & Social --}}
                                <div class="tab-pane fade" id="tabContact">
                                    <div class="row g-3">
                                        @foreach(($groupedSettings['contact'] ?? []) as $setting)
                                            <div class="{{ $setting->type === 'textarea' ? 'col-12' : 'col-md-6' }}">
                                                <label class="form-label fw-semibold">{{ $setting->label }}</label>
                                                @if($setting->type === 'textarea')
                                                    <textarea name="settings[{{ $setting->key }}]" class="form-control" rows="3">{{ $setting->value }}</textarea>
                                                @else
                                                    <input type="text" name="settings[{{ $setting->key }}]" class="form-control" value="{{ $setting->value }}">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- TAB 3: Global SEO --}}
                                <div class="tab-pane fade" id="tabSeo">
                                    <div class="alert alert-info small mb-4">
                                        <i class="bx bx-info-circle me-1"></i>
                                        These global SEO defaults act as intelligent fallbacks whenever a page doesn't define its own meta title, description, or OG image.
                                    </div>
                                    <div class="row g-3">
                                        @foreach(($groupedSettings['seo'] ?? []) as $setting)
                                            <div class="{{ $setting->type === 'textarea' ? 'col-12' : 'col-md-6' }}">
                                                <label class="form-label fw-semibold">{{ $setting->label }}</label>
                                                @if($setting->type === 'textarea')
                                                    <textarea name="settings[{{ $setting->key }}]" class="form-control" rows="2">{{ $setting->value }}</textarea>
                                                @elseif($setting->type === 'image')
                                                    <div class="d-flex align-items-center gap-3">
                                                        @if($setting->value)
                                                            <img src="{{ cms_image($setting->value) }}" alt="Default OG" class="rounded border" style="height: 60px; max-width: 110px; object-fit: cover;">
                                                        @endif
                                                        <input type="file" name="setting_files[{{ $setting->key }}]" class="form-control" accept="image/*">
                                                    </div>
                                                @else
                                                    <input type="text" name="settings[{{ $setting->key }}]" class="form-control" value="{{ $setting->value }}">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- TAB 4: Fee & Payment Accounts --}}
                                <div class="tab-pane fade" id="tabPayment">
                                    <div class="alert alert-success small mb-4">
                                        <i class="bx bx-check-shield me-1"></i>
                                        These official accounts are automatically displayed to students inside the <strong>Join Masterclass</strong> popup and in the automated <strong>Confirmation &amp; Payment Email</strong>.
                                    </div>
                                    <div class="row g-3">
                                        @foreach(($groupedSettings['payment'] ?? []) as $setting)
                                            <div class="{{ $setting->type === 'textarea' ? 'col-12' : 'col-md-6' }}">
                                                <label class="form-label fw-semibold">{{ $setting->label }}</label>
                                                @if($setting->type === 'textarea')
                                                    <textarea name="settings[{{ $setting->key }}]" class="form-control" rows="3">{{ $setting->value }}</textarea>
                                                @else
                                                    <input type="text" name="settings[{{ $setting->key }}]" class="form-control font-monospace" value="{{ $setting->value }}">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                            </div>
                        </div>

                        @can_perm('settings.edit')
                            <div class="card-footer bg-light border-top py-3 d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary px-4 fw-bold">
                                    <i class="bx bx-save me-1"></i> Save Site Settings &amp; SEO
                                </button>
                            </div>
                        @endcan_perm
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

@endsection
