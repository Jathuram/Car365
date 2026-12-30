@extends('layouts.app')
@section('title', 'Customer Dashboard')
@section('content')
<div class="w-full px-4 py-8 sm:px-6 lg:px-10 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#181D23]">Welcome back, {{ $customer->full_name }}</h1>
            <p class="text-sm text-[#667085]">Customer Code: {{ $customer->customer_code }} • Verification: <x-status-badge :status="$customer->is_verified ? 'verified' : 'pending'" /></p>
        </div>
        <a href="{{ route('fleet.index') }}" class="btn-accent">Book a Vehicle</a>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-[#E5E7EB] pb-3 text-sm">
        <a href="{{ route('customer.dashboard') }}" class="rounded-lg bg-[#181D23] px-3 py-1.5 font-semibold text-white">Overview</a>
        <a href="{{ route('customer.bookings') }}" class="rounded-lg px-3 py-1.5 text-[#475467] hover:bg-white">My Bookings</a>
        <a href="{{ route('customer.invoices') }}" class="rounded-lg px-3 py-1.5 text-[#475467] hover:bg-white">My Invoices</a>
        <a href="{{ route('customer.documents') }}" class="rounded-lg px-3 py-1.5 text-[#475467] hover:bg-white">My Documents</a>
        <a href="{{ route('customer.support') }}" class="rounded-lg px-3 py-1.5 text-[#475467] hover:bg-white">Support</a>
        <a href="{{ route('customer.profile') }}" class="rounded-lg px-3 py-1.5 text-[#475467] hover:bg-white">Profile</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Active / Upcoming" :value="$activeBookings->count()" color="blue" />
        <x-stat-card label="Pending Balance" :value="money($pendingBalance)" color="amber" />
        <x-stat-card label="Documents Uploaded" :value="$docCount" :subtitle="$verifiedDocs . ' verified'" color="emerald" />
        <x-stat-card label="Total Bookings" :value="$customer->bookings()->count()" color="navy" />
    </div>

    <div class="card overflow-hidden">
        <div class="border-b border-[#E5E7EB] px-5 py-4 flex justify-between items-center">
            <h2 class="text-base font-bold text-[#181D23]">Recent Bookings</h2>
            <a href="{{ route('customer.bookings') }}" class="text-xs font-semibold text-[#343D48] hover:underline">View all</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-[#E5E7EB]">
                <thead class="bg-slate-50"><tr><th class="th">Booking #</th><th class="th">Vehicle</th><th class="th">Dates</th><th class="th">Total</th><th class="th">Status</th><th class="th"></th></tr></thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse($recentBookings as $b)
                        <tr>
                            <td class="td font-bold text-[#181D23]">{{ $b->booking_number }}</td>
                            <td class="td">{{ $b->vehicle->name }}</td>
                            <td class="td text-xs">{{ $b->pickup_at->format('d M Y') }} – {{ $b->return_at->format('d M Y') }}</td>
                            <td class="td font-semibold">{{ money($b->grand_total) }}</td>
                            <td class="td"><x-status-badge :status="$b->status" /></td>
                            <td class="td text-right"><a href="{{ route('customer.bookings.show', $b) }}" class="text-xs font-semibold text-[#181D23] hover:underline">Details &rarr;</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="td text-center py-8 text-[#667085]">No bookings yet. Browse our fleet to reserve your first car!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
