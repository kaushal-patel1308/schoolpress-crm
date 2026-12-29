<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $page->title }} — {{ $settings['school_name'] ?? 'Intranet SAME-PARIS' }}</title>
    @if(!empty($page->meta_description))
        <meta name="description" content="{{ $page->meta_description }}" />
    @endif
    @php
        $faviconHref = !empty($settings['site_favicon']) ? asset($settings['site_favicon']) : asset('favicon.svg');
    @endphp
    <link rel="icon" href="{{ $faviconHref }}" />
    <link rel="shortcut icon" href="{{ !empty($settings['site_favicon']) ? asset($settings['site_favicon']) : asset('favicon.ico') }}" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href="{{ asset('assets/portal/vendors/keenicons/styles.bundle.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/portal/css/styles.css') }}" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <base href="{{ url('/') }}/" />
    <style>
        body { font-family: 'Inter', sans-serif; margin: 0; background: #ffffff; color: #0f172a; }
        {!! $page->css_content !!}
    </style>
</head>
<body class="antialiased flex flex-col min-h-screen bg-white text-slate-900">
    <!-- Dynamic School Navigation -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 text-decoration-none">
                @if(!empty($settings['site_logo']))
                    <img src="{{ asset($settings['site_logo']) }}" alt="{{ $settings['school_name'] ?? 'Intranet SAME-PARIS' }}" class="h-9 w-auto max-w-[160px] object-contain rounded shrink-0" />
                @else
                    <div class="size-9 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-base shrink-0">
                        SP
                    </div>
                @endif
                <div>
                    <div class="font-bold text-slate-900 leading-tight">{{ $settings['school_name'] ?? 'Intranet SAME-PARIS' }}</div>
                    <div class="text-xs text-slate-500 hidden sm:block">{{ $settings['school_slogan'] ?? '' }}</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium">
                @foreach($navPages as $nav)
                    <a
                        href="{{ $nav->is_homepage ? route('home') : route('website.page', $nav->slug) }}"
                        class="{{ $nav->id === $page->id ? 'text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600' }}"
                    >
                        {{ $nav->title }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="kt-btn kt-btn-primary kt-btn-sm">
                        <i class="ki-filled ki-element-11"></i> Accéder à l'Intranet
                    </a>
                @else
                    <a href="{{ route('admin.login') }}" class="kt-btn kt-btn-primary kt-btn-sm">
                        <i class="ki-filled ki-entrance-left"></i> Connexion Portail
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- GrapesJS Designed Page Body -->
    <main class="flex-1">
        {!! $page->html_content !!}
    </main>

    <!-- School Footer -->
    <footer class="bg-slate-900 text-slate-300 py-10 px-4 border-t border-slate-800">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-4 text-sm">
            <div>
                <div class="font-bold text-white">{{ $settings['school_name'] ?? 'Intranet SAME-PARIS' }}</div>
                <div class="text-xs text-slate-400 mt-1">{{ $settings['website_contact_address'] ?? 'Paris, France' }}</div>
            </div>
            <div class="flex flex-wrap items-center gap-5 text-xs text-slate-400">
                @if(!empty($settings['website_contact_email']))
                    <span>{{ $settings['website_contact_email'] }}</span>
                @endif
                @if(!empty($settings['website_contact_phone']))
                    <span>{{ $settings['website_contact_phone'] }}</span>
                @endif
                <span>&copy; {{ date('Y') }} {{ $settings['school_name'] ?? 'SAME-PARIS' }}</span>
            </div>
        </div>
    </footer>
</body>
</html>
