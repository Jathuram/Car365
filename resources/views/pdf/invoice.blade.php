@extends('pdf.layout')
@section('title', 'Invoice ' . $invoice->invoice_number)
@section('doc_title', strtoupper($invoice->type) . ' INVOICE')
@section('doc_meta')
    Invoice #: <strong>{{ $invoice->invoice_number }}</strong><br>
    Issue Date: {{ $invoice->issue_date->format('d M Y') }}<br>
    Status: {{ strtoupper(str_replace('_', ' ', $invoice->status)) }}
@endsection
@section('content')
<table class="grid-table" style="margin-bottom: 12px;">
    <tr>
        <td style="width:50%;">
            <strong>Billed To:</strong><br>
            {{ $invoice->customer->full_name }}<br>
            {{ strtoupper($invoice->customer->id_type) }}: {{ $invoice->customer->id_number }}<br>
            Tel: {{ $invoice->customer->phone }} | {{ $invoice->customer->email }}
        </td>
        <td style="width:50%;" class="right">
            <strong>Booking Details:</strong><br>
            Booking #: {{ $invoice->booking->booking_number }}<br>
            Vehicle: {{ $invoice->booking->vehicle->name }} ({{ $invoice->booking->vehicle->registration_number }})<br>
            Period: {{ $invoice->booking->pickup_at->format('d M Y H:i') }} to {{ $invoice->booking->return_at->format('d M Y H:i') }}
        </td>
    </tr>
</table>
<table>
    <thead>
        <tr>
            <th style="width:52%;">Description</th>
            <th>Category</th>
            <th class="right">Qty</th>
            <th class="right">Unit Price</th>
            <th class="right">Line Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach($invoice->items as $item)
            <tr>
                <td>{{ $item->description }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $item->category)) }}</td>
                <td class="right">{{ number_format((float)$item->quantity, 2) }}</td>
                <td class="right">{{ money($item->unit_price) }}</td>
                <td class="right">{{ money($item->line_total) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
<table style="width: 48%; margin-left: auto; margin-top: 12px;">
    <tr><td>Subtotal</td><td class="right">{{ money($invoice->subtotal) }}</td></tr>
    @if($invoice->discount_amount > 0)
        <tr><td>Discounts</td><td class="right">- {{ money($invoice->discount_amount) }}</td></tr>
    @endif
    @if($invoice->tax_amount > 0)
        <tr><td>{{ setting('tax_label', 'VAT') }} ({{ $invoice->tax_rate }}%)</td><td class="right">{{ money($invoice->tax_amount) }}</td></tr>
    @endif
    <tr class="total-row"><td>Total Rental Charges</td><td class="right">{{ money($invoice->total_amount) }}</td></tr>
    <tr><td>Amount Paid</td><td class="right">{{ money($invoice->paid_amount) }}</td></tr>
    <tr><td><strong>Balance Due</strong></td><td class="right"><strong>{{ money($invoice->balance_amount) }}</strong></td></tr>
</table>
@if($invoice->deposit_note_amount > 0)
    <div class="box">
        <strong>Note on Refundable Security Deposit:</strong> {{ money($invoice->deposit_note_amount) }} — Held separately from rental revenue and refundable upon satisfactory return inspection of the vehicle.
    </div>
@endif
@endsection
