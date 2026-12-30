@extends('layouts.admin')
@section('title', 'Payments & Cashier')
@section('header', 'Payments & Daily Cashier Summary')
@section('content')
<div class="space-y-6">
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="card p-5 lg:col-span-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-[#181D23]">Daily Cashier Summary ({{ $summaryDate }})</h2>
                <button type="button" onclick="window.print()" class="btn-secondary text-[11px] px-2.5 py-1 no-print">Print</button>
            </div>
            <div class="space-y-2 text-xs">
                @forelse($dailyCashier as $row)
                    <div class="flex justify-between border-b border-[#E5E7EB] pb-1.5">
                        <span class="uppercase font-semibold">{{ $row->method_code }} — {{ str_replace('_', ' ', $row->payment_type) }} ({{ $row->cnt }})</span>
                        <span class="font-bold text-[#181D23]">{{ money($row->total) }}</span>
                    </div>
                @empty
                    <p class="text-[#9CA3AF]">No payments recorded for {{ $summaryDate }}.</p>
                @endforelse
                <div class="flex justify-between pt-2 text-[#059669] font-semibold"><span>Rental Revenue (excl. deposits)</span><span>{{ money($dailyRentalTotal) }}</span></div>
                <div class="flex justify-between text-blue-700 font-semibold"><span>Refundable Deposits Held</span><span>{{ money($dailyDepositTotal) }}</span></div>
                <div class="flex justify-between pt-1.5 border-t border-[#E5E7EB] text-sm font-extrabold text-[#181D23]"><span>Total Cash Drawer / Receipts</span><span>{{ money($dailyTotal) }}</span></div>
            </div>
        </div>
        @if(auth()->user()->hasPermission('payments.record'))
            <form method="POST" action="{{ route('admin.payments.store') }}" class="card p-5 lg:col-span-7 grid sm:grid-cols-2 gap-3 items-end">
                @csrf
                <div class="sm:col-span-2"><h2 class="text-sm font-bold text-[#181D23]">Quick Record Payment</h2></div>
                <div><label class="form-label">Booking *</label><select name="booking_id" required class="form-input">@foreach($bookings as $b)<option value="{{ $b->id }}">{{ $b->booking_number }} — {{ $b->customer?->full_name }} (Bal: {{ money($b->balance_amount) }})</option>@endforeach</select></div>
                <div><label class="form-label">Payment Type *</label><select name="payment_type" class="form-input"><option value="advance">Advance</option><option value="rental">Rental</option><option value="balance">Balance</option><option value="deposit">Security Deposit</option><option value="extra_charge">Extra Charge</option></select></div>
                <div><label class="form-label">Method *</label><select name="method_code" class="form-input">@foreach($methods as $m)<option value="{{ $m->code }}">{{ $m->name }}</option>@endforeach</select></div>
                <div><label class="form-label">Amount (LKR) *</label><input name="amount" type="number" step="0.01" required class="form-input"></div>
                <div><label class="form-label">Reference # (no card #)</label><input name="reference_number" class="form-input"></div>
                <button class="btn-accent">Record Payment</button>
            </form>
        @endif
    </div>

    <form method="GET" class="card p-4 flex flex-wrap items-end gap-3">
        <input name="q" value="{{ request('q') }}" placeholder="Receipt #, Ref, Customer..." class="form-input w-56">
        <input type="date" name="date" value="{{ request('date') }}" class="form-input">
        <select name="payment_type" class="form-input"><option value="">All Types</option>@foreach(['advance','rental','balance','deposit','extra_charge'] as $pt)<option value="{{ $pt }}" @selected(request('payment_type')===$pt)>{{ ucfirst($pt) }}</option>@endforeach</select>
        <button class="btn-primary">Filter</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB]">
            <thead class="bg-slate-50"><tr><th class="th">Receipt #</th><th class="th">Date</th><th class="th">Booking</th><th class="th">Customer</th><th class="th">Type</th><th class="th">Method</th><th class="th">Amount</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($payments as $p)
                    <tr>
                        <td class="td font-bold text-[#181D23]">{{ $p->receipt_number }}</td>
                        <td class="td text-xs whitespace-nowrap">{{ $p->paid_at->format('d M Y H:i') }}</td>
                        <td class="td"><a href="{{ route('admin.bookings.show', $p->booking) }}" class="hover:underline text-xs font-semibold">{{ $p->booking->booking_number }}</a></td>
                        <td class="td text-xs">{{ $p->customer?->full_name }}</td>
                        <td class="td text-xs capitalize">{{ str_replace('_', ' ', $p->payment_type) }}</td>
                        <td class="td text-xs uppercase">{{ $p->method_code }}</td>
                        <td class="td font-bold">{{ money($p->amount) }}</td>
                        <td class="td"><x-status-badge :status="$p->status" /></td>
                        <td class="td text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.payments.receipt', $p) }}" class="text-xs font-semibold text-[#181D23] hover:underline">Receipt PDF</a>
                            @if($p->status === 'completed' && auth()->user()->hasPermission('payments.reverse'))
                                <form method="POST" action="{{ route('admin.payments.reverse', $p) }}" class="inline" onsubmit="const r=prompt('Reversal reason:'); if(!r) return false; this.reversal_reason.value=r;">
                                    @csrf<input type="hidden" name="reversal_reason"><button class="text-xs text-[#DC2626] font-semibold hover:underline">Reverse</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="td text-center py-8 text-[#667085]">No payments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
</div>
@endsection
