<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Branch;
use App\Models\PartnerInquiry;
use App\Models\PermitApplication;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\VehicleCategory;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StorefrontServicesController extends Controller
{
    public const PERMIT_BASE_FEE = 12500.0;
    public const PERMIT_DELIVERY_FEES = [
        'airport_pickup' => 0.0,
        'branch_pickup' => 0.0,
        'hotel_delivery' => 1500.0,
    ];

    // --- Driving Permits ---
    public function permits()
    {
        $branches = Branch::active()->get();
        $permitFee = self::PERMIT_BASE_FEE;
        $deliveryFees = self::PERMIT_DELIVERY_FEES;
        return view('public.permits', compact('branches', 'permitFee', 'deliveryFees'));
    }

    public function submitPermit(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'nationality' => ['required', 'string', 'max:80'],
            'passport_number' => ['required', 'string', 'max:60'],
            'home_licence_number' => ['required', 'string', 'max:80'],
            'licence_country' => ['required', 'string', 'max:80'],
            'arrival_date' => ['required', 'date', 'after_or_equal:today'],
            'delivery_method' => ['required', 'in:airport_pickup,hotel_delivery,branch_pickup'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'vehicle_classes' => ['required', 'array', 'min:1'],
            'vehicle_classes.*' => ['in:car,van,suv,motorcycle'],
            'passport_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'licence_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $passportPath = $request->hasFile('passport_file')
            ? $request->file('passport_file')->store('private/permits', 'local')
            : null;
        $licencePath = $request->hasFile('licence_file')
            ? $request->file('licence_file')->store('private/permits', 'local')
            : null;

        $deliveryFee = self::PERMIT_DELIVERY_FEES[$data['delivery_method']] ?? 0.0;
        $totalFee = self::PERMIT_BASE_FEE + $deliveryFee;

        $app = PermitApplication::create([
            'reference_number' => NumberGenerator::next('PRM', 'permit_applications', 'reference_number'),
            'customer_id' => Auth::user()?->customer?->id,
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'nationality' => $data['nationality'],
            'passport_number' => strtoupper($data['passport_number']),
            'home_licence_number' => strtoupper($data['home_licence_number']),
            'licence_country' => $data['licence_country'],
            'arrival_date' => $data['arrival_date'],
            'delivery_method' => $data['delivery_method'],
            'delivery_address' => $data['delivery_address'] ?? null,
            'vehicle_classes' => $data['vehicle_classes'],
            'permit_fee' => self::PERMIT_BASE_FEE,
            'delivery_fee' => $deliveryFee,
            'total_fee' => $totalFee,
            'passport_file_path' => $passportPath,
            'licence_file_path' => $licencePath,
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('pages.permits')
            ->with('success', "Driving permit application {$app->reference_number} submitted! Total fee: " . money($app->total_fee) . '. Our permits desk will verify and contact you shortly.');
    }

    // --- Airport & Islandwide Transfers ---
    public function transfers(Request $request)
    {
        $routes = TransferRoute::active()->orderByDesc('is_featured')->orderBy('sedan_price')->get();
        $selectedRouteId = $request->integer('route_id') ?: ($routes->first()?->id ?? null);
        return view('public.transfers', compact('routes', 'selectedRouteId'));
    }

    public function submitTransfer(Request $request)
    {
        $data = $request->validate([
            'transfer_route_id' => ['nullable', 'exists:transfer_routes,id'],
            'pickup_location' => ['required', 'string', 'max:200'],
            'dropoff_location' => ['required', 'string', 'max:200'],
            'pickup_at' => ['required', 'date', 'after_or_equal:today'],
            'flight_number' => ['nullable', 'string', 'max:40'],
            'passengers' => ['required', 'integer', 'min:1', 'max:16'],
            'luggage' => ['required', 'integer', 'min:0', 'max:20'],
            'vehicle_class' => ['required', 'in:sedan,suv,van,luxury'],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $quoted = 0.0;
        if (!empty($data['transfer_route_id'])) {
            $route = TransferRoute::find($data['transfer_route_id']);
            if ($route) {
                $quoted = $route->priceForClass($data['vehicle_class']);
            }
        }
        if ($quoted <= 0) {
            $quoted = match ($data['vehicle_class']) {
                'suv' => 18500.0,
                'van' => 21000.0,
                'luxury' => 32000.0,
                default => 12500.0,
            };
        }

        $tb = TransferBooking::create([
            'reference_number' => NumberGenerator::next('TRF', 'transfer_bookings', 'reference_number'),
            'customer_id' => Auth::user()?->customer?->id,
            'transfer_route_id' => $data['transfer_route_id'] ?? null,
            'pickup_location' => $data['pickup_location'],
            'dropoff_location' => $data['dropoff_location'],
            'pickup_at' => $data['pickup_at'],
            'flight_number' => $data['flight_number'] ?? null,
            'passengers' => $data['passengers'],
            'luggage' => $data['luggage'],
            'vehicle_class' => $data['vehicle_class'],
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'quoted_price' => $quoted,
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('pages.transfers')
            ->with('success', "Transfer booking {$tb->reference_number} received! Fixed fare: " . money($tb->quoted_price) . '. Our dispatch team will confirm your chauffeur shortly.');
    }

    // --- Blogs & Travel Guides ---
    public function blogs(Request $request)
    {
        $categories = BlogPost::published()->distinct()->pluck('category');
        $query = BlogPost::published()->orderByDesc('published_at');
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('excerpt', 'like', $term));
        }
        $posts = $query->paginate(9)->withQueryString();
        return view('public.blogs', compact('posts', 'categories'));
    }

    public function showBlog(string $slug)
    {
        $post = BlogPost::published()->where('slug', $slug)->firstOrFail();
        $related = BlogPost::published()->where('id', '!=', $post->id)->orderByDesc('published_at')->limit(3)->get();
        return view('public.blog-show', compact('post', 'related'));
    }

    // --- Fleet Partners ---
    public function partners()
    {
        $categories = VehicleCategory::active()->orderBy('sort_order')->get();
        return view('public.partners', compact('categories'));
    }

    public function submitPartner(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'city' => ['required', 'string', 'max:80'],
            'vehicle_make_model' => ['required', 'string', 'max:150'],
            'vehicle_year' => ['required', 'integer', 'min:2005', 'max:' . (date('Y') + 1)],
            'vehicle_category' => ['required', 'string', 'max:60'],
            'registration_number' => ['nullable', 'string', 'max:40'],
            'expected_monthly_rate' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $inquiry = PartnerInquiry::create([
            'reference_number' => NumberGenerator::next('PRT', 'partner_inquiries', 'reference_number'),
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'city' => $data['city'],
            'vehicle_make_model' => $data['vehicle_make_model'],
            'vehicle_year' => $data['vehicle_year'],
            'vehicle_category' => $data['vehicle_category'],
            'registration_number' => $data['registration_number'] ?? null,
            'expected_monthly_rate' => $data['expected_monthly_rate'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()->route('pages.partners')
            ->with('success', "Partner application {$inquiry->reference_number} submitted! Our fleet onboarding manager will contact you within 24 hours.");
    }
}
