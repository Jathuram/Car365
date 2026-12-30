@extends('layouts.admin')
@section('title', 'Rental Agreements')
@section('header', 'Rental Agreements')
@section('content')
<div class="card overflow-x-auto">
    <table class="w-full divide-y divide-[#E5E7EB]">
        <thead class="bg-slate-50"><tr><th class="th">Agreement #</th><th class="th">Booking #</th><th class="th">Customer</th><th class="th">Vehicle</th><th class="th">Version</th><th class="th">Signed</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-[#E5E7EB]">
            @forelse($agreements as $a)
                <tr>
                    <td class="td font-bold text-[#181D23]">{{ $a->agreement_number }}</td>
                    <td class="td"><a href="{{ route('admin.bookings.show', $a->booking) }}" class="hover:underline">{{ $a->booking->booking_number }}</a></td>
                    <td class="td">{{ $a->booking->customer?->full_name }}</td>
                    <td class="td text-xs">{{ $a->booking->vehicle?->name }} ({{ $a->booking->vehicle?->registration_number }})</td>
                    <td class="td">v{{ $a->version }}</td>
                    <td class="td text-xs">{{ $a->signed_at ? $a->signed_at->format('d M Y H:i') : 'Pending' }}</td>
                    <td class="td text-right space-x-2">
                        <a href="{{ route('admin.agreements.show', $a) }}" class="text-xs font-semibold text-[#181D23] hover:underline">View</a>
                        <a href="{{ route('admin.agreements.pdf', $a) }}" class="text-xs font-semibold text-[#343D48] hover:underline">PDF</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="td text-center py-8 text-[#667085]">No agreements generated yet. Open a booking to generate one.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $agreements->links() }}</div>
@endsection
