<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $cmsPage->title ?? 'Page' }} — Temporarily Unavailable | ICRW</title>
    <link rel="icon" type="image/png" href="{{ cms_image(cms_setting('site_favicon'), 'index/welcome/logo.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #06162e 0%, #092145 60%, #153452 100%);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #fff;
            padding: 24px;
        }
        .card {
            max-width: 520px;
            width: 100%;
            text-align: center;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(197, 168, 105, 0.35);
            border-radius: 20px;
            padding: 44px 36px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
            backdrop-filter: blur(10px);
        }
        .logo {
            width: 78px;
            height: 78px;
            object-fit: contain;
            background: #fff;
            border-radius: 50%;
            padding: 6px;
            border: 2px solid #c5a869;
            margin-bottom: 20px;
        }
        .badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #c5a869;
            margin-bottom: 10px;
        }
        h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            margin: 0 0 12px;
            font-weight: 700;
        }
        p {
            color: #cbd5e1;
            font-size: 0.94rem;
            line-height: 1.65;
            margin: 0 0 26px;
        }
        .btn {
            display: inline-block;
            padding: 11px 26px;
            border-radius: 999px;
            background: #c5a869;
            color: #06162e;
            font-weight: 700;
            font-size: 0.88rem;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="card">
        <img src="{{ cms_image(cms_setting('site_logo'), 'index/welcome/logo.png') }}" alt="ICRW Seal" class="logo">
        <div class="badge">Scheduled Content Update</div>
        <h1>{{ $cmsPage->title ?? 'This Page' }} is Temporarily Offline</h1>
        <p>
            The Institute of Creative and Research Writing (ICRW) is currently updating this page.
            Please check back shortly or contact our admissions team at
            <strong style="color: #fff;">{{ cms_setting('contact_email', 'icrwofficial@gmail.com') }}</strong>.
        </p>
        @if(($cmsPage->slug ?? '') !== 'home')
            <a href="{{ route('home') }}" class="btn">Return to Home</a>
        @endif
    </div>
</body>
</html>
