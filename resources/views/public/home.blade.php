@extends('layouts.app')
@section('title', 'Home')
@section('meta_description', cms_text('seo_meta_description', company_name() . ' — Reliable self-drive and chauffeur car rentals, Sri Lanka driving permits, and fixed-fare airport transfers across Colombo, Kandy, and BIA Airport.'))

@push('schema')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "AutoRental",
  "name": @json(company_name()),
  "url": @json(route('home')),
  "telephone": @json(setting('company_phone')),
  "email": @json(setting('company_email')),
  "address": {
    "@@type": "PostalAddress",
    "streetAddress": @json(setting('company_address')),
    "addressCountry": "LK"
  },
  "priceRange": @json(currency_code())
}
</script>
@endpush

@section('content')
@php
    $currency = currency_code();
    $defaultPickupDate = now()->addDay()->format('Y-m-d');
    $defaultReturnDate = now()->addDays(4)->format('Y-m-d');
    $timeSlots = ['06:00','07:00','08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00','21:00'];

    $heroDesktop = cms_media('hero_desktop_image', 'images/site/hero/hero-car.webp', 'Executive sedan from ' . company_name() . ' car rental fleet');
    $heroMobile = cms_media('hero_mobile_image', 'images/site/hero/hero-car.webp', $heroDesktop['alt']);
    $aboutMedia = cms_media('about_image', 'images/site/about/about-fleet.webp', company_name() . ' modern fleet vehicle');
    $contactMedia = cms_media('contact_image', 'images/site/contact/handover.webp', 'Vehicle key handover and reservations desk at ' . company_name());

    $heroEyebrow = cms_text('hero_eyebrow', company_name() . ' • Sri Lanka Fleet Operations');
    $heroHeading = cms_text('hero_heading', "Your Journey.\nYour Car.\nYour Freedom.");
    $heroDesc = cms_text('hero_description', 'Reserve maintained economy cars, hybrids, sedans, SUVs, and vans across Colombo, Kandy, and Bandaranaike International Airport with transparent ' . $currency . ' rates and real-time calendar availability.');
    $heroPrimaryText = cms_text('hero_primary_cta_text', 'Explore Our Fleet');
    $heroPrimaryUrl = cms_text('hero_primary_cta_url', route('fleet.index'));
    $heroSecondaryText = cms_text('hero_secondary_cta_text', 'Book Now');
    $heroSecondaryUrl = cms_text('hero_secondary_cta_url', '#rental-search');
    $heroBadgeTitle = cms_text('hero_badge_title', 'Inspected Fleet • Real-Time Date Locking');
    $heroBadgeSub = cms_text('hero_badge_subtitle', 'Self-drive cars, chauffeurs, driving permits & airport transfers');

    $heroSlides = cms_items('hero_banner')->filter(fn ($b) => $b->media && $b->media->is_active)->values();
    $cmsServices = cms_items('service');
    $cmsDestinations = cms_items('destination');

    $showFeatured = cms_bool('show_featured_vehicles', true);
    $showCategories = cms_bool('show_categories', true);
    $showAbout = cms_bool('show_about', true);
    $showStats = cms_bool('show_stats', true);
    $showServices = cms_bool('show_services', true);
    $showWhyChoose = cms_bool('show_why_choose', true);
    $showHowItWorks = cms_bool('show_how_it_works', true);
    $showDestinations = cms_bool('show_destinations', true);
    $showReviews = cms_bool('show_reviews', true);
    $showContact = cms_bool('show_contact', true);
@endphp

<!-- Sticky Compact Search Bar (Appears below navbar on scroll — Rento UX in Car365 Charcoal Theme) -->
<div x-data="{ stickyBar: false }"
     @scroll.window="stickyBar = window.scrollY > 640"
     x-show="stickyBar" x-cloak x-transition.opacity.duration.150ms
     class="fixed top-[68px] left-0 right-0 z-30 hidden lg:block border-b border-[#E5E7EB] bg-white/95 backdrop-blur-md shadow-xs no-print">
    <div class="w-full px-6 lg:px-10 py-2 flex items-center justify-between gap-4">
        <div class="inline-flex rounded-lg border border-[#E5E7EB] bg-[#F4F5F7] p-0.5 text-[12px] shrink-0">
            <a href="{{ route('fleet.index') }}" class="rounded-md bg-[#181D23] px-3 py-1.5 font-semibold text-white">Car Rental</a>
            <a href="{{ route('pages.permits') }}" class="rounded-md px-3 py-1.5 text-[#475467] hover:text-[#181D23]">Permits</a>
            <a href="{{ route('pages.transfers') }}" class="rounded-md px-3 py-1.5 text-[#475467] hover:text-[#181D23]">Transfers</a>
        </div>
        <form action="{{ route('fleet.index') }}" method="GET" class="flex flex-1 items-center gap-2 max-w-4xl">
            <select name="branch_id" class="form-input h-9 text-[12px] w-44">
                <option value="">All Branches</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                @endforeach
            </select>
            <input type="date" name="pickup_date" value="{{ $defaultPickupDate }}" class="form-input h-9 text-[12px] flex-1">
            <input type="date" name="return_date" value="{{ $defaultReturnDate }}" class="form-input h-9 text-[12px] flex-1">
            <select name="category_id" class="form-input h-9 text-[12px] w-40">
                <option value="">Any Category</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary h-9 px-4 text-[12.5px]">Search Cars</button>
        </form>
    </div>
