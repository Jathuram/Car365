@php
    $vehicleCollection = $vehicles instanceof \Illuminate\Pagination\LengthAwarePaginator ? $vehicles->getCollection() : collect($vehicles);
    $explorerVehicles = $vehicleCollection->map(function ($v) {
        $daily = (float) $v->daily_rate;
        $hourly = round($daily / 6);
        $monthly = (float) ($v->monthly_rate ?: round($daily * 24));
        $rating = $v->reviews_avg_rating ? round((float) $v->reviews_avg_rating, 1) : 4.9;
        $trips = max(1, (int) ($v->bookings_count ?? 0) + (int) ($v->reviews_count ?? 0));
        return [
            'id' => $v->id,
            'name' => $v->name,
            'brand' => $v->brand,
            'model' => $v->model,
            'year' => $v->year,
            'registration_number' => $v->registration_number,
            'category_id' => $v->category_id,
            'category_name' => $v->category?->name ?? 'Standard',
            'branch_id' => $v->branch_id,
            'branch_name' => $v->branch?->name ?? '',
            'branch_city' => $v->branch?->city ?? '',
            'transmission' => ucfirst($v->transmission),
            'transmission_raw' => strtolower($v->transmission),
            'fuel_type' => ucfirst($v->fuel_type),
            'fuel_raw' => strtolower($v->fuel_type),
            'seats' => (int) $v->seats,
            'included_km' => (int) $v->included_mileage_per_day,
            'daily_rate' => $daily,
            'hourly_rate' => $hourly,
            'monthly_rate' => $monthly,
            'security_deposit' => (float) $v->security_deposit,
            'status' => $v->status,
            'image_url' => $v->image_url,
            'rating' => number_format($rating, 1),
            'trips' => $trips,
            'detail_url' => route('fleet.show', $v->id),
            'checkout_url' => route('booking.checkout', $v->id),
        ];
    })->values();

    $defaultPickup = $pickupAt ?? now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i');
    $defaultReturn = $returnAt ?? now()->addDays(4)->setTime(9, 0)->format('Y-m-d\TH:i');
    $currency = currency_code();
@endphp

