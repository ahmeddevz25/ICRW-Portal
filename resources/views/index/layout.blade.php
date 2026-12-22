<!DOCTYPE html>
<html lang="en" class="@yield('html-class', '')">
<head>
    @include('index.layout.heads')
</head>
<body class="@yield('body-class', '')">

    @yield('preloader')

    <div class="page-wrapper">
        @include('index.layout.header')

        <main id="icrw-spa-container" data-spa-mode="public">
            @yield('content')
        </main>

        @include('index.layout.footer')
    </div>

    @include('index.layout.modals')

    {{-- Global Student Workshop Join Modal --}}
    @include('index.partials.join-modal')

    <div id="icrw-spa-modals">
        @stack('modals')
    </div>

    @include('index.layout.script')
    <script src="{{ asset('js/icrw-spa.js') }}?v=1.0"></script>
    <div id="icrw-spa-scripts">
        <script data-spa-skip>window.icrwSpaCaptureStart && window.icrwSpaCaptureStart();</script>
        @stack('scripts')
        <script data-spa-skip>window.icrwSpaCaptureEnd && window.icrwSpaCaptureEnd();</script>
    </div>

</body>
</html>
