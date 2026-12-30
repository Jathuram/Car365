<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\SecurityDeposit;
use App\Services\AuditService;
use App\Services\NumberGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function payments(Request $request)
    {
        $user = Auth::user();
        $branchId = (!$user->isSuperAdmin() && $user->branch_id) ? $user->branch_id : null;

        $query = Payment::with(['booking.vehicle', 'customer', 'branch', 'receiver'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        if ($request->filled('payment_type')) {
            $query->where('payment_type', $request->payment_type);
        }
        if ($request->filled('method_code')) {
            $query->where('method_code', $request->method_code);
        }
        if ($request->filled('date')) {
            $query->whereDate('paid_at', $request->date);
        }
        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(fn ($q) => $q->where('receipt_number', 'like', $term)
                ->orWhere('reference_number', 'like', $term)
                ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', $term)));
        }

        $payments = $query->latest('paid_at')->paginate(20)->withQueryString();
        $methods = PaymentMethod::active()->get();
        $bookings = Booking::with('customer')->forBranch($user)->whereNotIn('status', ['cancelled', 'no_show'])->latest()->limit(50)->get();

        // Daily Cashier Summary (explicitly separated: Rental Revenue vs Refundable Deposits)
        $summaryDate = $request->input('date', today()->toDateString());
        $dailyCashier = Payment::where('status', 'completed')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereDate('paid_at', $summaryDate)
            ->select('method_code', 'payment_type', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('method_code', 'payment_type')
            ->get();
        $dailyRentalTotal = (float) $dailyCashier->where('payment_type', '!=', 'deposit')->sum('total');
        $dailyDepositTotal = (float) $dailyCashier->where('payment_type', 'deposit')->sum('total');
        $dailyTotal = $dailyRentalTotal + $dailyDepositTotal;

        return view('admin.finance.payments', compact('payments', 'methods', 'bookings', 'dailyCashier', 'dailyRentalTotal', 'dailyDepositTotal', 'dailyTotal', 'summaryDate'));
    }

    public function recordPayment(Request $request)
    {
        $data = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'payment_type' => ['required', 'in:advance,rental,balance,deposit,extra_charge'],
            'method_code' => ['required', 'string', 'max:40'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Never store raw 13-19 digit card numbers
        if (!empty($data['reference_number']) && preg_match('/\b\d{13,19}\b/', preg_replace('/[\s-]/', '', $data['reference_number']))) {
            return back()->with('error', 'Security policy: Do not enter full card numbers or CVV codes. Use only POS approval/reference codes.');
        }

        $payment = DB::transaction(function () use ($data) {
            $booking = Booking::lockForUpdate()->findOrFail($data['booking_id']);
            $method = PaymentMethod::where('code', $data['method_code'])->first();
            $invoice = $booking->invoices()->where('status', '!=', 'void')->latest()->first();

            $payment = Payment::create([
                'receipt_number' => NumberGenerator::next('RCP', 'payments', 'receipt_number'),
                'booking_id' => $booking->id,
                'invoice_id' => $data['payment_type'] === 'deposit' ? null : $invoice?->id,
                'customer_id' => $booking->customer_id,
                'branch_id' => $booking->pickup_branch_id,
                'payment_method_id' => $method?->id,
                'method_code' => $data['method_code'],
                'payment_type' => $data['payment_type'],
                'amount' => round((float) $data['amount'], 2),
                'reference_number' => $data['reference_number'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
                'status' => 'completed',
                'received_by' => Auth::id(),
                'notes' => $data['notes'] ?? null,
            ]);

            if ($data['payment_type'] === 'deposit') {
                $deposit = $booking->securityDeposit()->firstOrCreate(
                    ['booking_id' => $booking->id],
                    ['customer_id' => $booking->customer_id, 'branch_id' => $booking->pickup_branch_id, 'required_amount' => $booking->security_deposit]
                );
                $newCollected = (float) $deposit->collected_amount + (float) $payment->amount;
                $deposit->update(['collected_amount' => $newCollected, 'status' => 'held']);
            } else {
                $booking->recalculateFinancials();
            }

            AuditService::log('payment', 'finance', "Recorded {$payment->payment_type} payment {$payment->receipt_number} (" . money($payment->amount) . ") for {$booking->booking_number}", $payment);

            return $payment;
        });

        return back()->with('success', "Payment recorded! Receipt: {$payment->receipt_number}");
    }

    public function reversePayment(Request $request, Payment $payment)
    {
        abort_unless(Auth::user()->hasPermission('payments.reverse'), 403);

        $data = $request->validate(['reversal_reason' => ['required', 'string', 'max:500']]);
        if ($payment->status === 'reversed') {
            return back()->with('error', 'Payment is already reversed.');
        }

        DB::transaction(function () use ($payment, $data) {
            $payment->update([
                'status' => 'reversed',
                'reversal_reason' => $data['reversal_reason'],
                'reversed_by' => Auth::id(),
                'reversed_at' => now(),
            ]);

            if ($payment->payment_type === 'deposit' && $payment->booking->securityDeposit) {
                $dep = $payment->booking->securityDeposit;
                $newCollected = max(0, (float) $dep->collected_amount - (float) $payment->amount);
                $dep->update(['collected_amount' => $newCollected, 'status' => $newCollected > 0 ? 'held' : 'pending']);
            } else {
                $payment->booking->recalculateFinancials();
            }

            AuditService::log('reversal', 'finance', "Reversed payment {$payment->receipt_number}: {$data['reversal_reason']}", $payment);
        });

        return back()->with('success', "Payment {$payment->receipt_number} reversed.");
    }

    public function receiptPdf(Payment $payment)
    {
        $payment->load(['booking.vehicle', 'customer', 'branch', 'receiver', 'invoice']);
        $pdf = Pdf::loadView('pdf.receipt', compact('payment'));
        return $pdf->download($payment->receipt_number . '.pdf');
    }

    public function invoices(Request $request)
    {
        $user = Auth::user();
        $branchId = (!$user->isSuperAdmin() && $user->branch_id) ? $user->branch_id : null;
        $query = Invoice::with(['booking.vehicle', 'customer', 'branch'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(fn ($q) => $q->where('invoice_number', 'like', $term)
                ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', $term)));
        }
        $invoices = $query->latest()->paginate(20)->withQueryString();
        return view('admin.finance.invoices', compact('invoices'));
    }

    public function showInvoice(Invoice $invoice)
    {
        abort_unless(Auth::user()->canAccessBranch($invoice->branch_id), 403);
        $invoice->load(['items', 'booking.vehicle', 'customer', 'branch', 'payments']);
        return view('admin.finance.invoice-show', compact('invoice'));
    }

    public function invoicePdf(Invoice $invoice)
    {
        abort_unless(Auth::user()->canAccessBranch($invoice->branch_id), 403);
        $invoice->load(['items', 'booking.vehicle', 'customer', 'branch', 'payments']);
        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'));
        return $pdf->download($invoice->invoice_number . '.pdf');
    }

    public function deposits()
    {
        $user = Auth::user();
        $branchId = (!$user->isSuperAdmin() && $user->branch_id) ? $user->branch_id : null;
        $deposits = SecurityDeposit::with(['booking.vehicle', 'customer', 'branch', 'refunds'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()->paginate(20);
        $refunds = Refund::with(['booking', 'customer', 'requester', 'approver'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest()->paginate(15, ['*'], 'refunds_page');
        $methods = PaymentMethod::active()->get();

        return view('admin.finance.deposits', compact('deposits', 'refunds', 'methods'));
    }

    public function requestRefund(Request $request)
    {
        $data = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'security_deposit_id' => ['nullable', 'exists:security_deposits,id'],
            'type' => ['required', 'in:deposit_refund,booking_cancellation,overpayment,reversal'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method_code' => ['required', 'string', 'max:40'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $booking = Booking::findOrFail($data['booking_id']);
        $refund = Refund::create([
            'refund_number' => NumberGenerator::next('REF', 'refunds', 'refund_number'),
            'booking_id' => $booking->id,
            'customer_id' => $booking->customer_id,
            'branch_id' => $booking->pickup_branch_id,
            'security_deposit_id' => $data['security_deposit_id'] ?? null,
            'type' => $data['type'],
            'amount' => $data['amount'],
            'method_code' => $data['method_code'],
            'reason' => $data['reason'],
            'status' => 'pending',
            'requested_by' => Auth::id(),
        ]);

        AuditService::log('create', 'finance', "Requested refund {$refund->refund_number} (" . money($refund->amount) . ')', $refund);
        return back()->with('success', "Refund request {$refund->refund_number} submitted for approval.");
    }

    public function processRefund(Request $request, Refund $refund)
    {
        abort_unless(Auth::user()->hasPermission('refunds.approve'), 403);
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject,process'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($refund, $data) {
            if ($data['action'] === 'reject') {
                $refund->update(['status' => 'rejected', 'approved_by' => Auth::id()]);
            } elseif ($data['action'] === 'approve') {
                $refund->update(['status' => 'approved', 'approved_by' => Auth::id()]);
            } elseif ($data['action'] === 'process') {
                if ($refund->status === 'processed') {
                    return;
                }
                $refund->update([
                    'status' => 'processed',
                    'approved_by' => $refund->approved_by ?: Auth::id(),
                    'processed_by' => Auth::id(),
                    'processed_at' => now(),
                    'reference_number' => $data['reference_number'] ?? $refund->reference_number,
                ]);

                if ($refund->type === 'deposit_refund' && $refund->securityDeposit) {
                    $dep = $refund->securityDeposit;
                    $newRefunded = (float) $dep->refunded_amount + (float) $refund->amount;
                    $remaining = (float) $dep->collected_amount - (float) $dep->deducted_amount - $newRefunded;
                    $dep->update([
                        'refunded_amount' => $newRefunded,
                        'status' => $remaining <= 0.01 ? 'refunded' : 'partially_refunded',
                    ]);
                }
            }
            AuditService::log('refund', 'finance', "Refund {$refund->refund_number} action: {$data['action']}", $refund);
        });

        return back()->with('success', "Refund {$refund->refund_number} updated.");
    }
}