<section class="w-full px-4 py-5 sm:px-6 lg:px-8"
         x-data="{
             cars: @js($explorerVehicles),
             selectedId: {{ $explorerVehicles->first()['id'] ?? 'null' }},
             search: @js(request('q', '')),
             branchId: @js((string) request('branch_id', '')),
             categoryId: @js((string) request('category_id', '')),
             transmission: @js(request('transmission', '')),
             fuelType: @js(request('fuel_type', '')),
             maxPrice: @js((string) request('max_price', '')),
             sortBy: @js(request('sort', 'price_asc')),
             showFilters: false,
             onlyFavorites: false,
             favorites: JSON.parse(localStorage.getItem('cd_fav_cars') || '[]'),
             plan: 'daily',
             rentalType: 'self_drive',
             pickupBranchId: @js((string) ($explorerVehicles->first()['branch_id'] ?? ($branches->first()?->id ?? ''))),
             pickupAt: @js($defaultPickup),
             returnAt: @js($defaultReturn),
             currency: @js($currency),
             get filteredCars() {
                 let list = this.cars.filter(c => {
                     if (this.onlyFavorites && !this.favorites.includes(c.id)) return false;
                     if (this.search.trim()) {
                         const q = this.search.trim().toLowerCase();
                         if (!(`${c.name} ${c.brand} ${c.model} ${c.category_name} ${c.branch_city}`.toLowerCase().includes(q))) return false;
                     }
                     if (this.branchId && String(c.branch_id) !== String(this.branchId)) return false;
                     if (this.categoryId && String(c.category_id) !== String(this.categoryId)) return false;
                     if (this.transmission && c.transmission_raw !== this.transmission) return false;
                     if (this.fuelType && c.fuel_raw !== this.fuelType) return false;
                     if (this.maxPrice && Number(c.daily_rate) > Number(this.maxPrice)) return false;
                     return true;
                 });
                 if (this.sortBy === 'price_desc') list.sort((a, b) => b.daily_rate - a.daily_rate);
                 else if (this.sortBy === 'newest') list.sort((a, b) => b.year - a.year);
                 else if (this.sortBy === 'seats_desc') list.sort((a, b) => b.seats - a.seats);
                 else list.sort((a, b) => a.daily_rate - b.daily_rate);
                 return list;
             },
             get selectedCar() {
                 return this.cars.find(c => c.id === this.selectedId) || this.filteredCars[0] || this.cars[0] || null;
             },
             selectCar(car) {
                 this.selectedId = car.id;
                 this.pickupBranchId = String(car.branch_id);
             },
             toggleFav(id) {
                 if (this.favorites.includes(id)) this.favorites = this.favorites.filter(x => x !== id);
                 else this.favorites.push(id);
                 localStorage.setItem('cd_fav_cars', JSON.stringify(this.favorites));
             },
             isFav(id) {
                 return this.favorites.includes(id);
             },
             fmt(n) {
                 return this.currency + ' ' + Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 0 });
             },
             activePlanPrice() {
                 const c = this.selectedCar;
                 if (!c) return '';
                 if (this.plan === 'hourly') return this.fmt(c.hourly_rate);
                 if (this.plan === 'monthly') return this.fmt(c.monthly_rate);
                 return this.fmt(c.daily_rate);
             },
             activePlanUnit() {
                 if (this.plan === 'hourly') return '/hr';
                 if (this.plan === 'monthly') return '/month';
                 return '/day';
             },
             clearAll() {
                 this.search = ''; this.branchId = ''; this.categoryId = '';
                 this.transmission = ''; this.fuelType = ''; this.maxPrice = '';
                 this.onlyFavorites = false;
             },
             checkoutLink() {
                 const c = this.selectedCar;
                 if (!c) return '#';
                 const params = new URLSearchParams({
                     pickup_at: this.pickupAt,
                     return_at: this.returnAt,
                     rental_type: this.rentalType,
                     pickup_branch_id: this.pickupBranchId || c.branch_id,
                     return_branch_id: this.pickupBranchId || c.branch_id,
                 });
                 return c.checkout_url + '?' + params.toString();
             }
         }">
    <div class="flex flex-col lg:flex-row gap-5 items-start">
        <!-- 1. Left Vertical Icon Rail (RentalX Structure in Our Charcoal Theme) -->
        <aside class="hidden lg:flex flex-col justify-between w-[52px] shrink-0 sticky top-20 h-[calc(100vh-6.5rem)]">
            <div class="flex flex-col items-center gap-2.5">
                <a href="{{ route('home') }}" title="Home"
                   class="rx-rail-btn {{ request()->routeIs('home') ? 'rx-rail-btn-active' : '' }}">
                    <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                </a>
                <a href="{{ route('fleet.index') }}" title="All Vehicles"
                   class="rx-rail-btn {{ request()->routeIs('fleet.*') ? 'rx-rail-btn-active' : '' }}">
                    <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0M3 12l2-5h14l2 5v5H3v-5z"/></svg>
                </a>
                <a href="{{ auth()->check() ? (auth()->user()->isCustomer() ? route('customer.bookings.index') : route('admin.bookings.index')) : route('login') }}" title="My Bookings"
                   class="rx-rail-btn">
                    <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </a>
                <button type="button" @click="onlyFavorites = !onlyFavorites" title="Saved Favorites"
                        :class="onlyFavorites ? 'rx-rail-btn rx-rail-btn-active' : 'rx-rail-btn'" class="relative">
                    <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    <span x-show="favorites.length > 0" x-cloak class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#DC2626] px-1 text-[9.5px] font-bold text-white" x-text="favorites.length"></span>
                </button>
                <a href="{{ route('pages.faq') }}" title="Help & FAQ" class="rx-rail-btn">
                    <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </a>
            </div>
            <div class="flex flex-col items-center gap-2.5">
                <a href="{{ route('pages.contact') }}" title="Contact Support" class="rx-rail-btn">
                    <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </a>
                <a href="{{ auth()->check() ? route('profile.edit') : route('login') }}" title="{{ auth()->check() ? 'Account Settings' : 'Sign In' }}" class="rx-rail-btn">
                    <svg class="h-[19px] w-[19px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </a>
            </div>
        </aside>

        <!-- 2. Center Vehicle Catalog Column -->
        <div class="flex-1 min-w-0 w-full">
            <!-- Heading -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <h1 class="text-[28px] sm:text-[32px] font-bold tracking-tight text-[#181D23] leading-none">
                        {{ ($hasDates ?? false) ? 'Available Vehicles' : 'Search Your Car' }}
                    </h1>
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[#181D23] text-white text-[13px] font-bold">✦</span>
                </div>
                @if($hasDates ?? false)
                    <span class="rounded-full border border-[#2563EB]/25 bg-[#EFF6FF] px-3 py-1 text-[12px] font-medium text-[#2563EB]">
                        Free: {{ \Carbon\Carbon::parse($pickupAt)->format('d M H:i') }} → {{ \Carbon\Carbon::parse($returnAt)->format('d M H:i') }}
                    </span>
                @endif
            </div>

            <!-- Dual Pill Search Bar + Filter Toggle Button -->
            <div class="mt-4 flex items-center gap-2.5">
                <div class="flex flex-1 flex-col sm:flex-row sm:items-center rounded-[16px] border border-[#E5E7EB] bg-white p-1.5 shadow-[0_2px_8px_rgba(24,29,35,0.04)]">
                    <div class="flex flex-1 items-center gap-2 px-3 py-1.5 min-w-0">
                        <svg class="h-4 w-4 text-[#9CA3AF] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                        <input type="text" x-model="search" placeholder="Search Car or Model (e.g., Prado, Civic, Aqua...)"
                               class="w-full border-0 bg-transparent text-[13px] text-[#181D23] placeholder:text-[#9CA3AF] focus:outline-none focus:ring-0">
                    </div>
                    <div class="hidden sm:block h-6 w-px bg-[#E5E7EB]"></div>
                    <div class="flex items-center gap-2 px-3 py-1.5 sm:w-[210px] border-t sm:border-t-0 border-[#F1F3F5]">
                        <svg class="h-4 w-4 text-[#667085] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <select x-model="branchId" class="w-full border-0 bg-transparent text-[13px] text-[#343D48] focus:outline-none focus:ring-0 cursor-pointer">
                            <option value="">All Branches</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->city }} — {{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="button" @click="showFilters = !showFilters"
                            class="hidden sm:inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#181D23] text-white hover:bg-[#343D48] transition cursor-pointer"
                            title="Search & Filter Dates" aria-label="Search">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                    </button>
                </div>

                <button type="button" @click="showFilters = !showFilters"
                        :class="showFilters ? 'bg-[#181D23] text-white border-[#181D23]' : 'bg-white text-[#181D23] border-[#E5E7EB] hover:bg-[#F1F3F5]'"
                        class="inline-flex h-[52px] w-[52px] shrink-0 items-center justify-center rounded-[16px] border transition shadow-[0_2px_8px_rgba(24,29,35,0.04)] cursor-pointer"
                        title="Advanced Filters & Live Date Check" aria-label="Filters">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                </button>
            </div>

            <!-- Collapsible Advanced Filters & Live Server Availability Search -->
            <form method="GET" action="{{ route('fleet.index') }}" x-show="showFilters" x-cloak
                  class="mt-3 rounded-[16px] border border-[#E5E7EB] bg-white p-4 shadow-xs grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="form-label text-[12px]">Pickup Date &amp; Time</label>
                    <input type="datetime-local" name="pickup_at" x-model="pickupAt" class="form-input h-9">
                </div>
                <div>
                    <label class="form-label text-[12px]">Return Date &amp; Time</label>
                    <input type="datetime-local" name="return_at" x-model="returnAt" class="form-input h-9">
                </div>
                <div>
                    <label class="form-label text-[12px]">Transmission</label>
                    <select name="transmission" x-model="transmission" class="form-input h-9">
                        <option value="">Any Gearbox</option>
                        <option value="automatic">Automatic</option>
                        <option value="manual">Manual</option>
                    </select>
                </div>
                <div>
                    <label class="form-label text-[12px]">Fuel Type</label>
                    <select name="fuel_type" x-model="fuelType" class="form-input h-9">
                        <option value="">Any Fuel</option>
                        @foreach(['petrol', 'diesel', 'hybrid', 'electric'] as $ft)
                            <option value="{{ $ft }}">{{ ucfirst($ft) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-[12px]">Category</label>
                    <select name="category_id" x-model="categoryId" class="form-input h-9">
                        <option value="">All Categories</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label text-[12px]">Max Rate ({{ $currency }}/day)</label>
                    <input type="number" name="max_price" x-model="maxPrice" placeholder="e.g. 15000" class="form-input h-9">
                </div>
                <input type="hidden" name="branch_id" :value="branchId">
                <input type="hidden" name="q" :value="search">
                <div class="sm:col-span-2 flex items-end justify-end gap-2">
                    <button type="button" @click="clearAll()" class="btn-secondary h-9">Reset</button>
                    <button type="submit" class="btn-primary h-9">Check Live Availability</button>
                </div>
            </form>

            <!-- Interactive Category & Active Filter Chips (RentalX Style) -->
            <div class="mt-3.5 flex flex-wrap items-center gap-2">
                <button type="button" @click="categoryId = ''"
                        :class="categoryId === '' ? 'bg-[#181D23] text-white border-[#181D23]' : 'bg-white text-[#475467] border-[#E5E7EB] hover:border-[#181D23]'"
                        class="rounded-xl border px-3 py-1.5 text-[12px] font-medium transition cursor-pointer">
                    All Categories
                </button>
                @foreach($categories as $cat)
                    <button type="button" @click="categoryId = (categoryId === '{{ $cat->id }}' ? '' : '{{ $cat->id }}')"
                            :class="categoryId === '{{ $cat->id }}' ? 'bg-[#181D23] text-white border-[#181D23]' : 'bg-white text-[#475467] border-[#E5E7EB] hover:border-[#181D23]'"
                            class="rounded-xl border px-3 py-1.5 text-[12px] font-medium transition cursor-pointer">
                        {{ $cat->name }}
                    </button>
                @endforeach

                <template x-if="transmission">
                    <button type="button" @click="transmission = ''" class="inline-flex items-center gap-1.5 rounded-xl border border-[#181D23]/20 bg-white px-3 py-1.5 text-[12px] font-medium text-[#181D23] cursor-pointer">
                        <span class="capitalize" x-text="transmission"></span>
                        <span class="text-[#667085]">&times;</span>
                    </button>
                </template>
                <template x-if="fuelType">
                    <button type="button" @click="fuelType = ''" class="inline-flex items-center gap-1.5 rounded-xl border border-[#181D23]/20 bg-white px-3 py-1.5 text-[12px] font-medium text-[#181D23] cursor-pointer">
                        <span class="capitalize" x-text="fuelType"></span>
                        <span class="text-[#667085]">&times;</span>
                    </button>
                </template>
                <template x-if="maxPrice">
                    <button type="button" @click="maxPrice = ''" class="inline-flex items-center gap-1.5 rounded-xl border border-[#181D23]/20 bg-white px-3 py-1.5 text-[12px] font-medium text-[#181D23] cursor-pointer">
                        <span x-text="'≤ ' + fmt(maxPrice)"></span>
                        <span class="text-[#667085]">&times;</span>
                    </button>
                </template>
                <template x-if="onlyFavorites">
                    <button type="button" @click="onlyFavorites = false" class="inline-flex items-center gap-1.5 rounded-xl border border-[#DC2626]/30 bg-[#FEF2F2] px-3 py-1.5 text-[12px] font-medium text-[#DC2626] cursor-pointer">
                        <span>Favorites Only</span>
                        <span>&times;</span>
                    </button>
                </template>
            </div>

            <!-- Count + Sort Row -->
            <div class="mt-4 flex items-center justify-between gap-2 text-[13px]">
                <p class="text-[#475467]">
                    <strong class="font-semibold text-[#181D23] tabular-nums" x-text="filteredCars.length"></strong> Vehicles for rent
                </p>
                <div class="flex items-center gap-2">
                    <label class="text-[12px] text-[#667085] hidden sm:inline">Sort:</label>
                    <select x-model="sortBy" class="rounded-lg border border-transparent bg-transparent py-1 pr-6 text-[13px] font-medium text-[#181D23] focus:outline-none cursor-pointer">
                        <option value="price_asc">Price: Low to High</option>
                        <option value="price_desc">Price: High to Low</option>
                        <option value="newest">Newest Models</option>
                        <option value="seats_desc">Most Passengers</option>
                    </select>
                </div>
            </div>

            <!-- Crisp White Vehicle Cards Grid (2 cols desktop, 3 cols ultrawide) -->
            <div class="mt-3 grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                <template x-for="car in filteredCars" :key="car.id">
                    <div @click="selectCar(car)"
                         :class="selectedCar && selectedCar.id === car.id ? 'border-[#181D23] ring-2 ring-[#181D23]/12' : 'border-[#E5E7EB] hover:border-[#CBD5E1]'"
                         class="group rounded-[18px] border bg-white p-4 transition cursor-pointer flex flex-col justify-between shadow-[0_2px_8px_rgba(24,29,35,0.03)]">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-[15px] font-bold text-[#181D23] truncate leading-snug" x-text="car.name"></h3>
                                    <div class="mt-1 flex items-center gap-2 text-[11.5px] text-[#667085]">
                                        <span class="inline-flex items-center gap-1 font-semibold text-[#181D23]">
                                            <svg class="h-3.5 w-3.5 text-[#181D23]" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            <span x-text="car.rating"></span>
                                        </span>
                                        <span x-text="'(' + car.trips + ' trips)'"></span>
                                        <span>•</span>
                                        <span x-text="car.branch_city"></span>
                                    </div>
                                </div>
                                <button type="button" @click.stop="toggleFav(car.id)"
                                        class="rounded-full p-1.5 transition hover:bg-[#F4F5F7] shrink-0 cursor-pointer"
                                        :aria-label="isFav(car.id) ? 'Remove from favorites' : 'Save favorite'">
                                    <svg class="h-[18px] w-[18px] transition"
                                         :class="isFav(car.id) ? 'text-[#DC2626] fill-[#DC2626]' : 'text-[#9CA3AF] fill-none'"
                                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                    </svg>
                                </button>
                            </div>

                            <!-- Clean Studio Car Visual -->
                            <div class="my-3 flex h-[132px] items-center justify-center rounded-xl bg-[#F9FAFB] px-3 py-2">
                                <img :src="car.image_url" :alt="car.name" class="h-full w-full object-contain transition duration-200 group-hover:scale-[1.03]">
                            </div>
                        </div>

                        <!-- Bottom Specs + Price -->
                        <div class="flex items-center justify-between gap-2 border-t border-[#F1F3F5] pt-3">
                            <div class="flex items-center gap-3 text-[11.5px] text-[#475467]">
                                <span class="inline-flex items-center gap-1">
                                    <svg class="h-3.5 w-3.5 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span x-text="car.seats + ' Seats'"></span>
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <svg class="h-3.5 w-3.5 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                                    <span x-text="car.transmission"></span>
                                </span>
                            </div>
                            <p class="text-[15px] font-bold text-[#181D23] tabular-nums whitespace-nowrap">
                                <span x-text="fmt(car.daily_rate)"></span><span class="text-[11px] font-normal text-[#667085]">/day</span>
                            </p>
                        </div>
                    </div>
                </template>

                <div x-show="filteredCars.length === 0" x-cloak class="sm:col-span-2 rounded-[18px] border border-[#E5E7EB] bg-white p-12 text-center">
                    <p class="text-[15px] font-semibold text-[#181D23]">No vehicles match your current filters</p>
                    <p class="mt-1 text-[13px] text-[#667085]">Try clearing a filter or adjusting your search query.</p>
                    <button type="button" @click="clearAll()" class="btn-primary mt-4">Show All Vehicles</button>
                </div>
            </div>

            @if($vehicles instanceof \Illuminate\Pagination\LengthAwarePaginator && $vehicles->hasPages())
                <div class="mt-6">{{ $vehicles->links() }}</div>
            @endif
        </div>

        <!-- 3. Right-Hand Sticky Split Vehicle Preview & Live Booking Drawer (Fills Full Viewport Height) -->
        <aside class="w-full lg:w-[390px] xl:w-[430px] 2xl:w-[465px] shrink-0 lg:sticky lg:top-20" x-show="selectedCar" x-cloak>
            <div class="overflow-hidden rounded-[22px] border border-[#E5E7EB] bg-white shadow-[0_10px_30px_rgba(24,29,35,0.08)] flex flex-col lg:min-h-[calc(100vh-6.5rem)]">
                <!-- Upper White Preview Panel -->
                <div class="p-5 pb-4 bg-white shrink-0">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-full border border-[#E5E7EB] bg-[#F4F5F7] px-2.5 py-1 text-[11px] font-semibold text-[#343D48]" x-text="selectedCar?.category_name"></span>
                        <div class="flex items-center gap-1.5">
                            <a :href="selectedCar?.detail_url"
                               class="inline-flex items-center gap-1 rounded-full border border-[#E5E7EB] bg-white px-3 py-1 text-[11.5px] font-medium text-[#181D23] hover:bg-[#F1F3F5] transition">
                                <span>Full Details</span>
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                            </a>
                        </div>
                    </div>

                    <div class="my-4 flex h-[175px] 2xl:h-[205px] items-center justify-center">
                        <img :src="selectedCar?.image_url" :alt="selectedCar?.name" class="h-full w-full object-contain">
                    </div>

                    <div class="flex items-baseline justify-between gap-3 pt-1">
                        <div class="min-w-0">
                            <h2 class="text-[20px] font-bold tracking-tight text-[#181D23] truncate" x-text="selectedCar?.name"></h2>
                            <p class="text-[12px] text-[#667085]" x-text="(selectedCar?.year || '') + ' • ' + (selectedCar?.registration_number || '')"></p>
                        </div>
                        <p class="text-[18px] font-bold text-[#181D23] tabular-nums shrink-0">
                            <span x-text="fmt(selectedCar?.daily_rate)"></span><span class="text-[11.5px] font-normal text-[#667085]">/day</span>
                        </p>
                    </div>
                </div>

                <!-- Lower Deep Charcoal Booking Drawer (#181D23 — Stretches cleanly to bottom) -->
                <div class="bg-[#181D23] p-5 text-white rounded-t-[20px] flex-1 flex flex-col justify-between gap-5">
                    <div class="space-y-4">
                    <!-- Car Overview Spec Pills -->
                    <div>
                        <p class="text-[12px] font-semibold text-slate-300 mb-2">Car Overview</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-2 xl:grid-cols-4 gap-2 text-[11px]">
                            <div class="rounded-xl border border-white/10 bg-white/[0.06] px-2.5 py-2 text-center">
                                <p class="text-slate-400 text-[10px]">Fuel</p>
                                <p class="font-semibold text-white mt-0.5 truncate" x-text="selectedCar?.fuel_type"></p>
                            </div>
                            <div class="rounded-xl border border-white/10 bg-white/[0.06] px-2.5 py-2 text-center">
                                <p class="text-slate-400 text-[10px]">Seats</p>
                                <p class="font-semibold text-white mt-0.5" x-text="(selectedCar?.seats || 0) + ' Seats'"></p>
                            </div>
                            <div class="rounded-xl border border-white/10 bg-white/[0.06] px-2.5 py-2 text-center">
                                <p class="text-slate-400 text-[10px]">Gearbox</p>
                                <p class="font-semibold text-white mt-0.5 truncate" x-text="selectedCar?.transmission"></p>
                            </div>
                            <div class="rounded-xl border border-white/10 bg-white/[0.06] px-2.5 py-2 text-center">
                                <p class="text-slate-400 text-[10px]">Allowance</p>
                                <p class="font-semibold text-white mt-0.5" x-text="(selectedCar?.included_km || 0) + ' km'"></p>
                            </div>
                        </div>
                    </div>

                    <!-- 3-Tier Plan Selector (Hourly / Daily / Monthly) -->
                    <div>
                        <p class="text-[12px] font-semibold text-slate-300 mb-2">Plans</p>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" @click="plan = 'hourly'"
                                    :class="plan === 'hourly' ? 'border-white bg-white/15 ring-1 ring-white/40' : 'border-white/10 bg-white/[0.04] hover:bg-white/[0.08]'"
                                    class="rounded-xl border p-2.5 text-left transition cursor-pointer">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-md text-[11px] font-bold"
                                      :class="plan === 'hourly' ? 'bg-white text-[#181D23]' : 'bg-white/10 text-slate-300'">1h</span>
                                <p class="mt-2 text-[11px] text-slate-300">Hourly</p>
                                <p class="text-[12px] font-bold text-white tabular-nums mt-0.5 truncate" x-text="fmt(selectedCar?.hourly_rate)"></p>
                            </button>
                            <button type="button" @click="plan = 'daily'"
                                    :class="plan === 'daily' ? 'border-white bg-white/15 ring-1 ring-white/40' : 'border-white/10 bg-white/[0.04] hover:bg-white/[0.08]'"
                                    class="rounded-xl border p-2.5 text-left transition cursor-pointer">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-md text-[11px] font-bold"
                                      :class="plan === 'daily' ? 'bg-white text-[#181D23]' : 'bg-white/10 text-slate-300'">24</span>
                                <p class="mt-2 text-[11px] text-slate-300">Daily</p>
                                <p class="text-[12px] font-bold text-white tabular-nums mt-0.5 truncate" x-text="fmt(selectedCar?.daily_rate)"></p>
                            </button>
                            <button type="button" @click="plan = 'monthly'"
                                    :class="plan === 'monthly' ? 'border-white bg-white/15 ring-1 ring-white/40' : 'border-white/10 bg-white/[0.04] hover:bg-white/[0.08]'"
                                    class="rounded-xl border p-2.5 text-left transition cursor-pointer">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-md text-[11px] font-bold"
                                      :class="plan === 'monthly' ? 'bg-white text-[#181D23]' : 'bg-white/10 text-slate-300'">30</span>
                                <p class="mt-2 text-[11px] text-slate-300">Monthly</p>
                                <p class="text-[12px] font-bold text-white tabular-nums mt-0.5 truncate" x-text="fmt(selectedCar?.monthly_rate)"></p>
                            </button>
                        </div>
                    </div>

                    <!-- Pick-up Branch, Mode & Dates -->
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <p class="text-[12px] font-semibold text-slate-300">Pick-up Location &amp; Mode</p>
                            <div class="inline-flex rounded-lg bg-white/10 p-0.5 text-[11px]">
                                <button type="button" @click="rentalType = 'self_drive'"
                                        :class="rentalType === 'self_drive' ? 'bg-white text-[#181D23] font-semibold' : 'text-slate-300'"
                                        class="rounded-md px-2 py-0.5 transition cursor-pointer">Self-Drive</button>
                                <button type="button" @click="rentalType = 'chauffeur'"
                                        :class="rentalType === 'chauffeur' ? 'bg-white text-[#181D23] font-semibold' : 'text-slate-300'"
                                        class="rounded-md px-2 py-0.5 transition cursor-pointer">Chauffeur</button>
                            </div>
                        </div>
                        <div class="relative">
                            <select x-model="pickupBranchId"
                                    class="w-full rounded-xl border border-white/15 bg-white/[0.08] px-3 py-2.5 text-[12.5px] text-white focus:border-white focus:outline-none">
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" class="text-[#181D23]">{{ $b->name }} — {{ $b->city }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10.5px] text-slate-400 mb-1">Pick-up</label>
                                <input type="datetime-local" x-model="pickupAt"
                                       class="w-full rounded-xl border border-white/15 bg-white/[0.08] px-2.5 py-2 text-[11.5px] text-white focus:border-white focus:outline-none [color-scheme:dark]">
                            </div>
                            <div>
                                <label class="block text-[10.5px] text-slate-400 mb-1">Return</label>
                                <input type="datetime-local" x-model="returnAt"
                                       class="w-full rounded-xl border border-white/15 bg-white/[0.08] px-2.5 py-2 text-[11.5px] text-white focus:border-white focus:outline-none [color-scheme:dark]">
                            </div>
                        </div>
                    </div>

                    </div>

                    <!-- Sticky Price + Crisp Book Now CTA -->
                    <div class="flex items-center justify-between gap-3 border-t border-white/10 pt-4">
                        <div>
                            <p class="text-[19px] font-bold text-white tabular-nums leading-tight">
                                <span x-text="activePlanPrice()"></span><span class="text-[11.5px] font-normal text-slate-400" x-text="activePlanUnit()"></span>
                            </p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Deposit: <span x-text="fmt(selectedCar?.security_deposit)"></span></p>
                        </div>
                        <a :href="checkoutLink()"
                           class="inline-flex items-center justify-center rounded-xl bg-white px-6 py-2.5 text-[13.5px] font-semibold text-[#181D23] hover:bg-[#F1F3F5] transition shadow-sm shrink-0">
                            Book Now
                        </a>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</section>
