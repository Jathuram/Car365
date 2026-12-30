@extends('layouts.admin')
@section('title', $agreement->agreement_number)
@section('header', 'Rental Agreement ' . $agreement->agreement_number)
@section('content')
<div class="w-full space-y-5">
    <div class="flex gap-2">
        <a href="{{ route('admin.agreements.pdf', $agreement) }}" class="btn-accent text-xs">Download A4 PDF</a>
        <button onclick="window.print()" class="btn-secondary text-xs">Print</button>
        <a href="{{ route('admin.bookings.show', $agreement->booking) }}" class="btn-secondary text-xs">Back to Booking</a>
    </div>
    <div class="card p-8 space-y-5 text-sm">
        <div class="flex justify-between border-b pb-4">
            <div><h2 class="text-xl font-extrabold text-[#181D23]">{{ company_name() }}</h2><p class="text-xs text-[#667085]">{{ setting('company_address') }} • {{ setting('company_phone') }}</p></div>
            <div class="text-right"><p class="font-bold text-[#181D23]">{{ $agreement->agreement_number }}</p><p class="text-xs text-[#667085]">Version {{ $agreement->version }} • {{ $agreement->created_at->format('d M Y') }}</p></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><p class="text-xs font-bold uppercase text-[#9CA3AF]">Customer</p><p class="font-semibold">{{ $agreement->booking->customer->full_name }}</p><p class="text-xs">{{ strtoupper($agreement->booking->customer->id_type) }}: {{ $agreement->booking->customer->id_number }}</p></div>
            <div><p class="text-xs font-bold uppercase text-[#9CA3AF]">Vehicle</p><p class="font-semibold">{{ $agreement->booking->vehicle->name }} ({{ $agreement->booking->vehicle->registration_number }})</p><p class="text-xs">Total: {{ money($agreement->booking->total_amount) }} • Deposit: {{ money($agreement->booking->security_deposit) }}</p></div>
        </div>
        <div class="rounded-lg bg-slate-50 p-4 border border-[#E5E7EB] whitespace-pre-line text-xs leading-relaxed">{{ $agreement->terms_text }}</div>
        <form method="POST" action="{{ route('admin.agreements.sign', $agreement) }}" class="grid sm:grid-cols-2 gap-4 pt-4 border-t no-print">
            @csrf
            <div><label class="form-label">Customer Typed Signature</label><input name="customer_signature" value="{{ $agreement->customer_signature }}" class="form-input" placeholder="Full name acknowledgement"></div>
            <div><label class="form-label">Authorized Officer Signature</label><input name="staff_signature" value="{{ $agreement->staff_signature }}" class="form-input" placeholder="Staff full name"></div>
            <div class="sm:col-span-2"><button class="btn-primary text-xs">Save Signatures</button></div>
        </form>
    </div>
</div>
@endsection
