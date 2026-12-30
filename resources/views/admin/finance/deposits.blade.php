@extends('layouts.admin')
@section('title', 'Deposits & Refunds')
@section('header', 'Security Deposits & Refunds')
@section('content')
<div class="space-y-6">
    <div class="card overflow-x-auto">
        <div class="px-5 py-4 border-b border-[#E5E7EB]"><h2 class="text-sm font-bold text-[#181D23]">Refundable Security Deposits Ledger</h2></div>
        <table class="w-full divide-y divide-[#E5E7EB] text-xs">
            <thead class="bg-slate-50"><tr><th class="th">Booking #</th><th class="th">Customer</th><th class="th">Required</th><th class="th">Collected</th><th class="th">Deducted</th><th class="th">Refunded</th><th class="th">Held Balance</th><th class="th">Status</th><th class="th">Action</th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @foreach($deposits as $d)
                    <tr>
                        <td class="td font-bold"><a href="{{ route('admin.bookings.show', $d->booking) }}" class="hover:underline">{{ $d->booking?->booking_number }}</a></td>
                        <td class="td">{{ $d->customer?->full_name }}</td>
                        <td class="td">{{ money($d->required_amount) }}</td>
                        <td class="td font-semibold">{{ money($d->collected_amount) }}</td>
                        <td class="td text-[#475467]">{{ money($d->deducted_amount) }}</td>
                        <td class="td text-[#059669]">{{ money($d->refunded_amount) }}</td>
                        <td class="td font-bold text-[#181D23]">{{ money($d->available_to_refund) }}</td>
                        <td class="td"><x-status-badge :status="$d->status" /></td>
                        <td class="td">
                            @if($d->available_to_refund > 0 && auth()->user()->hasPermission('refunds.request'))
                                <form method="POST" action="{{ route('admin.refunds.store') }}" class="flex gap-1 items-center">
                                    @csrf
                                    <input type="hidden" name="booking_id" value="{{ $d->booking_id }}">
                                    <input type="hidden" name="security_deposit_id" value="{{ $d->id }}">
                                    <input type="hidden" name="type" value="deposit_refund">
                                    <input type="hidden" name="method_code" value="bank_transfer">
                                    <input type="hidden" name="amount" value="{{ $d->available_to_refund }}">
                                    <input type="hidden" name="reason" value="Post-return security deposit refund">
                                    <button class="btn-secondary text-[11px] px-2 py-1">Request Refund</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $deposits->links() }}

    <div class="card overflow-x-auto">
        <div class="px-5 py-4 border-b border-[#E5E7EB]"><h2 class="text-sm font-bold text-[#181D23]">Refund Requests &amp; Approvals</h2></div>
        <table class="w-full divide-y divide-[#E5E7EB] text-xs">
            <thead class="bg-slate-50"><tr><th class="th">Refund #</th><th class="th">Booking</th><th class="th">Customer</th><th class="th">Type</th><th class="th">Amount</th><th class="th">Status</th><th class="th">Actions</th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($refunds as $r)
                    <tr>
                        <td class="td font-bold">{{ $r->refund_number }}</td>
                        <td class="td">{{ $r->booking?->booking_number }}</td>
                        <td class="td">{{ $r->customer?->full_name }}</td>
                        <td class="td capitalize">{{ str_replace('_', ' ', $r->type) }}</td>
                        <td class="td font-bold">{{ money($r->amount) }}</td>
                        <td class="td"><x-status-badge :status="$r->status" /></td>
                        <td class="td">
                            @if(in_array($r->status, ['pending', 'approved']) && auth()->user()->hasPermission('refunds.approve'))
                                <form method="POST" action="{{ route('admin.refunds.process', $r) }}" class="flex gap-1.5">
                                    @csrf
                                    <button name="action" value="process" class="btn-accent text-[11px] px-2 py-1">Approve &amp; Process</button>
                                    <button name="action" value="reject" class="btn-danger text-[11px] px-2 py-1">Reject</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="td text-center py-6 text-[#9CA3AF]">No refund requests.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