</div>

<!-- 1. Editorial Split-Layout Hero Section (Real Automotive Photography + Car365 Charcoal Theme) -->
<section class="border-b border-[#E5E7EB] bg-white">
    <div class="w-full px-4 py-10 sm:px-6 lg:px-10 lg:py-14">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
            <!-- Left Editorial Column -->
            <div class="lg:col-span-5 space-y-5">
                <p class="text-[11.5px] font-semibold uppercase tracking-[0.16em] text-[#667085]">
                    {{ $heroEyebrow }}
                </p>
                <h1 class="text-[36px] sm:text-[46px] xl:text-[52px] font-extrabold tracking-tight text-[#181D23] leading-[1.08]">
                    {!! nl2br(e($heroHeading)) !!}
                </h1>
                <p class="max-w-lg text-[15px] text-[#475467] leading-relaxed">
                    {{ $heroDesc }}
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ $heroPrimaryUrl }}" class="btn-primary px-6 h-11 text-[13.5px] font-semibold">
                        {{ $heroPrimaryText }}
                    </a>
                    <a href="{{ $heroSecondaryUrl }}" class="btn-secondary px-6 h-11 text-[13.5px] font-semibold">
                        {{ $heroSecondaryText }}
                    </a>
                </div>
                <div class="pt-4 border-t border-[#F1F3F5] flex flex-wrap items-center gap-x-6 gap-y-2 text-[12.5px] text-[#475467]">
                    <span class="font-medium text-[#181D23] tabular-nums">{{ $totalFleet }} Rentable Vehicles</span>
                    <span>•</span>
                    <span>{{ $branches->count() }} Active Branches</span>
                    <span>•</span>
                    <span>Self-Drive &amp; Chauffeur</span>
                </div>
            </div>

            <!-- Right Asymmetrical Real Automotive Photograph (Separate Desktop & Mobile Hero Support + Multi-Slide Support) -->
            <div class="lg:col-span-7" x-data="{ slide: 0, total: {{ max(1, $heroSlides->count()) }} }">
                <div class="relative overflow-hidden rounded-[14px] border border-[#E5E7EB] bg-[#F4F5F7] aspect-[16/10] shadow-xs">
                    @if($heroSlides->count() > 1)
                        @foreach($heroSlides as $sIdx => $slide)
                            <div x-show="slide === {{ $sIdx }}" class="h-full w-full">
                                <img src="{{ $slide->media->url }}"
                                     alt="{{ $slide->media->alt_text ?: $slide->title }}"
                                     style="{{ $slide->media->focal_style }}"
                                     fetchpriority="{{ $sIdx === 0 ? 'high' : 'auto' }}"
                                     class="hidden sm:block h-full w-full object-cover">
                                <img src="{{ ($slide->mobileMedia && $slide->mobileMedia->is_active) ? $slide->mobileMedia->url : $slide->media->url }}"
                                     alt="{{ $slide->media->alt_text ?: $slide->title }}"
                                     style="{{ ($slide->mobileMedia && $slide->mobileMedia->is_active) ? $slide->mobileMedia->focal_style : $slide->media->focal_style }}"
                                     fetchpriority="{{ $sIdx === 0 ? 'high' : 'auto' }}"
                                     class="block sm:hidden h-full w-full object-cover">
                            </div>
                        @endforeach
                        <div class="absolute top-3 right-3 flex items-center gap-1.5">
                            <button type="button" @click="slide = (slide - 1 + total) % total" class="flex h-8 w-8 items-center justify-center rounded-md bg-white/90 text-[#181D23] hover:bg-white shadow-xs" aria-label="Previous banner">‹</button>
                            <button type="button" @click="slide = (slide + 1) % total" class="flex h-8 w-8 items-center justify-center rounded-md bg-white/90 text-[#181D23] hover:bg-white shadow-xs" aria-label="Next banner">›</button>
                        </div>
                    @else
                        <img src="{{ $heroDesktop['url'] }}"
                             alt="{{ $heroDesktop['alt'] }}"
                             style="{{ $heroDesktop['focal_style'] }}"
                             fetchpriority="high"
                             class="hidden sm:block h-full w-full object-cover">
                        <img src="{{ $heroMobile['url'] }}"
                             alt="{{ $heroMobile['alt'] }}"
                             style="{{ $heroMobile['focal_style'] }}"
                             fetchpriority="high"
                             class="block sm:hidden h-full w-full object-cover">
                    @endif
                    @if($heroBadgeTitle || $heroBadgeSub)
                        <div class="absolute bottom-3 left-3 right-3 sm:right-auto rounded-[10px] border border-[#E5E7EB]/80 bg-white/95 px-4 py-2.5 backdrop-blur-xs">
                            @if($heroBadgeTitle)<p class="text-[12px] font-semibold text-[#181D23]">{{ $heroBadgeTitle }}</p>@endif
                            @if($heroBadgeSub)<p class="text-[11px] text-[#667085]">{{ $heroBadgeSub }}</p>@endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Prominent Rento-Style Rental Search Section (Connected to Real Live Availability Engine) -->
