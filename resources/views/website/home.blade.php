<!DOCTYPE html>
<html class="h-full" data-kt-theme="true" data-kt-theme-mode="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $settings['school_name'] ?? 'Intranet SAME-PARIS' }}</title>
    @php
        $faviconHref = !empty($settings['site_favicon']) ? asset($settings['site_favicon']) : asset('favicon.svg');
    @endphp
    <link rel="icon" href="{{ $faviconHref }}" />
    <link rel="shortcut icon" href="{{ !empty($settings['site_favicon']) ? asset($settings['site_favicon']) : asset('favicon.ico') }}" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href="{{ asset('assets/portal/vendors/keenicons/styles.bundle.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/portal/css/styles.css') }}" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <!-- Top Nav -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                @if(!empty($settings['site_logo']))
                    <img src="{{ asset($settings['site_logo']) }}" alt="{{ $settings['school_name'] ?? 'Intranet SAME-PARIS' }}" class="h-9 w-auto max-w-[160px] object-contain rounded shrink-0" />
                @else
                    <div class="size-9 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold text-lg shrink-0">
                        S
                    </div>
                @endif
                <div>
                    <div class="font-bold text-slate-900 leading-tight">{{ $settings['school_name'] ?? 'Intranet SAME-PARIS' }}</div>
                    <div class="text-xs text-slate-500">{{ $settings['school_slogan'] ?? '' }}</div>
                </div>
            </div>
            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
                <a href="#about" class="hover:text-blue-600">À propos</a>
                <a href="#programs" class="hover:text-blue-600">Programmes</a>
                <a href="#events" class="hover:text-blue-600">Événements</a>
                <a href="#contact" class="hover:text-blue-600">Contact</a>
            </nav>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="kt-btn kt-btn-primary">
                        <i class="ki-filled ki-element-11"></i> Accéder à l'Intranet
                    </a>
                @else
                    <a href="{{ route('admin.login') }}" class="kt-btn kt-btn-primary">
                        <i class="ki-filled ki-entrance-left"></i> Connexion Portail
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="bg-gradient-to-br from-slate-900 via-blue-950 to-slate-900 text-white py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-12 items-center">
            <div>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-500/20 text-blue-200 text-xs font-semibold mb-4 border border-blue-400/30">
                    Portail Officiel & Intranet Étudiant
                </span>
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
                    {{ $settings['website_hero_title'] ?? 'Bienvenue à SAME-PARIS' }}
                </h1>
                <p class="mt-4 text-lg text-slate-300 leading-relaxed">
                    {{ $settings['website_hero_subtitle'] ?? "École Supérieure de Management, Marketing Digital & Entrepreneuriat." }}
                </p>
                <div class="mt-8 flex flex-wrap gap-4">
                    <a href="{{ route('admin.login') }}" class="kt-btn kt-btn-primary px-6 py-3 text-base">
                        Accéder à l'espace Admin / Étudiant
                    </a>
                    <a href="#programs" class="px-6 py-3 rounded-lg border border-slate-600 text-slate-200 hover:bg-white/10 font-medium text-base">
                        Découvrir les formations
                    </a>
                </div>
            </div>
            <div class="bg-white/10 backdrop-blur border border-white/15 rounded-2xl p-6 grid grid-cols-2 gap-4">
                <div class="bg-white/10 rounded-xl p-4">
                    <div class="text-2xl font-bold text-blue-300">{{ $classes->count() }}+</div>
                    <div class="text-sm text-slate-300 mt-1">Classes & Promotions</div>
                </div>
                <div class="bg-white/10 rounded-xl p-4">
                    <div class="text-2xl font-bold text-emerald-300">{{ $subjects->count() }}+</div>
                    <div class="text-sm text-slate-300 mt-1">Matières & Modules</div>
                </div>
                <div class="bg-white/10 rounded-xl p-4 col-span-2">
                    <div class="font-semibold text-white">Intranet Unifié</div>
                    <div class="text-sm text-slate-300 mt-1">Emploi du temps, notes pondérées par coefficients, présences, événements ciblés et justificatifs de paiement.</div>
                </div>
            </div>
        </div>
    </section>

    <!-- About -->
    <section id="about" class="py-16 bg-white border-b border-slate-200">
        <div class="max-w-5xl mx-auto px-4 text-center">
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">À propos de l'établissement</h2>
            <p class="mt-4 text-slate-600 text-lg leading-relaxed">
                {{ $settings['website_about_text'] ?? '' }}
            </p>
        </div>
    </section>

    <!-- Programs / Subjects -->
    <section id="programs" class="py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 mb-8">Programmes & Enseignements</h2>
            <div class="grid md:grid-cols-3 gap-6">
                @foreach($classes as $cls)
                    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs">
                        <div class="text-xs font-semibold uppercase text-blue-600">{{ $cls->code ?: 'Programme' }}</div>
                        <h3 class="text-lg font-bold text-slate-900 mt-1">{{ $cls->name }}</h3>
                        <p class="text-sm text-slate-500 mt-2">{{ $cls->subjects_count }} module(s) rattaché(s)</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Public Events -->
    @if($publicEvents->count())
    <section id="events" class="py-16 bg-white border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 mb-8">Événements à venir</h2>
            <div class="grid md:grid-cols-2 gap-6">
                @foreach($publicEvents as $ev)
                    <div class="rounded-xl border border-slate-200 p-5 flex items-start gap-4">
                        <div class="px-3 py-2 rounded-lg bg-blue-50 text-blue-700 font-bold text-center shrink-0">
                            <div class="text-lg">{{ $ev->start_at->format('d') }}</div>
                            <div class="text-xs uppercase">{{ $ev->start_at->format('M') }}</div>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900">{{ $ev->title }}</h3>
                            <p class="text-sm text-slate-600 mt-1">{{ $ev->description }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- Contact Footer -->
    <footer id="contact" class="bg-slate-900 text-slate-300 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between gap-6">
            <div>
                <div class="font-bold text-white text-lg">{{ $settings['school_name'] ?? 'Intranet SAME-PARIS' }}</div>
                <div class="text-sm mt-1">{{ $settings['website_contact_address'] ?? 'Paris, France' }}</div>
            </div>
            <div class="text-sm space-y-1">
                <div>Email : {{ $settings['website_contact_email'] ?? '' }}</div>
                <div>Téléphone : {{ $settings['website_contact_phone'] ?? '' }}</div>
            </div>
            <div>
                <a href="{{ route('admin.login') }}" class="kt-btn kt-btn-primary">Connexion Intranet (/admin)</a>
            </div>
        </div>
    </footer>
</body>
</html>
