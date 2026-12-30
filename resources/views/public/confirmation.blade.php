@extends('layouts.app')
@section('title', 'Booking Confirmed')
@section('content')
<div class="mx-auto max-w-2xl px-4 py-12">
    <div class="card overflow-hidden">
        <div class="bg-[#059669] px-6 py-8 text-center text-white">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-white/20 text-2xl">✓</div>
            <h1 class="text-2xl font-extrabold">Reservation Submitted!</h1>
            <p class="mt-1 text-sm text-emerald-100">Reference Number: <strong>{{ $booking->booking_number }}</strong></p>
        </div>
        <div class="p-6 space-y-4 text-sm">
            <div class="grid grid-cols-2 gap-4 rounded-xl bg-slate-50 p-4 border border-[#E5E7EB]">
                <div><p class="text-xs text-[#667085]">Vehicle</p><p class="font-bold text-[#181D23]">{{ $booking->vehicle->name }}</p></div>
                <div><p class="text-xs text-[#667085]">Status</p><x-status-badge :status="$booking->status" /></div>
                <div><p class="text-xs text-[#667085]">Pickup</p><p class="font-semibold">{{ $booking->pickup_at->format('d M Y H:i') }}</p><p class="text-xs text-[#667085]">{{ $booking->pickupBranch->name }}</p></div>
                <div><p class="text-xs text-[#667085]">Return</p><p class="font-semibold">{{ $booking->return_at->format('d M Y H:i') }}</p><p class="text-xs text-[#667085]">{{ $booking->returnBranch->name }}</p></div>
                <div><p class="text-xs text-[#667085]">Total Rental Charges</p><p class="text-base font-extrabold text-[#181D23]">{{ money($booking->total_amount) }}</p></div>
                <div><p class="text-xs text-[#667085]">Refundable Security Deposit</p><p class="text-base font-bold text-[#343D48]">{{ money($booking->security_deposit) }}</p></div>
            </div>
            <p class="text-xs text-[#475467]">Our reservations team will review your booking and contact you on <strong>{{ $booking->customer->phone }}</strong>. Please bring your original NIC/Passport and valid driving licence during pickup.</p>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ route('home') }}" class="btn-secondary flex-1">Back to Home</a>
                <a href="{{ route('fleet.index') }}" class="btn-primary flex-1">Browse Fleet</a>
                @auth
                    @if(auth()->user()->isCustomer())
                        <a href="{{ route('customer.bookings') }}" class="btn-primary flex-1">My Bookings</a>
                    @endif
                @endauth
            </div>
        </div>
    </div>
</div>
@endsection