<section id="rental-search" class="bg-[#181D23] py-8 sm:py-10 text-white"
         x-data="{
             tab: 'rental',
             pickupDate: '{{ $defaultPickupDate }}',
             pickupTime: '09:00',
             returnDate: '{{ $defaultReturnDate }}',
             returnTime: '09:00',
             errorMsg: '',
             validateDates(e) {
                 const start = new Date(`${this.pickupDate}T${this.pickupTime}`);
                 const end = new Date(`${this.returnDate}T${this.returnTime}`);
                 if (!(end > start)) {
                     e.preventDefault();
                     this.errorMsg = 'Return date and time must be later than pickup date and time.';
                 } else {
                     this.errorMsg = '';
                 }
             }
         }">
    <div class="w-full px-4 sm:px-6 lg:px-10">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-[18px] font-bold text-white">Check Live Vehicle Availability</h2>
                <p class="text-[12.5px] text-slate-400">Real-time schedule check against active bookings and planned maintenance</p>
            </div>
            <div class="inline-flex rounded-lg border border-white/15 bg-white/[0.06] p-1 text-[12.5px]">
                <button type="button" @click="tab = 'rental'"
                        :class="tab === 'rental' ? 'bg-white text-[#181D23] font-semibold' : 'text-slate-300 hover:text-white'"
                        class="rounded-md px-3.5 py-1.5 transition cursor-pointer">Car Rental</button>
                <button type="button" @click="tab = 'permits'"
                        :class="tab === 'permits' ? 'bg-white text-[#181D23] font-semibold' : 'text-slate-300 hover:text-white'"
                        class="rounded-md px-3.5 py-1.5 transition cursor-pointer">Driving Permits</button>
                <button type="button" @click="tab = 'transfers'"
                        :class="tab === 'transfers' ? 'bg-white text-[#181D23] font-semibold' : 'text-slate-300 hover:text-white'"
                        class="rounded-md px-3.5 py-1.5 transition cursor-pointer">Airport Transfers</button>
            </div>
        </div>

        <!-- Tab 1: Complete Car Rental Search Bar -->
        <form x-show="tab === 'rental'" @submit="validateDates($event)" action="{{ route('fleet.index') }}" method="GET"
              class="rounded-[12px] bg-white p-4 sm:p-5 text-[#181D23] shadow-lg space-y-3">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8 items-end">
                <div class="xl:col-span-2">
                    <label class="form-label text-[11.5px] uppercase tracking-wider text-[#667085]">Pickup Location</label>
                    <select name="branch_id" class="form-input h-10">
                        <option value="">All Branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->city }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="xl:col-span-2">
                    <label class="form-label text-[11.5px] uppercase tracking-wider text-[#667085]">Return Location</label>
                    <select name="return_branch_id" class="form-input h-10">
                        <option value="">Same as Pickup</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->city }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-[11.5px] uppercase tracking-wider text-[#667085]">Pickup Date</label>
                    <input type="date" name="pickup_date" x-model="pickupDate" min="{{ now()->format('Y-m-d') }}" required class="form-input h-10">
                </div>
                <div>
                    <label class="form-label text-[11.5px] uppercase tracking-wider text-[#667085]">Pickup Time</label>
                    <select name="pickup_time" x-model="pickupTime" class="form-input h-10">
                        @foreach($timeSlots as $ts)<option value="{{ $ts }}">{{ $ts }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-[11.5px] uppercase tracking-wider text-[#667085]">Return Date</label>
                    <input type="date" name="return_date" x-model="returnDate" min="{{ now()->format('Y-m-d') }}" required class="form-input h-10">
                </div>
                <div>
                    <label class="form-label text-[11.5px] uppercase tracking-wider text-[#667085]">Return Time</label>
                    <select name="return_time" x-model="returnTime" class="form-input h-10">
                        @foreach($timeSlots as $ts)<option value="{{ $ts }}">{{ $ts }}</option>@endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-12 items-end pt-1">
                <div class="lg:col-span-4">
                    <label class="form-label text-[11.5px] uppercase tracking-wider text-[#667085]">Vehicle Category</label>
                    <select name="category_id" class="form-input h-10">
                        <option value="">All Categories</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} — from {{ $currency }} {{ number_format($c->default_daily_rate, 0) }}/day</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-4">
                    <label class="form-label text-[11.5px] uppercase tracking-wider text-[#667085]">Rental Mode</label>
                    <select name="rental_type" class="form-input h-10">
                        <option value="self_drive">Self-Drive</option>
                        <option value="chauffeur">With Driver / Chauffeur</option>
                    </select>
                </div>
                <div class="lg:col-span-4">
                    <button type="submit" class="btn-primary w-full h-10 text-[13.5px] font-semibold">Search Available Cars</button>
                </div>
            </div>

            <p x-show="errorMsg" x-cloak class="text-[12.5px] font-medium text-[#DC2626]" x-text="errorMsg"></p>
        </form>

        <!-- Tab 2: Driving Permits Summary -->
        <div x-show="tab === 'permits'" x-cloak class="rounded-[12px] bg-white p-5 text-[#181D23] shadow-lg flex flex-wrap items-center justify-between gap-4">
            <div class="max-w-2xl">
                <h3 class="text-[17px] font-bold text-[#181D23]">Sri Lanka Temporary Driving Permit</h3>
                <p class="mt-1 text-[13px] text-[#475467]">International visitors can apply online before arrival for local endorsement and collect at BIA Airport or via hotel delivery.</p>
            </div>
            <div class="flex items-center gap-5">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-[#667085]">Permit Fee</p>
                    <p class="text-[18px] font-bold text-[#181D23] tabular-nums">{{ money(\App\Http\Controllers\StorefrontServicesController::PERMIT_BASE_FEE) }}</p>
                </div>
                <a href="{{ route('pages.permits') }}" class="btn-primary px-6 h-10">Apply Online</a>
            </div>
        </div>

        <!-- Tab 3: Airport Transfers Summary -->
        <div x-show="tab === 'transfers'" x-cloak class="rounded-[12px] bg-white p-5 text-[#181D23] shadow-lg flex flex-wrap items-center justify-between gap-4">
            <div class="max-w-xl">
                <h3 class="text-[17px] font-bold text-[#181D23]">Fixed-Fare Airport &amp; Point-to-Point Transfers</h3>
                <p class="mt-1 text-[13px] text-[#475467]">Private chauffeur-driven transfers between BIA Airport, Colombo, Kandy, Galle, Sigiriya, and Ella with flight tracking.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                @foreach($featuredTransfers->take(2) as $tr)
                    <a href="{{ route('pages.transfers', ['route_id' => $tr->id]) }}" class="rounded-lg border border-[#E5E7EB] bg-[#F9FAFB] px-3 py-2 text-[12px] hover:border-[#181D23]">
                        <span class="block font-semibold text-[#181D23]">{{ $tr->destination }}</span>
                        <span class="text-[#667085] tabular-nums">From {{ $currency }} {{ number_format($tr->sedan_price, 0) }}</span>
                    </a>
                @endforeach
                <a href="{{ route('pages.transfers') }}" class="btn-primary px-6 h-10">Book Transfer</a>
            </div>
        </div>
    </div>
</section>

<!-- 3. Featured Vehicles (4 per desktop row, real automotive photographs) -->
@if($showFeatured)
<section class="w-full px-4 py-12 sm:px-6 lg:px-10">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[11.5px] font-semibold uppercase tracking-widest text-[#667085]">Featured Fleet</p>
            <h2 class="mt-1 text-[26px] font-bold tracking-tight text-[#181D23]">Vehicles Ready for Your Next Trip</h2>
        </div>
        <a href="{{ route('fleet.index') }}" class="btn-secondary px-4 h-9 text-[13px]">View All Vehicles</a>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($featuredVehicles as $v)
            <article class="card overflow-hidden flex flex-col hover:border-[#181D23]/40 transition">
                <div class="relative aspect-[16/10] bg-[#F4F5F7] overflow-hidden border-b border-[#E5E7EB]">
                    <a href="{{ route('fleet.show', $v) }}" class="block h-full w-full">
                        <img src="{{ $v->image_url }}"
                             alt="{{ $v->name }} ({{ $v->year }}) — {{ $v->category?->name }}"
                             loading="lazy"
                             class="h-full w-full object-cover object-center transition duration-300 hover:scale-[1.03]">
                    </a>
                    <span class="absolute left-3 top-3 rounded-md px-2 py-0.5 text-[11px] font-semibold capitalize {{ status_badge_class($v->status) }}">
                        {{ str_replace('_', ' ', $v->status) }}
                    </span>
                </div>
                <div class="flex flex-1 flex-col justify-between p-5">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#667085]">{{ $v->brand }} • {{ $v->category?->name }}</p>
                        <h3 class="mt-1 text-[16px] font-bold text-[#181D23] leading-snug">
                            <a href="{{ route('fleet.show', $v) }}" class="hover:text-[#2563EB] transition">{{ $v->name }}</a>
                        </h3>
                        <p class="text-[12px] text-[#667085] mt-0.5">{{ $v->model }} • {{ $v->year }} • {{ $v->branch?->city }}</p>

                        <div class="mt-3.5 grid grid-cols-3 gap-1.5 border-y border-[#F1F3F5] py-2.5 text-center text-[11.5px] text-[#475467]">
                            <div><span class="block text-[10px] uppercase text-[#667085]">Gearbox</span><strong class="text-[#181D23] capitalize">{{ $v->transmission }}</strong></div>
                            <div class="border-x border-[#F1F3F5]"><span class="block text-[10px] uppercase text-[#667085]">Fuel</span><strong class="text-[#181D23] capitalize">{{ $v->fuel_type }}</strong></div>
                            <div><span class="block text-[10px] uppercase text-[#667085]">Seats</span><strong class="text-[#181D23]">{{ $v->seats }}</strong></div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[16px] font-bold text-[#181D23] tabular-nums leading-none whitespace-nowrap">{{ $currency }} {{ number_format($v->daily_rate, 0) }}</p>
                            <p class="text-[11px] text-[#667085] mt-0.5 whitespace-nowrap">per day • {{ $v->included_mileage_per_day }} km</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a href="{{ route('fleet.show', $v) }}" class="btn-secondary px-2.5 h-8 min-h-0 text-[11.5px]">Details</a>
                            <a href="{{ route('booking.checkout', $v) }}" class="btn-primary px-3 h-8 min-h-0 text-[11.5px]">Book Now</a>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
    <p class="mt-3 text-[11.5px] text-[#667085]">Representative model photography shown unless replaced by branch-uploaded unit photos.</p>
</section>
@endif

<!-- 4. Vehicle Categories (Database Categories with Genuine Representative Photos) -->
@if($showCategories)
<section class="border-y border-[#E5E7EB] bg-white py-12">
    <div class="w-full px-4 sm:px-6 lg:px-10">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[11.5px] font-semibold uppercase tracking-widest text-[#667085]">Browse by Category</p>
                <h2 class="mt-1 text-[26px] font-bold tracking-tight text-[#181D23]">Vehicle Categories</h2>
            </div>
            <a href="{{ route('fleet.index') }}" class="text-[13px] font-semibold text-[#181D23] hover:text-[#2563EB]">Explore All Categories →</a>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            @foreach($categories as $cat)
                @php
                    $repVehicle = $cat->vehicles->first();
                    $catImg = $repVehicle?->image_url ?: $aboutMedia['url'];
                @endphp
                <a href="{{ route('fleet.index', ['category_id' => $cat->id]) }}"
                   class="group rounded-[12px] border border-[#E5E7EB] bg-[#F9FAFB] overflow-hidden hover:border-[#181D23] hover:bg-white transition flex flex-col">
                    <div class="aspect-[16/10] bg-[#E5E7EB] overflow-hidden">
                        <img src="{{ $catImg }}" alt="{{ $cat->name }} rental category" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.04]">
                    </div>
                    <div class="p-3.5 flex-1 flex flex-col justify-between">
                        <div>
                            <h3 class="text-[14.5px] font-bold text-[#181D23]">{{ $cat->name }}</h3>
                            <p class="text-[11.5px] text-[#667085] mt-0.5">{{ $cat->vehicles_count }} available model{{ $cat->vehicles_count === 1 ? '' : 's' }}</p>
                        </div>
                        <p class="mt-2.5 pt-2 border-t border-[#E5E7EB] text-[12px] font-semibold text-[#181D23] tabular-nums">
                            From {{ $currency }} {{ number_format($cat->default_daily_rate, 0) }}<span class="font-normal text-[#667085]">/day</span>
                        </p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- 5. About Car365 Split Section + Real Database Company Statistics -->
@if($showAbout)
<section class="w-full px-4 py-14 sm:px-6 lg:px-10">
    <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
        <div class="lg:col-span-6">
            <div class="overflow-hidden rounded-[14px] border border-[#E5E7EB] bg-white aspect-[16/10]">
                <img src="{{ $aboutMedia['url'] }}" alt="{{ $aboutMedia['alt'] }}" style="{{ $aboutMedia['focal_style'] }}" loading="lazy" class="h-full w-full object-cover">
            </div>
        </div>
        <div class="lg:col-span-6 space-y-5">
            <p class="text-[11.5px] font-semibold uppercase tracking-widest text-[#667085]">About {{ company_name() }}</p>
            <h2 class="text-[28px] sm:text-[32px] font-bold tracking-tight text-[#181D23] leading-tight">
                {{ cms_text('about_heading', 'Dependable Fleet Management Built Around Clarity') }}
            </h2>
            <p class="text-[14.5px] text-[#475467] leading-relaxed">
                {{ cms_text('about_intro', company_name() . ' operates a maintained fleet across ' . $branches->pluck('city')->unique()->join(', ', ' and ') . ' for business travellers, families, and visitors exploring Sri Lanka. Every booking is backed by live availability checks, documented handover inspections, itemized rental agreements, and separately managed refundable security deposits.') }}
            </p>

            @if($showStats)
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
                    @foreach([
                        ['Total Vehicles', $stats['total_vehicles']],
                        ['Completed Rentals', $stats['completed_rentals']],
                        ['Registered Customers', $stats['registered_customers']],
                        ['Active Branches', $stats['active_branches']],
                    ] as [$sLbl, $sVal])
                        @if($sVal > 0)
                            <div class="rounded-[10px] border border-[#E5E7EB] bg-white p-3.5">
                                <p class="text-[22px] font-extrabold text-[#181D23] tabular-nums leading-none">{{ number_format($sVal) }}</p>
                                <p class="mt-1 text-[11.5px] text-[#667085]">{{ $sLbl }}</p>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            <div class="pt-1 flex flex-wrap gap-3">
                <a href="{{ route('pages.about') }}" class="btn-primary px-6 h-10">{{ cms_text('about_cta_text', 'Learn More') }}</a>
                <a href="{{ route('pages.partners') }}" class="btn-secondary px-5 h-10">List Your Vehicle</a>
            </div>
        </div>
    </div>
</section>
@endif

<!-- 6. Premium Services Section (CMS-Driven Photography & Service Cards) -->
@if($showServices)
@php
    $photoServices = $cmsServices->filter(fn ($s) => $s->media && $s->media->is_active)->values();
    $textServices = $cmsServices->filter(fn ($s) => !($s->media && $s->media->is_active))->values();
@endphp
<section class="border-y border-[#E5E7EB] bg-white py-14">
    <div class="w-full px-4 sm:px-6 lg:px-10">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[11.5px] font-semibold uppercase tracking-widest text-[#667085]">Our Services</p>
                <h2 class="mt-1 text-[26px] font-bold tracking-tight text-[#181D23]">Rental Solutions for Every Journey</h2>
            </div>
            <a href="{{ route('pages.services') }}" class="btn-secondary px-4 h-9 text-[13px]">All Services</a>
        </div>

        @if($photoServices->count())
            <div class="grid gap-5 lg:grid-cols-3">
                @foreach($photoServices as $srv)
                    <div class="card overflow-hidden flex flex-col">
                        <div class="aspect-[16/10] bg-[#F4F5F7] overflow-hidden border-b border-[#E5E7EB]">
                            <img src="{{ $srv->media->url }}" alt="{{ $srv->media->alt_text ?: $srv->title }}" style="{{ $srv->media->focal_style }}" loading="lazy" class="h-full w-full object-cover">
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="text-[17px] font-bold text-[#181D23]">{{ $srv->title }}</h3>
                                <p class="mt-1.5 text-[13.5px] text-[#475467] leading-relaxed">{{ $srv->description }}</p>
                            </div>
                            <a href="{{ $srv->cta_url ?: route('pages.services') }}" class="mt-4 inline-flex items-center gap-1 text-[13px] font-semibold text-[#181D23] hover:text-[#2563EB]">
                                <span>{{ $srv->cta_text ?: 'Explore Service' }}</span>
                                <span>→</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($textServices->count())
            <div class="mt-5 grid gap-4 md:grid-cols-3">
                @foreach($textServices as $srv)
                    <div class="rounded-[12px] border border-[#E5E7EB] bg-[#F9FAFB] p-5 flex flex-col justify-between">
                        <div>
                            <h3 class="text-[15px] font-bold text-[#181D23]">{{ $srv->title }}</h3>
                            <p class="mt-1.5 text-[13px] text-[#475467] leading-relaxed">{{ $srv->description }}</p>
                        </div>
                        <a href="{{ $srv->cta_url ?: route('pages.services') }}" class="mt-3 inline-flex text-[12.5px] font-semibold text-[#181D23] hover:text-[#2563EB]">{{ $srv->cta_text ?: 'Learn More' }} →</a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif

<!-- 7. Why Choose Car365 + 4-Step How It Works -->
@if($showWhyChoose)
<section class="w-full px-4 py-14 sm:px-6 lg:px-10">
    <div class="mb-8 max-w-2xl">
        <p class="text-[11.5px] font-semibold uppercase tracking-widest text-[#667085]">Why Choose {{ company_name() }}</p>
        <h2 class="mt-1 text-[26px] font-bold tracking-tight text-[#181D23]">Operational Standards You Can Rely On</h2>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach([
            ['Well-Maintained Vehicles', 'Preventive mileage and date-based servicing keeps every vehicle inspected, insured, and road-ready.'],
            ['Transparent Rental Pricing', 'Itemized quotes calculated upfront in ' . $currency . ' with refundable security deposits tracked separately from rental charges.'],
            ['Convenient Online Booking', 'Search live availability by exact pickup and return timestamps with immediate reservation reference confirmation.'],
            ['Flexible Rental Options', 'Choose hourly, daily, weekly, or monthly rates across self-drive, chauffeur-driven, and point-to-point transfers.'],
            ['Documented Handover & Return', 'Clear starting and ending odometer, fuel level, and condition records protect both renters and fleet owners.'],
            ['Dedicated Branch Support', 'Direct assistance from our local teams across ' . $branches->pluck('city')->unique()->join(', ', ' and ') . '.'],
        ] as [$wTitle, $wDesc])
            <div class="card p-5">
                <h3 class="text-[15px] font-bold text-[#181D23]">{{ $wTitle }}</h3>
                <p class="mt-1.5 text-[13px] text-[#475467] leading-relaxed">{{ $wDesc }}</p>
            </div>
        @endforeach
    </div>
</section>
@endif

@if($showHowItWorks)
<section class="bg-[#181D23] text-white">
    <div class="w-full px-4 py-12 sm:px-6 lg:px-10">
        <div class="mb-8">
            <p class="text-[11.5px] font-semibold uppercase tracking-widest text-slate-400">How It Works</p>
            <h2 class="mt-1 text-[26px] font-bold tracking-tight text-white">From Search to Driving in Four Steps</h2>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([
                ['Step 01', 'Select Your Vehicle', 'Browse real-time fleet availability by category, seating capacity, transmission, and daily rate.'],
                ['Step 02', 'Choose Your Rental Dates', 'Set your pickup and return dates, locations, driver option, add-ons, and promo code for an instant quote.'],
                ['Step 03', 'Confirm Your Reservation', 'Submit your booking online and review your itemized rental agreement and reference number.'],
                ['Step 04', 'Collect Your Vehicle and Drive', 'Complete a quick documented handover at your chosen branch or delivery point and start your trip.'],
            ] as [$stNum, $stTitle, $stDesc])
                <div class="rounded-[12px] border border-white/10 bg-white/[0.04] p-6 flex flex-col justify-between">
                    <span class="text-[12px] font-semibold uppercase tracking-wider text-slate-400">{{ $stNum }}</span>
                    <div class="mt-4">
                        <h3 class="text-[16px] font-bold text-white">{{ $stTitle }}</h3>
                        <p class="mt-2 text-[13px] text-slate-300 leading-relaxed">{{ $stDesc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- 8. Explore Sri Lanka — CMS-Managed Real Destination Photography -->
@if($showDestinations && $cmsDestinations->count())
<section class="w-full px-4 py-14 sm:px-6 lg:px-10">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[11.5px] font-semibold uppercase tracking-widest text-[#667085]">Travel Inspiration</p>
            <h2 class="mt-1 text-[26px] font-bold tracking-tight text-[#181D23]">Explore Sri Lanka at Your Own Pace</h2>
            <p class="mt-1 text-[13.5px] text-[#667085]">Popular road-trip destinations reachable from our Colombo, Kandy, and Negombo Airport desks.</p>
        </div>
        <a href="{{ route('pages.blogs') }}" class="btn-secondary px-4 h-9 text-[13px]">Read Travel Guides</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
        @foreach($cmsDestinations as $dIdx => $dest)
            @php
                $destImg = ($dest->media && $dest->media->is_active) ? $dest->media->url : $aboutMedia['url'];
                $destAlt = ($dest->media && $dest->media->alt_text) ? $dest->media->alt_text : ($dest->title . ', Sri Lanka');
                $destFocal = $dest->media ? $dest->media->focal_style : 'object-position: 50% 50%;';
            @endphp
            <a href="{{ $dest->cta_url ?: route('pages.transfers') }}"
               class="group relative overflow-hidden rounded-[12px] border border-[#E5E7EB] bg-[#181D23] {{ $dIdx < 2 ? 'lg:col-span-6 aspect-[16/9]' : 'lg:col-span-3 aspect-[4/3]' }}">
                <img src="{{ $destImg }}" alt="{{ $destAlt }}" style="{{ $destFocal }}" loading="lazy"
                     class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.04]">
                <div class="absolute inset-0 bg-gradient-to-t from-[#181D23]/85 via-[#181D23]/20 to-transparent"></div>
                <div class="absolute bottom-0 left-0 right-0 p-4 sm:p-5 text-white">
                    @if($dest->tag)<p class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-300">{{ $dest->tag }}</p>@endif
                    <h3 class="mt-0.5 text-[18px] font-bold leading-tight">{{ $dest->title }}</h3>
                    @if($dest->description)<p class="mt-0.5 text-[12px] text-slate-200">{{ $dest->description }}</p>@endif
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif

<!-- 9. Customer Reviews (Genuine Approved DB Reviews Only — Hidden if 0) -->
@if($showReviews && $reviews->count())
@php
    $reviewGridClass = match ($reviews->count()) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-1 md:grid-cols-2',
        default => 'grid-cols-1 md:grid-cols-3',
    };
@endphp
<section class="border-y border-[#E5E7EB] bg-white py-14">
    <div class="w-full px-4 sm:px-6 lg:px-10">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[11.5px] font-semibold uppercase tracking-widest text-[#667085]">Customer Reviews</p>
                <h2 class="mt-1 text-[26px] font-bold tracking-tight text-[#181D23]">Verified Feedback From Our Renters</h2>
            </div>
            <a href="{{ route('fleet.index') }}" class="btn-secondary px-4 h-9 text-[13px]">Browse Fleet</a>
        </div>
        <div class="grid gap-5 {{ $reviewGridClass }}">
            @foreach($reviews->take(3) as $rev)
                <div class="rounded-[12px] border border-[#E5E7EB] bg-[#F9FAFB] p-6 flex flex-col justify-between">
                    <div>
                        <span class="inline-flex rounded-md bg-[#ECFDF5] border border-[#059669]/20 px-2.5 py-0.5 text-[11.5px] font-semibold text-[#059669]">
                            Rating: {{ $rev->rating }} / 5
                        </span>
                        <p class="mt-3 text-[14px] text-[#343D48] leading-relaxed">"{{ $rev->comment }}"</p>
                    </div>
                    <div class="mt-5 pt-3.5 border-t border-[#E5E7EB] flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#181D23] text-[12px] font-semibold text-white">
                            {{ strtoupper(substr($rev->customer->full_name, 0, 2)) }}
                        </span>
                        <div>
                            <p class="text-[13.5px] font-semibold text-[#181D23]">{{ $rev->customer->full_name }}</p>
                            <p class="text-[12px] text-[#667085]">Rented {{ $rev->vehicle->name }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- 10. Split-Layout Contact Section (Real Form + CMS Handover Photograph) -->
@if($showContact)
<section class="w-full px-4 py-14 sm:px-6 lg:px-10">
    <div class="grid gap-8 lg:grid-cols-12 items-stretch">
        <div class="lg:col-span-6 card p-6 sm:p-8 flex flex-col justify-between">
            <div>
                <p class="text-[11.5px] font-semibold uppercase tracking-widest text-[#667085]">Contact Us</p>
                <h2 class="mt-1 text-[24px] font-bold tracking-tight text-[#181D23]">{{ cms_text('contact_heading', 'Have a Question or Custom Itinerary?') }}</h2>
                <p class="mt-1 text-[13.5px] text-[#667085]">{{ cms_text('contact_subtitle', 'Send an inquiry directly to our reservations team.') }}</p>
            </div>
            <form method="POST" action="{{ route('pages.contact.submit') }}" class="mt-6 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="form-label">Full Name *</label>
                        <input name="name" value="{{ old('name', auth()->user()?->name) }}" required class="form-input" placeholder="Your full name">
                    </div>
                    <div>
                        <label class="form-label">Email Address *</label>
                        <input name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" required class="form-input" placeholder="you@example.com">
                    </div>
                    <div>
                        <label class="form-label">Phone Number</label>
                        <input name="phone" value="{{ old('phone', auth()->user()?->phone) }}" class="form-input" placeholder="+94 77 123 4567">
                    </div>
                    <div>
                        <label class="form-label">Subject *</label>
                        <input name="subject" value="{{ old('subject') }}" required class="form-input" placeholder="Long-term lease, airport pickup...">
                    </div>
                </div>
                <div>
                    <label class="form-label">Message *</label>
                    <textarea name="message" rows="4" required class="form-input" placeholder="Tell us your travel dates, preferred vehicle, or pickup location...">{{ old('message') }}</textarea>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <p class="text-[12.5px] text-[#667085]">Direct line: <strong class="text-[#181D23] tabular-nums">{{ setting('company_phone') }}</strong></p>
                    <button type="submit" class="btn-primary px-6 h-10">Send Message</button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-6 flex flex-col gap-5">
            <div class="relative flex-1 overflow-hidden rounded-[12px] border border-[#E5E7EB] bg-[#F4F5F7] min-h-[280px]">
                <img src="{{ $contactMedia['url'] }}" alt="{{ $contactMedia['alt'] }}" style="{{ $contactMedia['focal_style'] }}" loading="lazy" class="h-full w-full object-cover">
            </div>
            <div class="card p-5 grid gap-4 sm:grid-cols-3 text-[12.5px]">
                <div>
                    <p class="text-[10.5px] font-semibold uppercase tracking-wider text-[#667085]">Head Office</p>
                    <p class="mt-1 font-medium text-[#181D23]">{{ setting('company_address') }}</p>
                </div>
                <div>
                    <p class="text-[10.5px] font-semibold uppercase tracking-wider text-[#667085]">Phone</p>
                    <p class="mt-1 font-semibold text-[#181D23] tabular-nums">{{ setting('company_phone') }}</p>
                </div>
                <div>
                    <p class="text-[10.5px] font-semibold uppercase tracking-wider text-[#667085]">Email</p>
                    <p class="mt-1 font-medium text-[#181D23] truncate">{{ setting('company_email') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endif
@endsection
