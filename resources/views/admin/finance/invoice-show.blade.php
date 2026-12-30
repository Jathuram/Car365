@extends('layouts.admin')
@section('title', $invoice->invoice_number)
@section('header', 'Invoice ' . $invoice->invoice_number)
@section('content')
<div class="w-full space-y-5">
    <div class="flex gap-2 no-print">
        <a href="{{ route('admin.invoices.pdf', $invoice) }}" class="btn-accent text-xs">Download A4 PDF</a>
        <button onclick="window.print()" class="btn-secondary text-xs">Print</button>
        <a href="{{ route('admin.bookings.show', $invoice->booking) }}" class="btn-secondary text-xs">Open Booking</a>
    </div>
    <div class="card p-8 space-y-6">
        <div class="flex justify-between items-start border-b pb-4">
            <div><h2 class="text-2xl font-extrabold text-[#181D23]">{{ company_name() }}</h2><p class="text-xs text-[#667085]">{{ setting('company_address') }} • {{ setting('company_phone') }}</p></div>
            <div class="text-right"><p class="text-lg font-extrabold text-[#181D23]">{{ $invoice->invoice_number }}</p><x-status-badge :status="$invoice->status" /><p class="text-xs text-[#667085] mt-1">Issued: {{ $invoice->issue_date->format('d M Y') }}</p></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4 text-sm">
            <div><p class="text-xs uppercase text-[#9CA3AF] font-bold">Billed To</p><p class="font-bold">{{ $invoice->customer->full_name }}</p><p class="text-xs">{{ $invoice->customer->phone }} • {{ $invoice->customer->email }}</p></div>
            <div class="sm:text-right"><p class="text-xs uppercase text-[#9CA3AF] font-bold">Rental Reference</p><p class="font-bold">{{ $invoice->booking->booking_number }}</p><p class="text-xs">{{ $invoice->booking->vehicle->name }} ({{ $invoice->booking->vehicle->registration_number }})</p></div>
        </div>
        <table class="w-full divide-y divide-[#E5E7EB] text-sm">
            <thead class="bg-[#181D23] text-white"><tr><th class="px-4 py-2 text-left">Description</th><th class="px-4 py-2 text-right">Qty</th><th class="px-4 py-2 text-right">Unit</th><th class="px-4 py-2 text-right">Total</th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @foreach($invoice->items as $item)
                    <tr><td class="px-4 py-2.5">{{ $item->description }}</td><td class="px-4 py-2.5 text-right">{{ number_format((float)$item->quantity,2) }}</td><td class="px-4 py-2.5 text-right">{{ money($item->unit_price) }}</td><td class="px-4 py-2.5 text-right font-semibold">{{ money($item->line_total) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="ml-auto max-w-xs space-y-1.5 text-sm">
            <div class="flex justify-between"><span>Subtotal</span><span>{{ money($invoice->subtotal) }}</span></div>
            @if($invoice->discount_amount > 0)<div class="flex justify-between text-[#059669]"><span>Discounts</span><span>- {{ money($invoice->discount_amount) }}</span></div>@endif
            @if($invoice->tax_amount > 0)<div class="flex justify-between"><span>Tax ({{ $invoice->tax_rate }}%)</span><span>{{ money($invoice->tax_amount) }}</span></div>@endif
            <div class="flex justify-between border-t pt-2 font-extrabold text-[#181D23]"><span>Total</span><span>{{ money($invoice->total_amount) }}</span></div>
            <div class="flex justify-between text-[#059669]"><span>Paid</span><span>{{ money($invoice->paid_amount) }}</span></div>
            <div class="flex justify-between font-bold text-[#DC2626]"><span>Balance Due</span><span>{{ money($invoice->balance_amount) }}</span></div>
        </div>
        @if($invoice->deposit_note_amount > 0)
            <div class="rounded-lg bg-slate-50 border border-[#E5E7EB] p-3 text-xs text-[#475467]"><strong>Separate Refundable Security Deposit:</strong> {{ money($invoice->deposit_note_amount) }} (excluded from rental income).</div>
        @endif
    </div>
</div>
@endsection
