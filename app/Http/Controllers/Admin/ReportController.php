<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\MaintenanceRecord;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SecurityDeposit;
use App\Models\Vehicle;
use App\Services\ExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $report = $request->input('report', 'revenue');
        $financialReports = ['revenue', 'income_expense', 'outstanding', 'deposits', 'refunds', 'vehicle_profit'];
        if (in_array($report, $financialReports, true) && !auth()->user()->hasPermission('reports.financial')) {
            $report = 'bookings';
        }
        $from = $request->filled('from_date') ? Carbon::parse($request->from_date)->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to_date') ? Carbon::parse($request->to_date)->endOfDay() : now()->endOfMonth();
        $user = auth()->user();
        $branchId = (!$user->isSuperAdmin() && $user->branch_id)
            ? $user->branch_id
            : ($request->filled('branch_id') ? (int) $request->branch_id : null);
        $vehicleId = $request->filled('vehicle_id') ? (int) $request->vehicle_id : null;

        $branches = Branch::active()->get();
        $vehicles = Vehicle::orderBy('name')->get();

        $data = $this->buildReport($report, $from, $to, $branchId, $vehicleId);

        if ($request->input('export') === 'excel') {
            return ExportService::downloadExcel(
                "ceylondrive_{$report}_" . now()->format('Ymd'),
                $data['headers'],
                $data['rows']
            );
        }

        if ($request->input('export') === 'pdf') {
            $pdf = Pdf::loadView('pdf.report', [
                'title' => $data['title'],
                'subtitle' => "Period: {$from->format('d M Y')} to {$to->format('d M Y')}",
                'headers' => $data['headers'],
                'rows' => $data['rows'],
                'summary' => $data['summary'],
            ])->setPaper('a4', 'landscape');
            return $pdf->download("ceylondrive_{$report}_" . now()->format('Ymd') . '.pdf');
        }

        return view('admin.reports.index', compact('report', 'from', 'to', 'branchId', 'vehicleId', 'branches', 'vehicles', 'data'));
    }

    protected function buildReport(string $report, Carbon $from, Carbon $to, ?int $branchId, ?int $vehicleId): array
    {
        $days = max(1, $from->diffInDays($to) + 1);

        return match ($report) {
            'revenue' => (function () use ($from, $to, $branchId) {
                $payments = Payment::with(['booking.vehicle', 'customer', 'branch'])
                    ->where('status', 'completed')
                    ->where('payment_type', '!=', 'deposit')
                    ->whereBetween('paid_at', [$from, $to])
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->orderByDesc('paid_at')->get();
                return [
                    'title' => 'Rental Revenue Report',
                    'headers' => ['Receipt #', 'Date', 'Booking #', 'Customer', 'Branch', 'Method', 'Type', 'Amount (LKR)'],
                    'rows' => $payments->map(fn ($p) => [
                        $p->receipt_number, $p->paid_at->format('Y-m-d H:i'), $p->booking?->booking_number,
                        $p->customer?->full_name, $p->branch?->name, strtoupper($p->method_code),
                        ucfirst($p->payment_type), number_format((float) $p->amount, 2, '.', ''),
                    ])->toArray(),
                    'summary' => ['Transactions' => $payments->count(), 'Total Revenue' => money($payments->sum('amount'))],
                ];
            })(),
            'income_expense' => (function () use ($from, $to, $branchId) {
                $rev = (float) Payment::where('status', 'completed')->where('payment_type', '!=', 'deposit')->whereBetween('paid_at', [$from, $to])->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('amount');
                $exp = (float) Expense::where('status', 'approved')->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('amount');
                $mnt = (float) MaintenanceRecord::where('status', 'completed')->whereBetween('start_at', [$from, $to])->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('total_cost');
                $depHeld = (float) SecurityDeposit::when($branchId, fn ($q) => $q->where('branch_id', $branchId))->get()->sum(fn ($d) => $d->available_to_refund);
                $net = $rev - $exp - $mnt;
                return [
                    'title' => 'Income & Expense Summary',
                    'headers' => ['Metric', 'Category', 'Amount (LKR)'],
                    'rows' => [
                        ['Rental Revenue Collected', 'Income', number_format($rev, 2, '.', '')],
                        ['Approved Operating Expenses', 'Expense', number_format($exp, 2, '.', '')],
                        ['Completed Maintenance Costs', 'Expense', number_format($mnt, 2, '.', '')],
                        ['Estimated Operating Profit', 'Profit', number_format($net, 2, '.', '')],
                        ['Refundable Deposits Held (Liability)', 'Memo Only', number_format($depHeld, 2, '.', '')],
                    ],
                    'summary' => ['Revenue' => money($rev), 'Expenses + Maint.' => money($exp + $mnt), 'Est. Profit' => money($net)],
                ];
            })(),
            'outstanding' => (function () use ($branchId) {
                $bookings = Booking::with(['customer', 'vehicle', 'pickupBranch'])
                    ->whereNotIn('status', ['cancelled', 'no_show'])
                    ->where('balance_amount', '>', 0)
                    ->when($branchId, fn ($q) => $q->where('pickup_branch_id', $branchId))
                    ->orderByDesc('balance_amount')->get();
                return [
                    'title' => 'Outstanding Payments Report',
                    'headers' => ['Booking #', 'Customer', 'Phone', 'Vehicle', 'Status', 'Grand Total', 'Paid', 'Balance (LKR)'],
                    'rows' => $bookings->map(fn ($b) => [
                        $b->booking_number, $b->customer?->full_name, $b->customer?->phone,
                        $b->vehicle?->registration_number, strtoupper($b->status),
                        number_format((float) $b->grand_total, 2, '.', ''),
                        number_format((float) $b->paid_amount, 2, '.', ''),
                        number_format((float) $b->balance_amount, 2, '.', ''),
                    ])->toArray(),
                    'summary' => ['Accounts' => $bookings->count(), 'Total Outstanding' => money($bookings->sum('balance_amount'))],
                ];
            })(),
            'deposits' => (function () use ($branchId) {
                $deposits = SecurityDeposit::with(['booking', 'customer', 'branch'])
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->latest()->get();
                return [
                    'title' => 'Security Deposits & Refunds Report',
                    'headers' => ['Booking #', 'Customer', 'Branch', 'Required', 'Collected', 'Deducted', 'Refunded', 'Balance Held', 'Status'],
                    'rows' => $deposits->map(fn ($d) => [
                        $d->booking?->booking_number, $d->customer?->full_name, $d->branch?->name,
                        number_format((float) $d->required_amount, 2, '.', ''),
                        number_format((float) $d->collected_amount, 2, '.', ''),
                        number_format((float) $d->deducted_amount, 2, '.', ''),
                        number_format((float) $d->refunded_amount, 2, '.', ''),
                        number_format($d->available_to_refund, 2, '.', ''),
                        strtoupper($d->status),
                    ])->toArray(),
                    'summary' => ['Collected' => money($deposits->sum('collected_amount')), 'Refunded' => money($deposits->sum('refunded_amount')), 'Currently Held' => money($deposits->sum(fn ($d) => $d->available_to_refund))],
                ];
            })(),
            'vehicle_profit' => (function () use ($from, $to, $branchId, $vehicleId, $days) {
                $list = Vehicle::with('branch')
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->when($vehicleId, fn ($q) => $q->where('id', $vehicleId))
                    ->get();
                $rows = [];
                $totRev = 0; $totExp = 0;
                foreach ($list as $v) {
                    $rev = (float) Payment::whereHas('booking', fn ($b) => $b->where('vehicle_id', $v->id))
                        ->where('status', 'completed')->where('payment_type', '!=', 'deposit')
                        ->whereBetween('paid_at', [$from, $to])->sum('amount');
                    $exp = (float) Expense::where('vehicle_id', $v->id)->where('status', 'approved')
                        ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->sum('amount');
                    $mnt = (float) MaintenanceRecord::where('vehicle_id', $v->id)->where('status', 'completed')
                        ->whereBetween('start_at', [$from, $to])->sum('total_cost');
                    $rentedDays = (int) Booking::where('vehicle_id', $v->id)->whereNotIn('status', ['cancelled', 'no_show'])
                        ->where('pickup_at', '<=', $to)->where('return_at', '>=', $from)->sum('duration_days');
                    $util = min(100, round(($rentedDays / $days) * 100, 1));
                    $profit = $rev - ($exp + $mnt);
                    $totRev += $rev; $totExp += ($exp + $mnt);
                    $rows[] = [$v->registration_number, $v->name, $v->branch?->name, "{$util}%", number_format($rev, 2, '.', ''), number_format($exp + $mnt, 2, '.', ''), number_format($profit, 2, '.', '')];
                }
                return [
                    'title' => 'Vehicle Utilization & Profitability Report',
                    'headers' => ['Reg #', 'Vehicle', 'Branch', 'Utilization', 'Revenue (LKR)', 'Expenses + Maint.', 'Est. Profit (LKR)'],
                    'rows' => $rows,
                    'summary' => ['Vehicles' => count($rows), 'Total Revenue' => money($totRev), 'Net Profit' => money($totRev - $totExp)],
                ];
            })(),
            'bookings' => (function () use ($from, $to, $branchId, $vehicleId) {
                $bookings = Booking::with(['customer', 'vehicle', 'pickupBranch'])
                    ->whereBetween('pickup_at', [$from, $to])
                    ->when($branchId, fn ($q) => $q->where('pickup_branch_id', $branchId))
                    ->when($vehicleId, fn ($q) => $q->where('vehicle_id', $vehicleId))
                    ->latest('pickup_at')->get();
                return [
                    'title' => 'Booking History Report',
                    'headers' => ['Booking #', 'Customer', 'Vehicle', 'Branch', 'Pickup', 'Return', 'Source', 'Status', 'Total (LKR)'],
                    'rows' => $bookings->map(fn ($b) => [
                        $b->booking_number, $b->customer?->full_name, $b->vehicle?->name, $b->pickupBranch?->name,
                        $b->pickup_at->format('Y-m-d'), $b->return_at->format('Y-m-d'), ucfirst($b->booking_source),
                        strtoupper($b->status), number_format((float) $b->grand_total, 2, '.', ''),
                    ])->toArray(),
                    'summary' => ['Bookings' => $bookings->count(), 'Total Value' => money($bookings->sum('grand_total'))],
                ];
            })(),
            'overdue' => (function () use ($branchId) {
                $list = Booking::with(['customer', 'vehicle', 'pickupBranch'])
                    ->where('status', 'active')->where('return_at', '<', now())
                    ->when($branchId, fn ($q) => $q->where('pickup_branch_id', $branchId))
                    ->orderBy('return_at')->get();
                return [
                    'title' => 'Overdue Rentals Report',
                    'headers' => ['Booking #', 'Customer', 'Phone', 'Vehicle', 'Due Return', 'Hours Late', 'Balance (LKR)'],
                    'rows' => $list->map(fn ($b) => [
                        $b->booking_number, $b->customer?->full_name, $b->customer?->phone, $b->vehicle?->registration_number,
                        $b->return_at->format('Y-m-d H:i'), $b->return_at->diffInHours(now()), number_format((float) $b->balance_amount, 2, '.', ''),
                    ])->toArray(),
                    'summary' => ['Overdue Count' => $list->count(), 'Balance Due' => money($list->sum('balance_amount'))],
                ];
            })(),
            'cancellations' => (function () use ($from, $to, $branchId) {
                $list = Booking::with(['customer', 'vehicle'])
                    ->whereIn('status', ['cancelled', 'no_show'])
                    ->whereBetween('updated_at', [$from, $to])
                    ->when($branchId, fn ($q) => $q->where('pickup_branch_id', $branchId))
                    ->latest()->get();
                return [
                    'title' => 'Cancellations & No-Show Report',
                    'headers' => ['Booking #', 'Customer', 'Vehicle', 'Status', 'Cancelled At', 'Reason', 'Value (LKR)'],
                    'rows' => $list->map(fn ($b) => [
                        $b->booking_number, $b->customer?->full_name, $b->vehicle?->name, strtoupper($b->status),
                        $b->cancelled_at?->format('Y-m-d H:i') ?? '-', $b->cancellation_reason ?? '-',
                        number_format((float) $b->total_amount, 2, '.', ''),
                    ])->toArray(),
                    'summary' => ['Cancelled / No-Show' => $list->count(), 'Lost Value' => money($list->sum('total_amount'))],
                ];
            })(),
            'maintenance' => (function () use ($from, $to, $branchId, $vehicleId) {
                $list = MaintenanceRecord::with(['vehicle', 'supplier'])
                    ->whereBetween('start_at', [$from, $to])
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->when($vehicleId, fn ($q) => $q->where('vehicle_id', $vehicleId))
                    ->latest('start_at')->get();
                return [
                    'title' => 'Maintenance History Report',
                    'headers' => ['Ref #', 'Vehicle', 'Title', 'Supplier', 'Date', 'Status', 'Total Cost (LKR)'],
                    'rows' => $list->map(fn ($m) => [
                        $m->reference_no, $m->vehicle?->registration_number, $m->title, $m->supplier?->name ?? '-',
                        $m->start_at->format('Y-m-d'), strtoupper($m->status), number_format((float) $m->total_cost, 2, '.', ''),
                    ])->toArray(),
                    'summary' => ['Records' => $list->count(), 'Total Cost' => money($list->sum('total_cost'))],
                ];
            })(),
            'drivers' => (function () {
                $drivers = Driver::withCount(['assignments as completed_trips' => fn ($q) => $q->where('status', 'completed')])
                    ->withSum(['assignments as total_allowance' => fn ($q) => $q->where('status', 'completed')], 'allowance_amount')
                    ->get();
                return [
                    'title' => 'Driver Performance Report',
                    'headers' => ['Code', 'Driver Name', 'Licence #', 'Expiry', 'Status', 'Completed Trips', 'Allowances (LKR)', 'Rating'],
                    'rows' => $drivers->map(fn ($d) => [
                        $d->driver_code, $d->full_name, $d->licence_number, $d->licence_expiry->format('Y-m-d'),
                        strtoupper($d->status), $d->completed_trips, number_format((float) ($d->total_allowance ?? 0), 2, '.', ''), $d->rating_avg,
                    ])->toArray(),
                    'summary' => ['Active Drivers' => $drivers->where('status', '!=', 'inactive')->count()],
                ];
            })(),
            'customers' => (function () {
                $customers = Customer::withCount('bookings')->withSum(['bookings as lifetime_value' => fn ($q) => $q->whereNotIn('status', ['cancelled', 'no_show'])], 'paid_amount')->get();
                return [
                    'title' => 'Customer History & Value Report',
                    'headers' => ['Code', 'Customer', 'Phone', 'ID #', 'Verified', 'Bookings', 'Lifetime Paid (LKR)'],
                    'rows' => $customers->map(fn ($c) => [
                        $c->customer_code, $c->full_name, $c->phone, $c->id_number, $c->is_verified ? 'Yes' : 'No',
                        $c->bookings_count, number_format((float) ($c->lifetime_value ?? 0), 2, '.', ''),
                    ])->toArray(),
                    'summary' => ['Customers' => $customers->count()],
                ];
            })(),
            'refunds' => (function () use ($from, $to, $branchId) {
                $list = Refund::with(['booking', 'customer', 'branch'])
                    ->whereBetween('created_at', [$from, $to])
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->latest()->get();
                return [
                    'title' => 'Refunds Report',
                    'headers' => ['Refund #', 'Booking #', 'Customer', 'Branch', 'Type', 'Method', 'Amount (LKR)', 'Status'],
                    'rows' => $list->map(fn ($r) => [
                        $r->refund_number, $r->booking?->booking_number, $r->customer?->full_name, $r->branch?->name,
                        ucfirst(str_replace('_', ' ', $r->type)), strtoupper($r->method_code),
                        number_format((float) $r->amount, 2, '.', ''), strtoupper($r->status),
                    ])->toArray(),
                    'summary' => ['Requests' => $list->count(), 'Processed Total' => money($list->where('status', 'processed')->sum('amount'))],
                ];
            })(),
            'branches' => (function () use ($from, $to) {
                $branches = Branch::withCount('vehicles')->get();
                $rows = [];
                foreach ($branches as $br) {
                    $rev = (float) Payment::where('branch_id', $br->id)->where('status', 'completed')->where('payment_type', '!=', 'deposit')->whereBetween('paid_at', [$from, $to])->sum('amount');
                    $exp = (float) Expense::where('branch_id', $br->id)->where('status', 'approved')->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->sum('amount');
                    $bks = Booking::where('pickup_branch_id', $br->id)->whereBetween('pickup_at', [$from, $to])->count();
                    $rows[] = [$br->code, $br->name, $br->city, $br->vehicles_count, $bks, number_format($rev, 2, '.', ''), number_format($exp, 2, '.', ''), number_format($rev - $exp, 2, '.', '')];
                }
                return [
                    'title' => 'Branch Performance Report',
                    'headers' => ['Code', 'Branch', 'City', 'Fleet', 'Bookings', 'Revenue (LKR)', 'Expenses (LKR)', 'Profit (LKR)'],
                    'rows' => $rows,
                    'summary' => ['Branches' => count($rows)],
                ];
            })(),
            default => ['title' => 'Report', 'headers' => [], 'rows' => [], 'summary' => []],
        };
    }
}
