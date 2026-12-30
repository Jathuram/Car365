@extends('layouts.app')
@section('title', 'My Invoices')
@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    <h1 class="text-2xl font-extrabold text-[#181D23]">My Invoices</h1>
    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB]">
            <thead class="bg-slate-50"><tr><th class="th">Invoice #</th><th class="th">Booking</th><th class="th">Date</th><th class="th">Total</th><th class="th">Paid</th><th class="th">Balance</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($invoices as $inv)
                    <tr>
                        <td class="td font-bold text-[#181D23]">{{ $inv->invoice_number }}</td>
                        <td class="td">{{ $inv->booking->booking_number }}</td>
                        <td class="td text-xs">{{ $inv->issue_date->format('d M Y') }}</td>
                        <td class="td font-semibold">{{ money($inv->total_amount) }}</td>
                        <td class="td text-[#059669]">{{ money($inv->paid_amount) }}</td>
                        <td class="td text-[#DC2626]">{{ money($inv->balance_amount) }}</td>
                        <td class="td"><x-status-badge :status="$inv->status" /></td>
                        <td class="td"><a href="{{ route('customer.invoices.pdf', $inv) }}" class="btn-secondary text-xs px-3 py-1">PDF</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="td text-center py-8 text-[#667085]">No invoices available yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $invoices->links() }}
</div>
@endsection
