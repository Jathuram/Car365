@extends('pdf.layout')
@section('title', 'Receipt ' . $payment->receipt_number)
@section('doc_title', 'PAYMENT RECEIPT')
@section('doc_meta')
    Receipt #: <strong>{{ $payment->receipt_number }}</strong><br>
    Paid At: {{ $payment->paid_at->format('d M Y H:i') }}<br>
    Status: {{ strtoupper($payment->status) }}
@endsection
@section('content')
<div class="box">
    <table class="grid-table">
        <tr><td style="width:35%;"><strong>Received From:</strong></td><td>{{ $payment->customer->full_name }} ({{ $payment->customer->customer_code }})</td></tr>
        <tr><td><strong>Booking Reference:</strong></td><td>{{ $payment->booking->booking_number }} — {{ $payment->booking->vehicle->name }} ({{ $payment->booking->vehicle->registration_number }})</td></tr>
        <tr><td><strong>Branch:</strong></td><td>{{ $payment->branch->name }}</td></tr>
        <tr><td><strong>Payment Type:</strong></td><td>{{ ucfirst(str_replace('_', ' ', $payment->payment_type)) }} @if($payment->payment_type === 'deposit') (Refundable Security Deposit — Liability) @endif</td></tr>
        <tr><td><strong>Payment Method:</strong></td><td>{{ strtoupper(str_replace('_', ' ', $payment->method_code)) }} @if($payment->reference_number) | Ref: {{ $payment->reference_number }} @endif</td></tr>
        <tr><td><strong>Received By:</strong></td><td>{{ $payment->receiver?->name ?? 'System' }}</td></tr>
    </table>
</div>
<table style="margin-top: 16px;">
    <thead><tr><th>Description</th><th class="right">Amount Paid</th></tr></thead>
    <tbody>
        <tr>
            <td>{{ ucfirst(str_replace('_', ' ', $payment->payment_type)) }} payment for Booking {{ $payment->booking->booking_number }} @if($payment->notes)<br><span class="muted">{{ $payment->notes }}</span>@endif</td>
            <td class="right" style="font-size:14px; font-weight:bold;">{{ money($payment->amount) }}</td>
        </tr>
    </tbody>
</table>
<table class="sig-table">
    <tr>
        <td><div class="sig-line">Customer Signature</div></td>
        <td><div class="sig-line">Authorized Cashier / Officer</div></td>
    </tr>
</table>
@endsection
