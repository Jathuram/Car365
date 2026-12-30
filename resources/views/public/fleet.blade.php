@extends('layouts.app')
@section('title', $isSearchResults ? 'Search Results' : 'Fleet')
@section('content')
@php
    $vehicleCollection = $vehicles instanceof \Illuminate\Pagination\LengthAwarePaginator ? $vehicles->getCollection() : collect($vehicles);
    $fleetItems = $vehicleCollection->map(function ($v) {
        return [
            'id' => $v->id,
            'name' => $v->name,
            'brand' => $v->brand,
            'model' => $v->model,
            'year' => (int) $v->year,
            'registration_number' => $v->registration_number,
            'category_id' => (int) $v->category_id,
            'category_name' => $v->category?->name ?? 'Standard',
            'branch_id' => (int) $v->branch_id,
            'branch_name' => $v->branch?->name ?? '',
            'branch_city' => $v->branch?->city ?? '',
            'transmission' => ucfirst($v->transmission),
            'transmission_raw' => strtolower($v->transmission),
            'fuel_type' => ucfirst($v->fuel_type),
            'fuel_raw' => strtolower($v->fuel_type),
            'seats' => (int) $v->seats,
            'included_km' => (int) $v->included_mileage_per_day,
            'daily_rate' => (float) $v->daily_rate,
            'security_deposit' => (float) $v->security_deposit,
            'status' => $v->status,
            'status_class' => status_badge_class($v->status),
            'image_url' => $v->image_url,
            'detail_url' => route('fleet.show', $v->id),
            'checkout_url' => route('booking.checkout', $v->id),
        ];
    })->values();

    $defaultPickup = $pickupAt ?: now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i');
    $defaultReturn = $returnAt ?: now()->addDays(4)->setTime(9, 0)->format('Y-m-d\TH:i');
    $maxCatalogPrice = max(50000, (int) ceil(($fleetItems->max('daily_rate') ?? 40000) / 5000) * 5000);
    $currency = currency_code();
@endphp

<!-- 1. Compact Charcoal Fleet Hero + 5-Field Horizontal Search Bar (Rento /rentals Inspired) -->
<section class="relative bg-[#181D23] text-white pt-10 pb-16">
    <div class="pointer-events-none absolute inset-0 opacity-[0.05]" style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 48px 48px;"></div>
    <div class="relative w-full px-4 sm:px-6 lg:px-10">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-widest text-slate-400">Explore Our Fleet</p>
                <h1 class="mt-1 text-[28px] sm:text-[34px] font-extrabold tracking-tight leading-tight">
                    {{ $hasDates ? 'Available Vehicles for Your Dates' : 'Book Your Ideal Vehicle in Sri Lanka' }}
                </h1>
                @if($hasDates)
                    <p class="mt-1.5 text-[13px] text-slate-300">
                        Verified free from <strong class="text-white">{{ \Carbon\Carbon::parse($pickupAt)->format('d M Y H:i') }}</strong> to <strong class="text-white">{{ \Carbon\Carbon::parse($returnAt)->format('d M Y H:i') }}</strong>
                    </p>
                @endif
            </div>
            @if($hasDates)
                <a href="{{ route('fleet.index') }}" class="rounded-full border border-white/20 bg-white/10 px-4 py-2 text-[12px] font-medium text-white hover:bg-white/15 transition">
                    Clear Date Filter
                </a>
            @endif
        </div>

        <!-- 5-Field Horizontal Search Bar -->
        <form method="GET" action="{{ route('fleet.index') }}"
              class="rounded-2xl border border-white/15 bg-white p-3.5 text-[#181D23] shadow-xl grid gap-3 sm:grid-cols-2 lg:grid-cols-12 items-end">
            <div class="lg:col-span-3">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#667085] mb-1">Pickup Location</label>
                <select name="branch_id" class="form-input h-10">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" @selected(request('branch_id') == $b->id)>{{ $b->name }} ({{ $b->city }})</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#667085] mb-1">Driver Option</label>
                <select name="rental_type" class="form-input h-10">
                    <option value="self_drive" @selected(request('rental_type', 'self_drive') === 'self_drive')>Self-Drive</option>
                    <option value="chauffeur" @selected(request('rental_type') === 'chauffeur')>With Chauffeur</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#667085] mb-1">Pickup Date</label>
                <input type="datetime-local" name="pickup_at" value="{{ $defaultPickup }}" class="form-input h-10">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#667085] mb-1">Return Date</label>
                <input type="datetime-local" name="return_at" value="{{ $defaultReturn }}" class="form-input h-10">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#667085] mb-1">Vehicle Type</label>
                <select name="category_id" class="form-input h-10">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-1 sm:col-span-2">
                <button type="submit" class="btn-primary w-full h-10 font-semibold">Find</button>
            </div>
        </form>
    </div>
