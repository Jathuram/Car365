<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $branches = Branch::active()->get();

        $branchId = (!$user->isSuperAdmin() && $user->branch_id)
            ? $user->branch_id
            : ($request->filled('branch_id') ? (int) $request->branch_id : null);
        $currentBranch = $branchId ? $branches->firstWhere('id', $branchId) : null;

        $period = $request->input('period', 'month');
        if ($request->filled('from_date') || $request->filled('to_date')) {
            $period = 'custom';
            $fromDate = $request->filled('from_date') ? Carbon::parse($request->from_date)->startOfDay() : now()->startOfMonth();
            $toDate = $request->filled('to_date') ? Carbon::parse($request->to_date)->endOfDay() : now()->endOfMonth();
        } else {
            [$fromDate, $toDate] = match ($period) {
                'today' => [now()->startOfDay(), now()->endOfDay()],
                'year' => [now()->startOfYear(), now()->endOfYear()],
                'all' => [now()->subYears(5)->startOfYear(), now()->endOfDay()],
                default => [now()->startOfMonth(), now()->endOfMonth()],
            };
        }

        $periodDays = max(1, $fromDate->diffInDays($toDate) + 1);
        $prevFrom = $fromDate->copy()->subDays($periodDays);
        $prevTo = $fromDate->copy()->subSecond();

        $vehicleQuery = Vehicle::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $totalVehicles = (clone $vehicleQuery)->count();
        $availableVehicles = (clone $vehicleQuery)->where('status', 'available')->count();
        $reservedVehicles = (clone $vehicleQuery)->where('status', 'reserved')->count();
        $rentedVehicles = (clone $vehicleQuery)->where('status', 'rented')->count();
        $maintenanceVehicles = (clone $vehicleQuery)->where('status', 'maintenance')->count();

        $bookingQuery = Booking::query()->when($branchId, fn ($q) => $q->where('pickup_branch_id', $branchId));
        $activeRentals = (clone $bookingQuery)->where('status', 'active')->count();
        $overdueRentals = (clone $bookingQuery)->where('status', 'active')->where('return_at', '<', now())->count();
        $pendingBookings = (clone $bookingQuery)->where('status', 'pending')->count();

        // Today's actual schedule (pickups & returns)
        $todaySchedule = (clone $bookingQuery)
            ->with(['customer', 'vehicle'])
            ->where(function ($q) {
                $q->where(fn ($p) => $p->whereDate('pickup_at', today())->whereIn('status', ['pending', 'confirmed', 'ready_for_pickup']))
                  ->orWhere(fn ($r) => $r->whereDate('return_at', today())->where('status', 'active'));
            })
            ->orderBy('pickup_at')
            ->limit(8)
            ->get();

        $upcomingReturns = (clone $bookingQuery)
            ->with(['customer', 'vehicle'])
            ->where('status', 'active')
            ->where('return_at', '>=', now())
            ->orderBy('return_at')
            ->limit(5)
            ->get();

        $outstandingBookings = (clone $bookingQuery)
            ->with(['customer', 'vehicle'])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('balance_amount', '>', 0)
            ->orderByDesc('balance_amount')
            ->limit(5)
            ->get();

        $todayPickups = (clone $bookingQuery)->whereDate('pickup_at', today())->whereIn('status', ['confirmed', 'ready_for_pickup', 'pending'])->count();
        $todayReturns = (clone $bookingQuery)->whereDate('return_at', today())->where('status', 'active')->count();

        $totalCustomers = Customer::when($branchId, fn ($q) => $q->where('branch_id', $branchId))->count();
        $pendingPayments = (float) (clone $bookingQuery)->whereNotIn('status', ['cancelled', 'no_show'])->sum('balance_amount');

        $monthlyRevenue = (float) Payment::query()
            ->where('status', 'completed')
            ->where('payment_type', '!=', 'deposit')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereBetween('paid_at', [$fromDate, $toDate])
            ->sum('amount');

        $prevRevenue = (float) Payment::query()
            ->where('status', 'completed')
            ->where('payment_type', '!=', 'deposit')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereBetween('paid_at', [$prevFrom, $prevTo])
            ->sum('amount');

        $revenueDiffPct = $prevRevenue > 0 ? round((($monthlyRevenue - $prevRevenue) / $prevRevenue) * 100, 1) : null;

        $monthlyExpenses = (float) Expense::query()
            ->where('status', 'approved')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereBetween('expense_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->sum('amount');

        $prevExpenses = (float) Expense::query()
            ->where('status', 'approved')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereBetween('expense_date', [$prevFrom->toDateString(), $prevTo->toDateString()])
            ->sum('amount');

        $expenseDiffPct = $prevExpenses > 0 ? round((($monthlyExpenses - $prevExpenses) / $prevExpenses) * 100, 1) : null;

        $estimatedProfit = $monthlyRevenue - $monthlyExpenses;
        $rentableCount = max(1, (clone $vehicleQuery)->whereNotIn('status', ['inactive', 'retired'])->count());
        $utilization = round((($rentedVehicles + $reservedVehicles) / $rentableCount) * 100, 1);

        $expiringInsurance = (clone $vehicleQuery)
            ->whereNotNull('insurance_expiry')
            ->whereDate('insurance_expiry', '<=', now()->addDays(30))
            ->orderBy('insurance_expiry')->limit(4)->get();

        $expiringLicences = (clone $vehicleQuery)
            ->whereNotNull('revenue_licence_expiry')
            ->whereDate('revenue_licence_expiry', '<=', now()->addDays(30))
            ->orderBy('revenue_licence_expiry')->limit(4)->get();

        $serviceDueVehicles = (clone $vehicleQuery)
            ->where(function ($q) {
                $q->whereDate('service_due_date', '<=', now()->addDays(14))
                  ->orWhereColumn('current_mileage', '>=', 'service_due_mileage');
            })->limit(4)->get();

        $expiringDriverLicences = Driver::whereDate('licence_expiry', '<=', now()->addDays(30))->limit(4)->get();

        $recentBookings = (clone $bookingQuery)
            ->with(['customer', 'vehicle', 'pickupBranch'])
            ->latest()
            ->limit(6)
            ->get();

        // Fleet availability preview panel (show available + in-service vehicles cleanly)
        $fleetAvailabilityPreview = (clone $vehicleQuery)
            ->with('category')
            ->whereIn('status', ['available', 'maintenance', 'reserved', 'rented'])
            ->orderByRaw("CASE status WHEN 'available' THEN 1 WHEN 'maintenance' THEN 2 WHEN 'reserved' THEN 3 ELSE 4 END")
            ->orderBy('daily_rate')
            ->limit(5)
            ->get();

        // Performance Report grouped bar chart (Last 6 Months default, or This Year Jan-Dec)
        $chartRange = $request->input('chart_range', '6m');
        $chartLabels = [];
        $chartRevenue = [];
        $chartExpenses = [];
        $activeMonthIndex = -1;

        if ($chartRange === '6m') {
            for ($i = 5; $i >= 0; $i--) {
                $m = now()->subMonths($i);
                $chartLabels[] = $m->format('M Y');
                if ($m->isSameMonth(now())) {
                    $activeMonthIndex = count($chartLabels) - 1;
                }
                $chartRevenue[] = (float) Payment::where('status', 'completed')
                    ->where('payment_type', '!=', 'deposit')
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->whereBetween('paid_at', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()])
                    ->sum('amount');
                $chartExpenses[] = (float) Expense::where('status', 'approved')
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->whereBetween('expense_date', [$m->copy()->startOfMonth()->toDateString(), $m->copy()->endOfMonth()->toDateString()])
                    ->sum('amount');
            }
        } else {
            $year = now()->year;
            for ($month = 1; $month <= 12; $month++) {
                $m = Carbon::create($year, $month, 1);
                $chartLabels[] = strtoupper($m->format('M'));
                if ($month === now()->month) {
                    $activeMonthIndex = $month - 1;
                }
                $chartRevenue[] = (float) Payment::where('status', 'completed')
                    ->where('payment_type', '!=', 'deposit')
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->whereBetween('paid_at', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()])
                    ->sum('amount');
                $chartExpenses[] = (float) Expense::where('status', 'approved')
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->whereBetween('expense_date', [$m->copy()->startOfMonth()->toDateString(), $m->copy()->endOfMonth()->toDateString()])
                    ->sum('amount');
            }
        }

        // First active/confirmed booking IDs for quick handover/return links
        $firstHandoverBooking = (clone $bookingQuery)->whereIn('status', ['confirmed', 'ready_for_pickup'])->orderBy('pickup_at')->value('id');
        $firstActiveBooking = (clone $bookingQuery)->where('status', 'active')->orderBy('return_at')->value('id');

        return view('admin.dashboard', compact(
            'branches', 'branchId', 'currentBranch', 'period', 'fromDate', 'toDate', 'chartRange', 'activeMonthIndex',
            'totalVehicles', 'availableVehicles', 'reservedVehicles', 'rentedVehicles', 'maintenanceVehicles',
            'activeRentals', 'todayPickups', 'todayReturns', 'overdueRentals', 'pendingBookings',
            'todaySchedule', 'upcomingReturns', 'outstandingBookings', 'fleetAvailabilityPreview',
            'totalCustomers', 'pendingPayments', 'monthlyRevenue', 'prevRevenue', 'revenueDiffPct',
            'monthlyExpenses', 'prevExpenses', 'expenseDiffPct', 'estimatedProfit', 'utilization',
            'expiringInsurance', 'expiringLicences', 'serviceDueVehicles', 'expiringDriverLicences',
            'recentBookings', 'chartLabels', 'chartRevenue', 'chartExpenses',
            'firstHandoverBooking', 'firstActiveBooking'
        ));
    }

    public function globalSearch(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['vehicles' => [], 'customers' => [], 'bookings' => []]);
        }

        $user = Auth::user();
        $like = '%' . $q . '%';

        $vehicles = $user->hasPermission('vehicles.view')
            ? Vehicle::forBranch($user)->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('registration_number', 'like', $like)->orWhere('brand', 'like', $like))
                ->limit(5)->get(['id', 'name', 'registration_number', 'status'])
                ->map(fn ($v) => ['label' => "{$v->registration_number} — {$v->name}", 'meta' => ucfirst($v->status), 'url' => route('admin.vehicles.show', $v)])
            : collect();

        $customers = $user->hasPermission('customers.view')
            ? Customer::where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('id_number', 'like', $like)->orWhere('email', 'like', $like))
                ->limit(5)->get(['id', 'full_name', 'phone', 'customer_code'])
                ->map(fn ($c) => ['label' => $c->full_name, 'meta' => "{$c->customer_code} • {$c->phone}", 'url' => route('admin.customers.show', $c)])
            : collect();

        $bookings = $user->hasPermission('bookings.view')
            ? Booking::forBranch($user)->with('vehicle:id,registration_number')->where(fn ($w) => $w->where('booking_number', 'like', $like)->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', $like)))
                ->limit(5)->get(['id', 'booking_number', 'vehicle_id', 'status'])
                ->map(fn ($b) => ['label' => $b->booking_number, 'meta' => ($b->vehicle?->registration_number ?? '') . ' • ' . ucfirst(str_replace('_', ' ', $b->status)), 'url' => route('admin.bookings.show', $b)])
            : collect();

        return response()->json([
            'vehicles' => $vehicles->values(),
            'customers' => $customers->values(),
            'bookings' => $bookings->values(),
        ]);
    }
}
