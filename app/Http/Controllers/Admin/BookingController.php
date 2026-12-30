<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\DriverAssignment;
use App\Models\Vehicle;
use App\Services\AuditService;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookingService,
        protected AvailabilityService $availabilityService,
        protected PricingService $pricingService,
    ) {}

    public function index(Request $request)
    {
        $query = Booking::with(['customer', 'vehicle', 'pickupBranch', 'returnBranch', 'driver'])
            ->forBranch(Auth::user());

        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(function ($q) use ($term) {
                $q->where('booking_number', 'like', $term)
                  ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', $term)->orWhere('phone', 'like', $term))
                  ->orWhereHas('vehicle', fn ($v) => $v->where('name', 'like', $term)->orWhere('registration_number', 'like', $term));
            });
        }
        if ($request->filled('status')) {
            if ($request->status === 'overdue') {
                $query->where('status', 'active')->where('return_at', '<', now());
            } else {
                $query->where('status', $request->status);
            }
        }
        if ($request->filled('branch_id')) {
            $query->where('pickup_branch_id', $request->branch_id);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('pickup_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('pickup_at', '<=', $request->to_date);
        }

        $bookings = $query->latest()->paginate(15)->withQueryString();
        $branches = Branch::active()->get();

        return view('admin.bookings.index', compact('bookings', 'branches'));
    }

    public function calendar(Request $request)
    {
        $month = $request->filled('month') ? Carbon::parse($request->month . '-01') : now()->startOfMonth();
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $bookings = Booking::with(['customer', 'vehicle'])
            ->forBranch(Auth::user())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('pickup_at', '<=', $end)
            ->where('return_at', '>=', $start)
            ->orderBy('pickup_at')
            ->get();

        $vehicles = Vehicle::forBranch(Auth::user())->rentable()->orderBy('name')->get();

        return view('admin.bookings.calendar', compact('month', 'start', 'end', 'bookings', 'vehicles'));
    }

    public function create(Request $request)
    {
        $customers = Customer::where('is_restricted', false)->orderBy('full_name')->get();
        $vehicles = Vehicle::forBranch(Auth::user())->rentable()->with('category')->orderBy('name')->get();
        $branches = Branch::active()->get();
        $drivers = Driver::where('status', '!=', 'inactive')->orderBy('full_name')->get();
        $addons = Addon::active()->get();

        return view('admin.bookings.create', compact('customers', 'vehicles', 'branches', 'drivers', 'addons'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'pickup_branch_id' => ['required', 'exists:branches,id'],
            'return_branch_id' => ['required', 'exists:branches,id'],
            'rental_type' => ['required', 'in:self_drive,chauffeur'],
            'driver_id' => ['nullable', 'exists:drivers,id'],
            'pickup_at' => ['required', 'date'],
            'return_at' => ['required', 'date', 'after:pickup_at'],
            'booking_source' => ['required', 'in:counter,phone,online'],
            'status' => ['required', 'in:pending,confirmed'],
            'delivery_charge' => ['nullable', 'numeric', 'min:0'],
            'collection_charge' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:255'],
            'addons' => ['nullable', 'array'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
            'dropoff_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $addonInputs = collect($data['addons'] ?? [])->map(fn ($id) => ['id' => (int) $id, 'quantity' => 1])->toArray();
        $data['addons'] = $addonInputs;

        $booking = $this->bookingService->createBooking($data);

        return redirect()->route('admin.bookings.show', $booking)->with('success', "Booking {$booking->booking_number} created successfully.");
    }

    public function show(Booking $booking)
    {
        abort_unless(
            Auth::user()->canAccessBranch($booking->pickup_branch_id) || Auth::user()->canAccessBranch($booking->return_branch_id),
            403,
            'You do not have access to this branch booking.'
        );
        $booking->load([
            'customer.documents', 'vehicle.category', 'pickupBranch', 'returnBranch', 'driver',
            'addons', 'statusHistories.changer', 'agreements', 'handover.staff', 'vehicleReturn.staff',
            'payments.receiver', 'invoices.items', 'securityDeposit', 'refunds', 'damages',
        ]);
        $availableDrivers = $this->availabilityService->availableDrivers($booking->pickup_at, $booking->return_at, $booking->id);

        return view('admin.bookings.show', compact('booking', 'availableDrivers'));
    }

    public function handleCustomerRequest(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'type' => ['required', 'in:extension,cancellation'],
            'action' => ['required', 'in:approve,dismiss'],
        ]);

        if ($data['type'] === 'extension') {
            if ($data['action'] === 'approve' && $booking->requested_return_at) {
                $this->bookingService->extendOrReschedule($booking, $booking->pickup_at, $booking->requested_return_at, 'Approved customer extension request');
                return back()->with('success', 'Customer extension request approved and booking repriced.');
            }
            $booking->update(['extension_requested_at' => null, 'requested_return_at' => null]);
            return back()->with('success', 'Extension request dismissed.');
        }

        if ($data['type'] === 'cancellation') {
            if ($data['action'] === 'approve') {
                abort_unless(Auth::user()->hasPermission('bookings.cancel'), 403);
                $booking->update(['cancellation_requested_at' => null]);
                $this->bookingService->updateStatus($booking, 'cancelled', $booking->cancellation_reason ?: 'Approved customer cancellation request');
                return back()->with('success', 'Customer cancellation request approved.');
            }
            $booking->update(['cancellation_requested_at' => null]);
            return back()->with('success', 'Cancellation request dismissed.');
        }

        return back();
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,ready_for_pickup,active,completed,cancelled,no_show'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['status'] === 'cancelled' && !Auth::user()->hasPermission('bookings.cancel')) {
            abort(403, 'You do not have permission to cancel bookings.');
        }

        $this->bookingService->updateStatus($booking, $data['status'], $data['note'] ?? null);

        return back()->with('success', "Booking status updated to {$data['status']}.");
    }

    public function reschedule(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'pickup_at' => ['required', 'date'],
            'return_at' => ['required', 'date', 'after:pickup_at'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->bookingService->extendOrReschedule(
            $booking,
            Carbon::parse($data['pickup_at']),
            Carbon::parse($data['return_at']),
            $data['note'] ?? null
        );

        return back()->with('success', 'Booking dates and pricing updated successfully.');
    }

    public function assignDriver(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'driver_id' => ['required', 'exists:drivers,id'],
        ]);

        $driver = Driver::findOrFail($data['driver_id']);
        if (!$this->availabilityService->isDriverAvailable($driver->id, $booking->pickup_at, $booking->return_at, $booking->id)) {
            return back()->with('error', "Driver {$driver->full_name} is not available or licence expires before return.");
        }

        DriverAssignment::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'driver_id' => $driver->id,
                'vehicle_id' => $booking->vehicle_id,
                'start_at' => $booking->pickup_at,
                'end_at' => $booking->return_at,
                'allowance_amount' => round((float) $driver->allowance_per_day * $booking->duration_days, 2),
                'status' => 'assigned',
            ]
        );

        $booking->update(['driver_id' => $driver->id, 'rental_type' => 'chauffeur']);
        AuditService::log('update', 'bookings', "Assigned driver {$driver->full_name} to booking {$booking->booking_number}", $booking);

        return back()->with('success', "Driver {$driver->full_name} assigned.");
    }

    public function checkQuote(Request $request)
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'pickup_at' => ['required', 'date'],
            'return_at' => ['required', 'date', 'after:pickup_at'],
            'rental_type' => ['nullable', 'in:self_drive,chauffeur'],
            'driver_id' => ['nullable', 'exists:drivers,id'],
            'addons' => ['nullable', 'array'],
            'delivery_charge' => ['nullable', 'numeric'],
            'collection_charge' => ['nullable', 'numeric'],
            'discount_amount' => ['nullable', 'numeric'],
        ]);

        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        $driver = !empty($data['driver_id']) ? Driver::find($data['driver_id']) : null;
        $available = $this->availabilityService->isVehicleAvailable($vehicle->id, $data['pickup_at'], $data['return_at']);
        $conflict = $available ? null : $this->availabilityService->getVehicleConflictReason($vehicle->id, $data['pickup_at'], $data['return_at']);
        $addonInputs = collect($data['addons'] ?? [])->map(fn ($id) => ['id' => (int) $id, 'quantity' => 1])->toArray();

        $quote = $this->pricingService->calculate(
            $vehicle,
            $data['pickup_at'],
            $data['return_at'],
            $data['rental_type'] ?? 'self_drive',
            $driver,
            $addonInputs,
            (float) ($data['delivery_charge'] ?? 0),
            (float) ($data['collection_charge'] ?? 0),
            (float) ($data['discount_amount'] ?? 0)
        );

        return response()->json(['available' => $available, 'conflict' => $conflict, 'quote' => $quote]);
    }
}
