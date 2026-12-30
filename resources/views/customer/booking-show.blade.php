@extends('layouts.app')
@section('title', 'Booking ' . $booking->booking_number)
@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('customer.bookings') }}" class="text-xs text-[#667085] hover:underline">&larr; Back to My Bookings</a>
            <h1 class="text-2xl font-extrabold text-[#181D23]">Booking {{ $booking->booking_number }}</h1>
        </div>
        <div class="flex gap-2 items-center">
            <x-status-badge :status="$booking->status" />
            @if($booking->latestAgreement)
                <a href="{{ route('customer.agreements.pdf', $booking->latestAgreement) }}" class="btn-secondary text-xs">Agreement PDF</a>
            @endif
        </div>
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <div class="card p-5 space-y-2 text-sm">
            <h2 class="font-bold text-[#181D23] mb-2">Rental Details</h2>
            <p><strong>Vehicle:</strong> {{ $booking->vehicle->name }} ({{ $booking->vehicle->registration_number }})</p>
            <p><strong>Type:</strong> {{ ucfirst(str_replace('_', ' ', $booking->rental_type)) }}</p>
            <p><strong>Pickup:</strong> {{ $booking->pickup_at->format('d M Y H:i') }} — {{ $booking->pickupBranch->name }}</p>
            <p><strong>Return:</strong> {{ $booking->return_at->format('d M Y H:i') }} — {{ $booking->returnBranch->name }}</p>
            @if($booking->driver)<p><strong>Assigned Driver:</strong> {{ $booking->driver->full_name }} ({{ $booking->driver->phone }})</p>@endif
        </div>
        <div class="card p-5 space-y-2 text-sm">
            <h2 class="font-bold text-[#181D23] mb-2">Financial Summary</h2>
            <div class="flex justify-between"><span>Total Rental Charges</span><span class="font-semibold">{{ money($booking->total_amount) }}</span></div>
            @if($booking->extra_charges_total > 0)<div class="flex justify-between"><span>Extra Charges</span><span>{{ money($booking->extra_charges_total) }}</span></div>@endif
            <div class="flex justify-between border-t pt-1 font-bold"><span>Grand Total</span><span>{{ money($booking->grand_total) }}</span></div>
            <div class="flex justify-between text-[#059669]"><span>Paid Amount</span><span>{{ money($booking->paid_amount) }}</span></div>
            <div class="flex justify-between text-[#DC2626] font-bold"><span>Balance Due</span><span>{{ money($booking->balance_amount) }}</span></div>
            <div class="flex justify-between text-xs text-[#667085] pt-1"><span>Security Deposit ({{ $booking->securityDeposit?->status }})</span><span>{{ money($booking->security_deposit) }}</span></div>
        </div>
    </div>

    @if(in_array($booking->status, ['pending', 'confirmed', 'ready_for_pickup', 'active']))
        <div class="grid gap-6 md:grid-cols-2">
            <div class="card p-5">
                <h3 class="text-sm font-bold text-[#181D23] mb-2">Request Extension</h3>
                <form method="POST" action="{{ route('customer.bookings.extend', $booking) }}" class="space-y-3">
                    @csrf
                    <input type="datetime-local" name="requested_return_at" required class="form-input">
                    <button type="submit" class="btn-primary text-xs">Submit Extension Request</button>
                </form>
            </div>
            @if($booking->status !== 'active')
                <div class="card p-5">
                    <h3 class="text-sm font-bold text-[#DC2626] mb-2">Request Cancellation</h3>
                    <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}" class="space-y-3">
                        @csrf
                        <input name="reason" required placeholder="Reason for cancellation" class="form-input">
                        <button type="submit" class="btn-danger text-xs">Request Cancellation</button>
                    </form>
                </div>
            @endif
        </div>
    @endif

    @if($booking->status === 'completed')
        <div class="card p-5">
            <h3 class="text-sm font-bold text-[#181D23] mb-2">Leave a Review</h3>
            <form method="POST" action="{{ route('customer.bookings.review', $booking) }}" class="space-y-3">
                @csrf
                <select name="rating" class="form-input w-40">
                    @for($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" @selected(($booking->review?->rating ?? 5) == $i)>{{ $i }} Star{{ $i > 1 ? 's' : '' }}</option>
                    @endfor
                </select>
                <textarea name="comment" rows="2" class="form-input" placeholder="Share your experience...">{{ $booking->review?->comment }}</textarea>
                <button type="submit" class="btn-accent text-xs">Save Review</button>
            </form>
        </div>
    @endif
</div>
@endsection
