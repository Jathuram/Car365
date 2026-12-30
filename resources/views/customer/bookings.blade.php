@extends('layouts.app')
@section('title', 'My Bookings')
@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-extrabold text-[#181D23]">My Bookings</h1>
        <a href="{{ route('fleet.index') }}" class="btn-accent text-xs">New Booking</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB]">
            <thead class="bg-slate-50"><tr><th class="th">Ref #</th><th class="th">Vehicle</th><th class="th">Branch</th><th class="th">Pickup → Return</th><th class="th">Total</th><th class="th">Balance</th><th class="th">Status</th><th class="th">Action</th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($bookings as $b)
                    <tr>
                        <td class="td font-bold text-[#181D23]">{{ $b->booking_number }}</td>
                        <td class="td">{{ $b->vehicle->name }}</td>
                        <td class="td text-xs">{{ $b->pickupBranch->name }}</td>
                        <td class="td text-xs">{{ $b->pickup_at->format('d M Y H:i') }} → {{ $b->return_at->format('d M Y H:i') }}</td>
                        <td class="td font-semibold">{{ money($b->grand_total) }}</td>
                        <td class="td">{{ money($b->balance_amount) }}</td>
                        <td class="td"><x-status-badge :status="$b->status" /></td>
                        <td class="td"><a href="{{ route('customer.bookings.show', $b) }}" class="btn-secondary text-xs px-3 py-1">Manage</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="td text-center py-8 text-[#667085]">No bookings found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $bookings->links() }}
</div>
@endsection
