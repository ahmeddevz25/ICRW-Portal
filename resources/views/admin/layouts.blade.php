<!DOCTYPE html>
<html lang="en" class="light-style layout-menu-fixed" dir="ltr" data-theme="theme-default" data-assets-path="../assets/"
    data-template="vertical-menu-template-free">
@include('admin.layout.heads')

<body>
    @include('admin.layout.header')
    @include('admin.layout.sidebar')
    <div id="icrw-spa-container" data-spa-mode="admin">
        @yield('content')
    </div>
    @include('admin.layout.footer')
    @include('admin.layout.script')
    <script src="{{ asset('js/icrw-spa.js') }}?v=1.0"></script>
    <div id="icrw-spa-scripts">
        <script data-spa-skip>window.icrwSpaCaptureStart && window.icrwSpaCaptureStart();</script>
        @stack('scripts')
        <script data-spa-skip>window.icrwSpaCaptureEnd && window.icrwSpaCaptureEnd();</script>
    </div>
</body>

</html>
