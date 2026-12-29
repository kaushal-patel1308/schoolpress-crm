<!DOCTYPE html>
<html class="h-full" data-kt-theme="true" data-kt-theme-mode="light" dir="ltr" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title inertia>{{ \App\Models\Setting::getValue('school_name', 'Intranet SAME-PARIS') }}</title>
    @php
        $customFavicon = \App\Models\Setting::getValue('site_favicon');
        $faviconHref   = !empty($customFavicon) ? asset($customFavicon) : asset('favicon.svg');
    @endphp
    <link id="app-favicon" rel="icon" href="{{ $faviconHref }}" />
    <link id="app-favicon-icon" rel="shortcut icon" href="{{ !empty($customFavicon) ? asset($customFavicon) : asset('favicon.ico') }}" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link href="{{ asset('assets/portal/vendors/keenicons/styles.bundle.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/portal/css/styles.css') }}" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="antialiased flex h-full text-base text-foreground bg-background demo1 kt-sidebar-fixed kt-header-fixed">
    <script>
        (function () {
            var mode = localStorage.getItem('kt-theme') || 'light';
            if (mode === 'system') {
                mode = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.classList.add(mode);
        })();
    </script>

    @inertia

    <script src="{{ asset('assets/portal/js/core.bundle.js') }}"></script>
    <script src="{{ asset('assets/portal/vendors/ktui/ktui.min.js') }}"></script>
    <script src="{{ asset('assets/portal/vendors/fullcalendar/index.global.min.js') }}"></script>
    <script src="{{ asset('assets/portal/js/layouts/demo1.js') }}"></script>
</body>
</html>
