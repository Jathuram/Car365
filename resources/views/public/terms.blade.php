@extends('layouts.app')
@section('title', 'Terms & Conditions')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="card p-8 space-y-4">
        <h1 class="text-2xl font-extrabold text-[#181D23]">Rental Terms &amp; Conditions</h1>
        <p class="text-sm text-[#475467]">Effective for all self-drive and chauffeur rentals with {{ company_name() }}.</p>
        <div class="text-sm text-[#343D48] whitespace-pre-line leading-relaxed">{{ setting('agreement_terms', "1. Minimum driver age is " . setting('min_driver_age', 21) . " years with a valid driving licence.\n2. All rentals are subject to identity and document verification before handover.\n3. Refundable security deposits are accounted separately from rental income and returned upon clean vehicle inspection.\n4. Late returns beyond the grace period incur hourly late fees.\n5. Fuel must be returned at the recorded handover level.\n6. Traffic violations, parking tickets, and highway tolls during the rental period are the hirer's responsibility.\n7. Cancellation Policy: " . setting('cancellation_policy')) }}</div>
    </div>
</div>
@endsection
