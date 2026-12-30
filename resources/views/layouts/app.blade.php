<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Home') — {{ company_name() }}</title>
    <meta name="description" content="@yield('meta_description', cms_text('seo_meta_description', company_name() . ' offers inspected self-drive cars, chauffeur-driven vehicles, Sri Lanka driving permits, and fixed-fare airport transfers across Colombo, Kandy, and BIA Airport.'))">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', 'Home') — {{ company_name() }}">
    <meta property="og:description" content="@yield('meta_description', cms_text('seo_meta_description', company_name() . ' — Self-drive and chauffeur car rentals across Sri Lanka with transparent pricing and real-time availability.'))">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @php $defaultOgImg = cms_media('hero_desktop_image', 'images/site/hero/hero-car.webp')['url']; @endphp
    <meta property="og:image" content="@yield('og_image', $defaultOgImg)">
    <link rel="icon" type="image/svg+xml" href="{{ cms_favicon_url() }}">
    <link rel="apple-touch-icon" href="{{ cms_favicon_url() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
    @stack('schema')
</head>
<body class="customer-theme min-h-screen flex flex-col bg-[#F4F5F7] text-[#181D23] antialiased"
      x-data="{ mobileNav: false, showTopBtn: false }"
      @scroll.window="showTopBtn = window.scrollY > 420">
    @if(\App\Services\WebsiteContentService::isPreviewMode())
        <div class="bg-[#181D23] text-white border-b border-white/15 px-4 py-2 text-[12.5px] no-print">
            <div class="mx-auto flex w-full flex-wrap items-center justify-between gap-2 sm:px-2 lg:px-6">
                <div class="flex items-center gap-2">
                    <span class="inline-block h-2 w-2 rounded-full bg-[#2563EB]"></span>
                    <span class="font-semibold">CMS Draft Preview Mode</span>
                    <span class="text-slate-300 hidden sm:inline">— Only visible to authorized administrators. Public visitors still see the published version.</span>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('admin.website.publish-all') }}">
                        @csrf
                        <button type="submit" class="rounded-md bg-white px-3 py-1 text-[12px] font-semibold text-[#181D23] hover:bg-slate-100">Publish Drafts Live</button>
                    </form>
                    <a href="{{ url()->current() }}" class="rounded-md border border-white/25 px-3 py-1 text-[12px] text-white hover:bg-white/10">Exit Preview</a>
                </div>
            </div>
        </div>
    @endif
    <!-- Clean Commercial Sticky Navbar (Preserving Car365 Logo & Charcoal Theme) -->
    <header class="sticky top-0 z-40 border-b border-[#E5E7EB] bg-white/95 backdrop-blur-md no-print">
        <div class="mx-auto flex h-[68px] w-full items-center justify-between gap-3 px-4 sm:px-6 lg:px-10">
            <!-- Car365 Logo -->
            <a href="{{ route('home') }}" class="flex items-center shrink-0">
                <img src="{{ cms_logo_url() }}" alt="{{ company_name() }} — Car Rental Management System" class="h-11 w-auto max-w-[165px] object-contain shrink-0">
            </a>

            <!-- Desktop Navigation -->
            <nav aria-label="Primary navigation" class="hidden xl:flex items-center gap-0.5 text-[13px] font-medium">
                @foreach([
                    ['Home', 'home', 'home'],
                    ['Our Fleet', 'fleet.index', 'fleet.*'],
                    ['Services', 'pages.services', 'pages.services'],
                    ['Transfers', 'pages.transfers', 'pages.transfers*'],
                    ['Driving Permit', 'pages.permits', 'pages.permits*'],
                    ['About Us', 'pages.about', 'pages.about'],
                    ['Contact Us', 'pages.contact', 'pages.contact'],
                ] as [$lbl, $rt, $pattern])
                    <a href="{{ route($rt) }}"
                       class="rounded-[8px] px-3.5 py-2 transition whitespace-nowrap {{ request()->routeIs($pattern) ? 'bg-[#181D23] text-white font-semibold' : 'text-[#475467] hover:bg-[#F1F3F5] hover:text-[#181D23]' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </nav>

            <!-- Compact Laptop Nav (lg–xl) -->
            <nav aria-label="Primary navigation" class="hidden lg:flex xl:hidden items-center gap-0.5 text-[12.5px] font-medium">
                @foreach([
                    ['Home', 'home', 'home'],
                    ['Our Fleet', 'fleet.index', 'fleet.*'],
                    ['Services', 'pages.services', 'pages.services'],
                    ['Transfers', 'pages.transfers', 'pages.transfers*'],
                    ['About', 'pages.about', 'pages.about'],
                    ['Contact', 'pages.contact', 'pages.contact'],
                ] as [$lbl, $rt, $pattern])
                    <a href="{{ route($rt) }}"
                       class="rounded-[8px] px-3 py-1.5 transition whitespace-nowrap {{ request()->routeIs($pattern) ? 'bg-[#181D23] text-white font-semibold' : 'text-[#475467] hover:bg-[#F1F3F5] hover:text-[#181D23]' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </nav>

            <!-- Right Auth & Primary CTA -->
            <div class="hidden lg:flex items-center gap-2 shrink-0">
                @auth
                    @php
                        $portalRoute = auth()->user()->isStaff()
                            ? route('admin.dashboard')
                            : (auth()->user()->isDriver() ? route('driver.dashboard') : route('customer.dashboard'));
                        $portalLabel = auth()->user()->isStaff()
                            ? 'Admin Console'
                            : (auth()->user()->isDriver() ? 'Driver Portal' : 'My Account');
                    @endphp
                    <a href="{{ route('fleet.index') }}" class="btn-secondary h-9 px-3.5 text-[12.5px]">Book Now</a>
                    <a href="{{ $portalRoute }}" class="btn-primary h-9 px-4 text-[12.5px]">{{ $portalLabel }}</a>
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex h-9 w-9 items-center justify-center rounded-full bg-[#181D23] text-[11px] font-semibold text-white ring-2 ring-[#E5E7EB] hover:bg-[#343D48] transition cursor-pointer" title="{{ auth()->user()->name }}" aria-label="Account menu">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 mt-2 w-48 rounded-[10px] border border-[#E5E7EB] bg-white py-1.5 shadow-lg z-50 text-[13px]">
                            <div class="border-b border-[#F1F3F5] px-3.5 py-2">
                                <p class="font-semibold text-[#181D23] truncate">{{ auth()->user()->name }}</p>
                                <p class="text-[11px] text-[#667085] truncate">{{ auth()->user()->email }}</p>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="block px-3.5 py-2 text-[#343D48] hover:bg-[#F1F3F5]">Profile &amp; Password</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full px-3.5 py-2 text-left font-medium text-[#DC2626] hover:bg-[#FEF2F2]">Sign Out</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="rounded-[8px] px-3 py-2 text-[13px] font-medium text-[#343D48] hover:bg-[#F1F3F5] hover:text-[#181D23] transition">Login</a>
                    <a href="{{ route('register') }}" class="btn-secondary h-9 px-3.5 text-[12.5px]">Register</a>
                    <a href="{{ route('fleet.index') }}" class="btn-primary h-9 px-4 text-[12.5px]">Book Now</a>
                @endauth
            </div>

            <!-- Mobile & Tablet Hamburger -->
            <button @click="mobileNav = !mobileNav" class="lg:hidden rounded-lg p-2 text-[#475467] hover:bg-[#F1F3F5]" aria-label="Toggle menu">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>

        <!-- Mobile & Tablet Navigation Drawer -->
        <div x-show="mobileNav" x-cloak class="border-t border-[#E5E7EB] bg-white px-4 py-3 lg:hidden space-y-1">
            @foreach([
                ['Home', 'home'],
                ['Our Fleet', 'fleet.index'],
                ['Services', 'pages.services'],
                ['Airport Transfers', 'pages.transfers'],
                ['Driving Permit', 'pages.permits'],
                ['Travel Guides', 'pages.blogs'],
                ['Fleet Partners', 'pages.partners'],
                ['About Us', 'pages.about'],
                ['FAQ', 'pages.faq'],
                ['Contact Us', 'pages.contact'],
            ] as [$ml, $mr])
                <a href="{{ route($mr) }}" class="block rounded-lg px-3 py-2 text-[13.5px] font-medium text-[#343D48] hover:bg-[#F1F3F5]">{{ $ml }}</a>
            @endforeach
            <div class="pt-3 mt-2 border-t border-[#E5E7EB] flex flex-col gap-2">
                @auth
                    <a href="{{ $portalRoute }}" class="btn-primary w-full">{{ $portalLabel }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn-secondary w-full">Sign Out</button></form>
                @else
                    <a href="{{ route('login') }}" class="btn-secondary w-full">Login</a>
                    <a href="{{ route('register') }}" class="btn-secondary w-full">Register</a>
                    <a href="{{ route('fleet.index') }}" class="btn-primary w-full">Book Now</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if(session('success') || session('error') || (isset($errors) && $errors->any()))
            <div class="w-full px-4 pt-4 sm:px-6 lg:px-10">
                <x-alert />
            </div>
        @endif
        @yield('content')
    </main>

    <!-- Back-to-Top Floating Control -->
    <button type="button" x-show="showTopBtn" x-cloak x-transition
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="fixed bottom-6 right-6 z-40 flex h-10 w-10 items-center justify-center rounded-lg bg-[#181D23] text-white shadow-md border border-white/15 hover:bg-[#343D48] transition cursor-pointer no-print"
            title="Back to top" aria-label="Back to top">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
    </button>

    <!-- Commercial Charcoal Footer -->
    <footer class="mt-auto border-t border-[#E5E7EB] bg-[#181D23] text-slate-300 no-print">
        <div class="mx-auto grid w-full gap-8 px-4 py-12 sm:grid-cols-2 lg:grid-cols-5 sm:px-6 lg:px-10">
            <div class="lg:col-span-2 max-w-sm">
                <div class="mb-3.5 inline-flex items-center rounded-lg bg-white px-3 py-1.5">
                    <img src="{{ cms_logo_url() }}" alt="{{ company_name() }} Logo" class="h-9 w-auto object-contain">
                </div>
                <p class="text-[13px] text-slate-400 leading-relaxed">
                    {{ setting('company_tagline', 'Inspected self-drive and chauffeur car rentals across Sri Lanka with transparent pricing and real-time availability.') }}
                </p>
                <p class="mt-4 text-[12.5px] text-slate-400">{{ setting('company_address') }}</p>
                @php
                    $socialLinks = array_filter([
                        'Facebook' => cms_text('social_facebook', ''),
                        'Instagram' => cms_text('social_instagram', ''),
                        'LinkedIn' => cms_text('social_linkedin', ''),
                        'YouTube' => cms_text('social_youtube', ''),
                    ]);
                @endphp
                @if(count($socialLinks))
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        @foreach($socialLinks as $sName => $sUrl)
                            <a href="{{ $sUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-md border border-white/15 bg-white/[0.05] px-2.5 py-1 text-[11.5px] font-medium text-slate-300 hover:bg-white/15 hover:text-white transition">
                                {{ $sName }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div>
                <h4 class="text-[11.5px] font-semibold uppercase tracking-wider text-white mb-3">Quick Links</h4>
                <ul class="space-y-2 text-[13px] text-slate-400">
                    <li><a href="{{ route('home') }}" class="hover:text-white transition">Home</a></li>
                    <li><a href="{{ route('fleet.index') }}" class="hover:text-white transition">Our Fleet</a></li>
                    <li><a href="{{ route('pages.about') }}" class="hover:text-white transition">About Us</a></li>
                    <li><a href="{{ route('pages.blogs') }}" class="hover:text-white transition">Travel Guides</a></li>
                    <li><a href="{{ route('pages.partners') }}" class="hover:text-white transition">Fleet Partners</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-[11.5px] font-semibold uppercase tracking-wider text-white mb-3">Rental Services</h4>
                <ul class="space-y-2 text-[13px] text-slate-400">
                    <li><a href="{{ route('pages.services') }}" class="hover:text-white transition">All Services</a></li>
                    <li><a href="{{ route('fleet.index', ['rental_type' => 'self_drive']) }}" class="hover:text-white transition">Self-Drive Rentals</a></li>
                    <li><a href="{{ route('fleet.index', ['rental_type' => 'chauffeur']) }}" class="hover:text-white transition">Chauffeur-Driven</a></li>
                    <li><a href="{{ route('pages.transfers') }}" class="hover:text-white transition">Airport Transfers</a></li>
                    <li><a href="{{ route('pages.permits') }}" class="hover:text-white transition">Driving Permits</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-[11.5px] font-semibold uppercase tracking-wider text-white mb-3">Support &amp; Legal</h4>
                <ul class="space-y-2 text-[13px] text-slate-400">
                    <li><a href="{{ route('pages.contact') }}" class="hover:text-white transition">Contact Us</a></li>
                    <li><a href="{{ route('pages.faq') }}" class="hover:text-white transition">FAQs</a></li>
                    <li><a href="{{ route('pages.terms') }}" class="hover:text-white transition">Terms &amp; Rental Policy</a></li>
                    <li><a href="{{ route('pages.privacy') }}" class="hover:text-white transition">Privacy Policy</a></li>
                </ul>
                <div class="mt-4 pt-3 border-t border-white/10">
                    <p class="text-[13px] text-white font-semibold tabular-nums">{{ setting('company_phone') }}</p>
                    <p class="text-[12.5px] text-slate-400">{{ setting('company_email') }}</p>
                </div>
            </div>
        </div>
        <div class="border-t border-white/10 py-4 px-4 sm:px-6 lg:px-10 flex flex-wrap items-center justify-between gap-2 text-[12px] text-slate-400">
            <span>&copy; {{ date('Y') }} {{ company_name() }}. All rights reserved.</span>
            <span>{{ setting('cancellation_policy', 'Transparent rental terms & refundable security deposits.') }}</span>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
