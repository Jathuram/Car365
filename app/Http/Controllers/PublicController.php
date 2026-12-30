<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\PromoCode;
use App\Models\Review;
use App\Models\SupportTicket;
use App\Models\TransferRoute;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\NumberGenerator;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PublicController extends Controller
{
    public const PERMIT_FEE = 12500.0;

    public const DELIVERY_LOCATIONS = [
        'colombo_branch' => ['label' => 'Colombo Head Office', 'fee' => 0],
        'bia_airport' => ['label' => 'Bandaranaike Airport (BIA)', 'fee' => 2500],
        'negombo_hotel' => ['label' => 'Negombo Hotel / Beach', 'fee' => 2000],
        'colombo_hotel' => ['label' => 'Colombo City Hotel Delivery', 'fee' => 2000],
        'kandy_branch' => ['label' => 'Kandy City Branch', 'fee' => 4500],
        'galle_coast' => ['label' => 'Galle / South Coast', 'fee' => 12000],
        'sigiriya' => ['label' => 'Sigiriya / Dambulla', 'fee' => 14000],
        'nuwara_eliya' => ['label' => 'Nuwara Eliya', 'fee' => 14000],
        'ella' => ['label' => 'Ella / Hill Country', 'fee' => 15000],
    ];

    public function __construct(
        protected AvailabilityService $availabilityService,
        protected PricingService $pricingService,
        protected BookingService $bookingService,
    ) {}

    public function home()
    {
        $vehicles = Vehicle::with(['category', 'branch'])
            ->withCount(['bookings', 'reviews' => fn ($q) => $q->where('is_approved', true)])
            ->withAvg(['reviews' => fn ($q) => $q->where('is_approved', true)], 'rating')
            ->rentable()
            ->orderByDesc('is_featured')
            ->orderBy('daily_rate')
            ->get();
        $featuredVehicles = $vehicles->where('is_featured', true)->take(4);
        if ($featuredVehicles->count() < 4) {
            $featuredVehicles = $vehicles->take(4);
        }
        $categories = VehicleCategory::active()
            ->withCount(['vehicles' => fn ($q) => $q->rentable()])
            ->with(['vehicles' => fn ($q) => $q->rentable()->orderBy('daily_rate')->limit(1)])
            ->orderBy('sort_order')
            ->get();
        $branches = Branch::active()->get();
        $reviews = Review::with(['customer', 'vehicle'])->where('is_approved', true)->where('is_featured', true)->latest()->limit(6)->get();
        $totalFleet = $vehicles->count();
        $featuredTransfers = TransferRoute::active()->orderByDesc('is_featured')->limit(4)->get();
        $latestBlogs = BlogPost::published()->orderByDesc('published_at')->limit(3)->get();

        $stats = [
            'total_vehicles' => Vehicle::whereNotIn('status', ['retired'])->count(),
            'completed_rentals' => Booking::where('status', 'completed')->count(),
            'registered_customers' => Customer::count(),
            'active_branches' => $branches->count(),
        ];

        return view('public.home', compact(
            'vehicles', 'featuredVehicles', 'categories', 'branches',
            'reviews', 'totalFleet', 'featuredTransfers', 'latestBlogs', 'stats'
        ));
    }

    public function fleet(Request $request)
    {
        $categories = VehicleCategory::active()->orderBy('sort_order')->get();
        $branches = Branch::active()->get();

        $pickupAt = $request->input('pickup_at');
        $returnAt = $request->input('return_at');
        if (!$pickupAt && $request->filled('pickup_date')) {
            $pickupAt = $request->input('pickup_date') . 'T' . ($request->input('pickup_time') ?: '09:00');
        }
        if (!$returnAt && $request->filled('return_date')) {
            $returnAt = $request->input('return_date') . 'T' . ($request->input('return_time') ?: '09:00');
        }
        $hasDates = $pickupAt && $returnAt && strtotime($returnAt) > strtotime($pickupAt);

        if ($hasDates) {
            $vehicles = $this->availabilityService->availableVehicles(
                Carbon::parse($pickupAt),
                Carbon::parse($returnAt),
                $request->filled('category_id') ? (int) $request->category_id : null,
                $request->filled('branch_id') ? (int) $request->branch_id : null,
                $request->input('transmission') ?: null,
                $request->input('fuel_type') ?: null,
                $request->filled('seats') ? (int) $request->seats : null
            );
            if ($request->filled('max_price')) {
                $vehicles = $vehicles->where('daily_rate', '<=', (float) $request->max_price);
            }
            if ($request->filled('q')) {
                $term = strtolower($request->q);
                $vehicles = $vehicles->filter(fn ($v) => str_contains(strtolower($v->name . ' ' . $v->brand . ' ' . $v->model), $term));
            }
            $isSearchResults = true;
        } else {
            $query = Vehicle::with(['category', 'branch'])
                ->withCount(['bookings', 'reviews' => fn ($q) => $q->where('is_approved', true)])
                ->withAvg(['reviews' => fn ($q) => $q->where('is_approved', true)], 'rating')
                ->rentable();
            if ($request->filled('category_id')) {
                $query->where('category_id', $request->category_id);
            }
            if ($request->filled('branch_id')) {
                $query->where('branch_id', $request->branch_id);
            }
            if ($request->filled('transmission')) {
                $query->where('transmission', $request->transmission);
            }
            if ($request->filled('fuel_type')) {
                $query->where('fuel_type', $request->fuel_type);
            }
            if ($request->filled('seats')) {
                $query->where('seats', '>=', (int) $request->seats);
            }
            if ($request->filled('max_price')) {
                $query->where('daily_rate', '<=', (float) $request->max_price);
            }
            if ($request->filled('q')) {
                $term = '%' . $request->q . '%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('brand', 'like', $term)->orWhere('model', 'like', $term));
            }
            $sort = $request->input('sort', 'price_asc');
            match ($sort) {
                'price_desc' => $query->orderByDesc('daily_rate'),
                'newest' => $query->orderByDesc('year'),
                default => $query->orderBy('daily_rate'),
            };
            $vehicles = $query->paginate(12)->withQueryString();
            $isSearchResults = $request->anyFilled(['q', 'category_id', 'branch_id', 'transmission', 'fuel_type', 'seats', 'max_price']);
        }

        return view('public.fleet', compact('vehicles', 'categories', 'branches', 'hasDates', 'pickupAt', 'returnAt', 'isSearchResults'));
    }

    public function showVehicle(Request $request, Vehicle $vehicle)
    {
        $vehicle->load(['category', 'branch', 'images', 'reviews' => fn ($q) => $q->where('is_approved', true)->with('customer')->latest()]);
        $addons = Addon::active()->get();
        $branches = Branch::active()->get();
        $pickupAt = $request->input('pickup_at', now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i'));
        $returnAt = $request->input('return_at', now()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i'));
        $deliveryLocations = self::DELIVERY_LOCATIONS;
        $permitFee = self::PERMIT_FEE;

        $similar = Vehicle::with(['category', 'branch'])->rentable()
            ->where('id', '!=', $vehicle->id)
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$vehicle->category_id])
            ->orderBy('daily_rate')
            ->limit(3)->get();

        $upcomingBlocks = Booking::where('vehicle_id', $vehicle->id)
            ->whereIn('status', ['confirmed', 'ready_for_pickup', 'active'])
            ->where('return_at', '>=', now())
            ->orderBy('pickup_at')
            ->limit(6)
            ->get(['pickup_at', 'return_at', 'status']);

        return view('public.vehicle-show', compact(
            'vehicle', 'addons', 'branches', 'pickupAt', 'returnAt',
            'similar', 'deliveryLocations', 'permitFee', 'upcomingBlocks'
        ));
    }

    protected function resolveLocationFee(?string $key): float
    {
        if (!$key || !isset(self::DELIVERY_LOCATIONS[$key])) {
            return 0.0;
        }
        return (float) self::DELIVERY_LOCATIONS[$key]['fee'];
    }

    protected function evaluatePromo(?string $code, float $subtotal): array
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return ['promo' => null, 'valid' => null, 'amount' => 0.0, 'message' => null];
        }
        $promo = PromoCode::where('code', $code)->first();
        if (!$promo) {
            return ['promo' => null, 'valid' => false, 'amount' => 0.0, 'message' => 'Promo code not found.'];
        }
        $res = $promo->calculateDiscount($subtotal);
        return ['promo' => $res['valid'] ? $promo : null] + $res;
    }

    public function quote(Request $request)
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'pickup_at' => ['required', 'date'],
            'return_at' => ['required', 'date', 'after:pickup_at'],
            'rental_type' => ['nullable', 'in:self_drive,chauffeur'],
            'addons' => ['nullable', 'array'],
            'pickup_location_key' => ['nullable', 'string'],
            'dropoff_location_key' => ['nullable', 'string'],
            'needs_permit' => ['nullable', 'boolean'],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ]);

        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        $available = $this->availabilityService->isVehicleAvailable($vehicle->id, $data['pickup_at'], $data['return_at']);
        $conflict = $available ? null : $this->availabilityService->getVehicleConflictReason($vehicle->id, $data['pickup_at'], $data['return_at']);

        $addonInputs = collect($data['addons'] ?? [])->map(fn ($id) => ['id' => (int) $id, 'quantity' => 1])->toArray();
        $pickupFee = $this->resolveLocationFee($data['pickup_location_key'] ?? null);
        $dropoffFee = $this->resolveLocationFee($data['dropoff_location_key'] ?? null);
        $permitFee = (!empty($data['needs_permit']) && ($data['rental_type'] ?? 'self_drive') === 'self_drive') ? self::PERMIT_FEE : 0.0;

        // Preliminary quote without promo to evaluate promo threshold & percentage cleanly
        $baseQuote = $this->pricingService->calculate(
            $vehicle,
            $data['pickup_at'],
            $data['return_at'],
            $data['rental_type'] ?? 'self_drive',
            null,
            $addonInputs,
            $pickupFee + $permitFee,
            $dropoffFee
        );

        $promoEval = $this->evaluatePromo($data['promo_code'] ?? null, (float) $baseQuote['taxable_amount']);
        $quote = $promoEval['amount'] > 0
            ? $this->pricingService->calculate(
                $vehicle,
                $data['pickup_at'],
                $data['return_at'],
                $data['rental_type'] ?? 'self_drive',
                null,
                $addonInputs,
                $pickupFee + $permitFee,
                $dropoffFee,
                $promoEval['amount']
            )
            : $baseQuote;

        $quote['pickup_location_fee'] = $pickupFee;
        $quote['dropoff_location_fee'] = $dropoffFee;
        $quote['permit_fee'] = $permitFee;
        $quote['promo_discount'] = $promoEval['amount'];
        $quote['promo_valid'] = $promoEval['valid'];
        $quote['promo_message'] = $promoEval['message'];

        return response()->json([
            'available' => $available,
            'conflict' => $conflict,
            'quote' => $quote,
            'formatted' => [
                'rental_amount' => money($quote['rental_amount']),
                'seasonal_adjustment' => money($quote['seasonal_adjustment']),
                'weekend_surcharge' => money($quote['weekend_surcharge']),
                'long_term_discount' => money($quote['long_term_discount']),
                'driver_charge' => money($quote['driver_charge']),
                'delivery_charge' => money($pickupFee + $dropoffFee),
                'permit_fee' => money($permitFee),
                'addons_total' => money($quote['addons_total']),
                'promo_discount' => money($promoEval['amount']),
                'tax_amount' => money($quote['tax_amount']),
                'total_amount' => money($quote['total_amount']),
                'security_deposit' => money($quote['security_deposit']),
            ],
        ]);
    }

    public function checkout(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate([
            'pickup_at' => ['nullable', 'date'],
            'return_at' => ['nullable', 'date'],
            'rental_type' => ['nullable', 'in:self_drive,chauffeur'],
            'pickup_branch_id' => ['nullable', 'exists:branches,id'],
            'return_branch_id' => ['nullable', 'exists:branches,id'],
            'pickup_location_key' => ['nullable', 'string'],
            'dropoff_location_key' => ['nullable', 'string'],
            'needs_permit' => ['nullable'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'addons' => ['nullable', 'array'],
        ]);

        $pickupAt = $data['pickup_at'] ?? now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i');
        $returnAt = $data['return_at'] ?? now()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i');
        if (Carbon::parse($returnAt)->lessThanOrEqualTo(Carbon::parse($pickupAt))) {
            $returnAt = Carbon::parse($pickupAt)->addDays(2)->format('Y-m-d\TH:i');
        }
        $rentalType = $data['rental_type'] ?? 'self_drive';
        $selectedAddons = array_map('intval', $data['addons'] ?? []);
        $pickupLocKey = $data['pickup_location_key'] ?? 'colombo_branch';
        $dropoffLocKey = $data['dropoff_location_key'] ?? 'colombo_branch';
        $needsPermit = filter_var($data['needs_permit'] ?? false, FILTER_VALIDATE_BOOLEAN) && $rentalType === 'self_drive';
        $promoCodeInput = strtoupper(trim((string) ($data['promo_code'] ?? '')));

        $pickupFee = $this->resolveLocationFee($pickupLocKey);
        $dropoffFee = $this->resolveLocationFee($dropoffLocKey);
        $permitFee = $needsPermit ? self::PERMIT_FEE : 0.0;

        $addonInputs = array_map(fn ($id) => ['id' => $id, 'quantity' => 1], $selectedAddons);
        $baseQuote = $this->pricingService->calculate($vehicle, $pickupAt, $returnAt, $rentalType, null, $addonInputs, $pickupFee + $permitFee, $dropoffFee);
        $promoEval = $this->evaluatePromo($promoCodeInput, (float) $baseQuote['taxable_amount']);
        $quote = $promoEval['amount'] > 0
            ? $this->pricingService->calculate($vehicle, $pickupAt, $returnAt, $rentalType, null, $addonInputs, $pickupFee + $permitFee, $dropoffFee, $promoEval['amount'])
            : $baseQuote;

        $available = $this->availabilityService->isVehicleAvailable($vehicle->id, $pickupAt, $returnAt);
        $conflict = $available ? null : $this->availabilityService->getVehicleConflictReason($vehicle->id, $pickupAt, $returnAt);

        $branches = Branch::active()->get();
        $addons = Addon::active()->get();
        $customer = Auth::user()?->customer;
        $deliveryLocations = self::DELIVERY_LOCATIONS;

        return view('public.checkout', compact(
            'vehicle', 'pickupAt', 'returnAt', 'rentalType', 'selectedAddons',
            'pickupLocKey', 'dropoffLocKey', 'pickupFee', 'dropoffFee',
            'needsPermit', 'permitFee', 'promoCodeInput', 'promoEval', 'deliveryLocations',
            'quote', 'available', 'conflict', 'branches', 'addons', 'customer'
        ));
    }

    public function submitBooking(Request $request, Vehicle $vehicle)
    {
        $user = Auth::user();
        $rules = [
            'pickup_at' => ['required', 'date', 'after_or_equal:today'],
            'return_at' => ['required', 'date', 'after:pickup_at'],
            'pickup_branch_id' => ['required', 'exists:branches,id'],
            'return_branch_id' => ['required', 'exists:branches,id'],
            'rental_type' => ['required', 'in:self_drive,chauffeur'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['integer', 'exists:addons,id'],
            'pickup_location_key' => ['nullable', 'string'],
            'dropoff_location_key' => ['nullable', 'string'],
            'needs_permit' => ['nullable', 'boolean'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
            'dropoff_location' => ['nullable', 'string', 'max:255'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
        ];

        if (!$user || !$user->customer) {
            $rules += [
                'full_name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150'],
                'phone' => ['required', 'string', 'max:40'],
                'id_type' => ['required', 'in:nic,passport'],
                'id_number' => ['required', 'string', 'max:60'],
                'driving_licence_no' => ['nullable', 'string', 'max:60'],
            ];
        }

        $data = $request->validate($rules);

        if ($user && $user->customer) {
            $customer = $user->customer;
        } else {
            $customer = Customer::firstOrCreate(
                ['id_number' => strtoupper($data['id_number'])],
                [
                    'user_id' => $user?->id,
                    'customer_code' => NumberGenerator::next('CUS', 'customers', 'customer_code', false),
                    'full_name' => $data['full_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'id_type' => $data['id_type'],
                    'driving_licence_no' => $data['driving_licence_no'] ?? null,
                    'branch_id' => $data['pickup_branch_id'],
                ]
            );
        }

        $addonInputs = collect($data['addons'] ?? [])->map(fn ($id) => ['id' => (int) $id, 'quantity' => 1])->toArray();
        $pickupFee = $this->resolveLocationFee($data['pickup_location_key'] ?? null);
        $dropoffFee = $this->resolveLocationFee($data['dropoff_location_key'] ?? null);
        $needsPermit = !empty($data['needs_permit']) && $data['rental_type'] === 'self_drive';
        $permitFee = $needsPermit ? self::PERMIT_FEE : 0.0;

        $baseQuote = $this->pricingService->calculate(
            $vehicle,
            $data['pickup_at'],
            $data['return_at'],
            $data['rental_type'],
            null,
            $addonInputs,
            $pickupFee + $permitFee,
            $dropoffFee
        );
        $promoEval = $this->evaluatePromo($data['promo_code'] ?? null, (float) $baseQuote['taxable_amount']);

        $notesParts = [];
        if (!empty($data['special_requests'])) {
            $notesParts[] = $data['special_requests'];
        }
        if ($needsPermit) {
            $notesParts[] = 'Requested Temporary Sri Lanka Driving Permit (+' . money($permitFee) . ')';
        }
        if ($promoEval['promo']) {
            $notesParts[] = "Promo Code Applied: {$promoEval['promo']->code} (-" . money($promoEval['amount']) . ')';
        }

        $pickupLabel = $data['pickup_location'] ?: (self::DELIVERY_LOCATIONS[$data['pickup_location_key'] ?? '']['label'] ?? null);
        $dropoffLabel = $data['dropoff_location'] ?: (self::DELIVERY_LOCATIONS[$data['dropoff_location_key'] ?? '']['label'] ?? null);

        $booking = $this->bookingService->createBooking([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'pickup_branch_id' => $data['pickup_branch_id'],
            'return_branch_id' => $data['return_branch_id'],
            'rental_type' => $data['rental_type'],
            'pickup_at' => $data['pickup_at'],
            'return_at' => $data['return_at'],
            'addons' => $addonInputs,
            'delivery_charge' => $pickupFee + $permitFee,
            'collection_charge' => $dropoffFee,
            'discount_amount' => $promoEval['amount'],
            'booking_source' => 'online',
            'status' => 'pending',
            'pickup_location' => $pickupLabel,
            'dropoff_location' => $dropoffLabel,
            'special_requests' => implode(' | ', $notesParts) ?: null,
        ]);

        if ($promoEval['promo']) {
            $promoEval['promo']->increment('used_count');
        }

        session()->put('recent_booking_number', $booking->booking_number);

        return redirect()->route('booking.confirmation', $booking->booking_number)
            ->with('success', 'Your reservation request has been submitted!');
    }

    public function confirmation(string $bookingNumber)
    {
        $booking = Booking::with(['vehicle', 'customer', 'pickupBranch', 'returnBranch', 'addons', 'invoices'])
            ->where('booking_number', $bookingNumber)
            ->firstOrFail();

        $user = Auth::user();
        $allowed = session('recent_booking_number') === $bookingNumber
            || ($user && $user->isStaff())
            || ($user && $user->customer && (int) $user->customer->id === (int) $booking->customer_id);
        abort_unless($allowed, 403, 'Unauthorized access to booking confirmation.');

        return view('public.confirmation', compact('booking'));
    }

    public function services()
    {
        $branches = Branch::active()->get();
        $featuredTransfers = TransferRoute::active()->orderByDesc('is_featured')->limit(4)->get();
        return view('public.services', compact('branches', 'featuredTransfers'));
    }

    public function sitemap()
    {
        $vehicles = Vehicle::rentable()->orderBy('id')->get(['id', 'updated_at']);
        $posts = BlogPost::published()->orderByDesc('published_at')->get(['slug', 'updated_at']);

        return response()
            ->view('public.sitemap', compact('vehicles', 'posts'))
            ->header('Content-Type', 'application/xml');
    }

    public function about()
    {
        $branches = Branch::active()->get();
        $vehicleCount = Vehicle::rentable()->count();
        return view('public.about', compact('branches', 'vehicleCount'));
    }

    public function contact()
    {
        $branches = Branch::active()->get();
        return view('public.contact', compact('branches'));
    }

    public function submitContact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $messageBody = !empty($data['phone'])
            ? "Phone: {$data['phone']}\n\n{$data['message']}"
            : $data['message'];

        SupportTicket::create([
            'ticket_number' => NumberGenerator::next('TKT', 'support_tickets', 'ticket_number'),
            'customer_id' => Auth::user()?->customer?->id,
            'contact_name' => $data['name'],
            'contact_email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $messageBody,
            'priority' => 'normal',
            'status' => 'open',
        ]);

        return back()->with('success', 'Thank you! Your inquiry has been received and our team will respond shortly.');
    }

    public function faq()
    {
        return view('public.faq');
    }

    public function terms()
    {
        return view('public.terms');
    }

    public function privacy()
    {
        return view('public.privacy');
    }
}