</section>

<!-- 2. 2-Column Full-Width Fleet Catalog (Left Sticky Filter Sidebar + Right Grid/List Catalog) -->
<section class="w-full px-4 py-8 sm:px-6 lg:px-10"
         x-data="{
             cars: @js($fleetItems),
             q: @js(request('q', '')),
             selectedCategories: @js(request()->filled('category_id') ? [(int) request('category_id')] : []),
             selectedBranch: @js((string) request('branch_id', '')),
             transmission: @js(request('transmission', '')),
             fuelType: @js(request('fuel_type', '')),
             minSeats: @js((string) request('seats', '')),
             rentalType: @js(request('rental_type', 'self_drive')),
             maxPrice: {{ (int) (request('max_price') ?: $maxCatalogPrice) }},
             maxLimit: {{ $maxCatalogPrice }},
             onlyFavs: false,
             mobileFilters: false,
             favs: JSON.parse(localStorage.getItem('cd_fav_cars') || '[]'),
             sortBy: @js(request('sort', 'price_asc')),
             viewMode: 'grid',
             pickupAt: @js($defaultPickup),
             returnAt: @js($defaultReturn),
             currency: @js($currency),
             toggleCategory(id) {
                 if (this.selectedCategories.includes(id)) this.selectedCategories = this.selectedCategories.filter(x => x !== id);
                 else this.selectedCategories.push(id);
             },
             toggleFav(id) {
                 this.favs = this.favs.includes(id) ? this.favs.filter(x => x !== id) : [...this.favs, id];
                 localStorage.setItem('cd_fav_cars', JSON.stringify(this.favs));
             },
             clearFilters() {
                 this.q = ''; this.selectedCategories = []; this.selectedBranch = '';
                 this.transmission = ''; this.fuelType = ''; this.minSeats = ''; this.maxPrice = this.maxLimit;
                 this.onlyFavs = false;
             },
             fmt(n) {
                 return this.currency + ' ' + Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 0 });
             },
             checkoutUrl(car) {
                 const p = new URLSearchParams({
                     pickup_at: this.pickupAt,
                     return_at: this.returnAt,
                     rental_type: this.rentalType,
                     pickup_branch_id: this.selectedBranch || car.branch_id,
                     return_branch_id: this.selectedBranch || car.branch_id,
                 });
                 return car.checkout_url + '?' + p.toString();
             },
             detailUrl(car) {
                 const p = new URLSearchParams({ pickup_at: this.pickupAt, return_at: this.returnAt });
                 return car.detail_url + '?' + p.toString();
             },
             get filteredCars() {
                 let list = this.cars.filter(c => {
                     if (this.onlyFavs && !this.favs.includes(c.id)) return false;
                     if (this.q.trim()) {
                         const t = this.q.trim().toLowerCase();
                         if (!(`${c.name} ${c.brand} ${c.model} ${c.category_name} ${c.branch_city}`.toLowerCase().includes(t))) return false;
                     }
                     if (this.selectedCategories.length && !this.selectedCategories.includes(c.category_id)) return false;
                     if (this.selectedBranch && String(c.branch_id) !== String(this.selectedBranch)) return false;
                     if (this.transmission && c.transmission_raw !== this.transmission) return false;
                     if (this.fuelType && c.fuel_raw !== this.fuelType) return false;
                     if (this.minSeats && Number(c.seats) < Number(this.minSeats)) return false;
                     if (Number(c.daily_rate) > Number(this.maxPrice)) return false;
                     return true;
                 });
                 if (this.sortBy === 'price_desc') list.sort((a, b) => b.daily_rate - a.daily_rate);
                 else if (this.sortBy === 'newest') list.sort((a, b) => b.year - a.year);
                 else if (this.sortBy === 'seats_desc') list.sort((a, b) => b.seats - a.seats);
                 else list.sort((a, b) => a.daily_rate - b.daily_rate);
                 return list;
             }
         }">
    <div class="grid gap-6 lg:grid-cols-12 items-start">
        <!-- Mobile Filters Toggle -->
        <div class="lg:hidden">
            <button type="button" @click="mobileFilters = !mobileFilters" class="btn-secondary w-full justify-between px-4">
                <span>Filter Vehicles</span>
                <span x-text="mobileFilters ? 'Hide' : 'Show'"></span>
            </button>
        </div>

        <!-- Left Sticky Sidebar Filters -->
        <aside :class="mobileFilters ? 'block' : 'hidden lg:block'" class="lg:col-span-3 card p-5 space-y-5 lg:sticky lg:top-20">
            <div class="flex items-center justify-between border-b border-[#F1F3F5] pb-3">
                <h2 class="text-[14px] font-bold uppercase tracking-wider text-[#181D23]">Filters</h2>
                <button type="button" @click="clearFilters()" class="text-[12px] font-medium text-[#2563EB] hover:underline cursor-pointer">Reset all</button>
            </div>

            <div>
                <label class="form-label text-[12px]">Search Model / Brand</label>
                <input type="search" x-model="q" placeholder="Toyota, Prado, Civic..." class="form-input h-9">
            </div>

            <!-- Vehicle Type Checkboxes -->
            <div>
                <p class="text-[11.5px] font-semibold uppercase tracking-wider text-[#667085] mb-2">Vehicle Category</p>
                <div class="space-y-2 text-[13px] text-[#343D48]">
                    @foreach($categories as $c)
                        <label class="flex items-center gap-2.5 cursor-pointer hover:text-[#181D23]">
                            <input type="checkbox" :checked="selectedCategories.includes({{ $c->id }})" @change="toggleCategory({{ $c->id }})"
                                   class="h-4 w-4 rounded border-[#D1D5DB] text-[#181D23] focus:ring-[#181D23]">
                            <span>{{ $c->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Driver Option Radios -->
            <div class="border-t border-[#F1F3F5] pt-4">
                <p class="text-[11.5px] font-semibold uppercase tracking-wider text-[#667085] mb-2">Driver Option</p>
                <div class="space-y-2 text-[13px] text-[#343D48]">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="radio" value="self_drive" x-model="rentalType" class="h-4 w-4 border-[#D1D5DB] text-[#181D23] focus:ring-[#181D23]">
                        <span>Self-Drive</span>
                    </label>
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="radio" value="chauffeur" x-model="rentalType" class="h-4 w-4 border-[#D1D5DB] text-[#181D23] focus:ring-[#181D23]">
                        <span>With Chauffeur</span>
                    </label>
                </div>
            </div>

            <!-- Price Range Slider -->
            <div class="border-t border-[#F1F3F5] pt-4">
                <div class="flex items-center justify-between mb-1.5">
                    <p class="text-[11.5px] font-semibold uppercase tracking-wider text-[#667085]">Max Daily Rate</p>
                    <span class="text-[12.5px] font-bold text-[#181D23] tabular-nums" x-text="fmt(maxPrice)"></span>
                </div>
                <input type="range" min="5000" :max="maxLimit" step="1000" x-model="maxPrice" class="w-full accent-[#181D23] cursor-pointer">
                <div class="flex justify-between text-[11px] text-[#667085] tabular-nums">
                    <span>{{ $currency }} 5,000</span>
                    <span x-text="fmt(maxLimit)"></span>
                </div>
            </div>

            <!-- Transmission & Fuel -->
            <div class="border-t border-[#F1F3F5] pt-4 grid grid-cols-2 gap-2.5">
                <div>
                    <label class="form-label text-[12px]">Gearbox</label>
                    <select x-model="transmission" class="form-input h-9 text-[12.5px]">
                        <option value="">Any</option>
                        <option value="automatic">Automatic</option>
                        <option value="manual">Manual</option>
                    </select>
                </div>
                <div>
                    <label class="form-label text-[12px]">Fuel</label>
                    <select x-model="fuelType" class="form-input h-9 text-[12.5px]">
                        <option value="">Any</option>
                        @foreach(['petrol', 'diesel', 'hybrid', 'electric'] as $ft)
                            <option value="{{ $ft }}">{{ ucfirst($ft) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Branch & Seating Capacity -->
            <div class="border-t border-[#F1F3F5] pt-4 grid grid-cols-2 gap-2.5">
                <div>
                    <label class="form-label text-[12px]">Min Seats</label>
                    <select x-model="minSeats" class="form-input h-9 text-[12.5px]">
                        <option value="">Any</option>
                        <option value="4">4+ Seats</option>
                        <option value="5">5+ Seats</option>
                        <option value="7">7+ Seats</option>
                        <option value="10">10+ Seats</option>
                    </select>
                </div>
                <div>
                    <label class="form-label text-[12px]">Branch</label>
                    <select x-model="selectedBranch" class="form-input h-9 text-[12.5px]">
                        <option value="">All</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->city }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Favorites Filter Toggle -->
            <div class="border-t border-[#F1F3F5] pt-4">
                <label class="flex items-center justify-between text-[13px] font-medium text-[#343D48] cursor-pointer">
                    <span>Saved Favorites Only</span>
                    <input type="checkbox" x-model="onlyFavs" class="h-4 w-4 rounded border-[#D1D5DB] text-[#181D23]">
                </label>
            </div>
        </aside>

        <!-- Right Main Catalog Area -->
        <div class="lg:col-span-9 min-w-0">
            <!-- Catalog Header: Count + Sort + Grid/List Toggle -->
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-[20px] font-bold text-[#181D23] tabular-nums">
                        <span x-text="filteredCars.length"></span> Vehicles Found
                    </h2>
                    <p class="text-[12.5px] text-[#667085]">
                        {{ $hasDates ? 'Filtered by live date availability' : 'Showing all rentable fleet vehicles' }}
                    </p>
                </div>
                <div class="flex items-center gap-2.5">
                    <select x-model="sortBy" class="form-input h-9 w-auto min-w-[175px] text-[12.5px]">
                        <option value="price_asc">Sort: Price Low to High</option>
                        <option value="price_desc">Sort: Price High to Low</option>
                        <option value="newest">Sort: Newest Models</option>
                        <option value="seats_desc">Sort: Most Passengers</option>
                    </select>
                    <div class="inline-flex rounded-[9px] border border-[#E5E7EB] bg-white p-0.5">
                        <button type="button" @click="viewMode = 'grid'"
                                :class="viewMode === 'grid' ? 'bg-[#181D23] text-white' : 'text-[#667085] hover:text-[#181D23]'"
                                class="rounded-[7px] p-1.5 transition cursor-pointer" title="Grid View" aria-label="Grid View">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                        </button>
                        <button type="button" @click="viewMode = 'list'"
                                :class="viewMode === 'list' ? 'bg-[#181D23] text-white' : 'text-[#667085] hover:text-[#181D23]'"
                                class="rounded-[7px] p-1.5 transition cursor-pointer" title="List View" aria-label="List View">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Grid View -->
            <div x-show="viewMode === 'grid'" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                <template x-for="car in filteredCars" :key="car.id">
                    <div class="group rounded-[18px] border border-[#E5E7EB] bg-white overflow-hidden shadow-xs hover:shadow-md hover:border-[#181D23]/35 transition flex flex-col">
                        <div class="relative aspect-[16/10] bg-[#F4F5F7] overflow-hidden border-b border-[#E5E7EB]">
                            <span class="absolute left-3 top-3 z-10 rounded-md px-2 py-0.5 text-[10.5px] font-semibold uppercase tracking-wide"
                                  :class="car.status_class" x-text="car.status.replace('_', ' ')"></span>
                            <button type="button" @click="toggleFav(car.id)"
                                    class="absolute right-3 top-3 z-10 flex h-8 w-8 items-center justify-center rounded-full border border-[#E5E7EB] bg-white/95 hover:bg-white transition cursor-pointer"
                                    aria-label="Save favorite">
                                <svg class="h-4 w-4 transition"
                                     :class="favs.includes(car.id) ? 'text-[#DC2626] fill-[#DC2626]' : 'text-[#667085] fill-none'"
                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                            </button>
                            <a :href="detailUrl(car)" class="block h-full w-full">
                                <img :src="car.image_url" :alt="car.name" loading="lazy" class="h-full w-full object-cover object-center transition duration-300 group-hover:scale-[1.03]">
                            </a>
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#2563EB]" x-text="car.brand + ' • ' + car.category_name"></p>
                                <a :href="detailUrl(car)" class="mt-1 block text-[16px] font-bold text-[#181D23] hover:text-[#2563EB] truncate" x-text="car.name"></a>
                                <p class="text-[12px] text-[#667085]" x-text="car.year + ' • ' + car.branch_name"></p>

                                <div class="mt-3 flex flex-wrap gap-1.5 text-[11px] text-[#343D48]">
                                    <span class="rounded-full border border-[#E5E7EB] bg-[#F9FAFB] px-2.5 py-0.5" x-text="car.included_km + ' km / Day'"></span>
                                    <span class="rounded-full border border-[#E5E7EB] bg-[#F9FAFB] px-2.5 py-0.5" x-text="car.seats + ' Seats'"></span>
                                    <span class="rounded-full border border-[#E5E7EB] bg-[#F9FAFB] px-2.5 py-0.5" x-text="car.transmission"></span>
                                    <span class="rounded-full border border-[#E5E7EB] bg-[#F9FAFB] px-2.5 py-0.5" x-text="car.fuel_type"></span>
                                    <span class="rounded-full border border-[#E5E7EB] bg-[#F9FAFB] px-2.5 py-0.5" x-text="'Deposit ' + fmt(car.security_deposit)"></span>
                                </div>
                            </div>

                            <div class="mt-5 flex items-center justify-between gap-2 border-t border-[#F1F3F5] pt-4">
                                <p class="text-[17px] font-extrabold text-[#181D23] tabular-nums leading-none">
                                    <span x-text="fmt(car.daily_rate)"></span><span class="text-[11.5px] font-normal text-[#667085]">/day</span>
                                </p>
                                <div class="flex items-center gap-1.5">
                                    <a :href="detailUrl(car)" class="btn-secondary rounded-full px-3 h-8 min-h-0 text-[12px]">Details</a>
                                    <a :href="checkoutUrl(car)" class="btn-primary rounded-full px-4 h-8 min-h-0 text-[12px] font-semibold">Book Now</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- List View -->
            <div x-show="viewMode === 'list'" x-cloak class="space-y-4">
                <template x-for="car in filteredCars" :key="car.id">
                    <div class="rounded-[18px] border border-[#E5E7EB] bg-white overflow-hidden shadow-xs hover:border-[#181D23]/35 transition flex flex-col sm:flex-row">
                        <div class="relative sm:w-[270px] shrink-0 bg-[#F4F5F7] overflow-hidden border-b sm:border-b-0 sm:border-r border-[#E5E7EB]">
                            <span class="absolute left-3 top-3 z-10 rounded-md px-2 py-0.5 text-[10.5px] font-semibold uppercase" :class="car.status_class" x-text="car.status.replace('_', ' ')"></span>
                            <img :src="car.image_url" :alt="car.name" loading="lazy" class="h-44 sm:h-full w-full object-cover object-center">
                        </div>
                        <div class="flex flex-1 flex-col justify-between p-5 gap-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#2563EB]" x-text="car.brand + ' • ' + car.category_name"></p>
                                    <a :href="detailUrl(car)" class="mt-0.5 block text-[17px] font-bold text-[#181D23] hover:text-[#2563EB]" x-text="car.name"></a>
                                    <p class="text-[12.5px] text-[#667085]" x-text="car.year + ' • ' + car.branch_name + ' • ' + car.registration_number"></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[20px] font-extrabold text-[#181D23] tabular-nums" x-text="fmt(car.daily_rate)"></p>
                                    <p class="text-[11.5px] text-[#667085]">per day • Deposit <span x-text="fmt(car.security_deposit)"></span></p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#F1F3F5] pt-3">
                                <div class="flex flex-wrap gap-1.5 text-[11.5px] text-[#343D48]">
                                    <span class="rounded-full border border-[#E5E7EB] bg-[#F9FAFB] px-2.5 py-0.5" x-text="car.included_km + ' km / Day'"></span>
                                    <span class="rounded-full border border-[#E5E7EB] bg-[#F9FAFB] px-2.5 py-0.5" x-text="car.seats + ' Seats'"></span>
                                    <span class="rounded-full border border-[#E5E7EB] bg-[#F9FAFB] px-2.5 py-0.5" x-text="car.transmission"></span>
                                    <span class="rounded-full border border-[#E5E7EB] bg-[#F9FAFB] px-2.5 py-0.5" x-text="car.fuel_type"></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a :href="detailUrl(car)" class="btn-secondary rounded-full px-4 h-9 text-[12.5px]">View Details</a>
                                    <a :href="checkoutUrl(car)" class="btn-primary rounded-full px-5 h-9 text-[12.5px] font-semibold">Book Now</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Empty State -->
            <div x-show="filteredCars.length === 0" x-cloak class="card p-12 text-center">
                <p class="text-[16px] font-semibold text-[#181D23]">No vehicles match your current filters</p>
                <p class="mt-1 text-[13px] text-[#667085]">Try adjusting your maximum rate, category, or branch selection.</p>
                <button type="button" @click="clearFilters()" class="btn-primary rounded-full px-6 mt-4">Show All Vehicles</button>
            </div>

            @if(!$hasDates && method_exists($vehicles, 'links'))
                <div class="mt-6">{{ $vehicles->links() }}</div>
            @endif
        </div>
    </div>
</section>
@endsection
