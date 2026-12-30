@extends('layouts.admin')
@section('title', 'Rental Calendar')
@section('header', 'Rental Calendar')
@section('breadcrumb', 'Overview / Rental Calendar')
@section('content')
<div class="space-y-4">
    <div class="card p-3.5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.bookings.calendar', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="btn-secondary">&larr; {{ $month->copy()->subMonth()->format('M Y') }}</a>
        <h2 class="text-[16px] font-semibold text-[#181D23]">{{ $month->format('F Y') }}</h2>
        <a href="{{ route('admin.bookings.calendar', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="btn-secondary">{{ $month->copy()->addMonth()->format('M Y') }} &rarr;</a>
    </div>
    @php $daysInMonth = $month->daysInMonth; @endphp
    <div class="card overflow-x-auto">
        <table class="min-w-full divide-y divide-[#E5E7EB] text-[11px]">
            <thead class="bg-[#F9FAFB] text-[#475467]">
                <tr>
                    <th class="sticky left-0 z-10 bg-[#F9FAFB] border-r border-[#E5E7EB] px-3 py-2.5 text-left min-w-[180px] font-semibold">Vehicle</th>
                    @for($d = 1; $d <= $daysInMonth; $d++)
                        <th class="px-1.5 py-2.5 text-center min-w-[28px] font-medium">{{ $d }}</th>
                    @endfor
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @foreach($vehicles as $v)
                    @php $vBookings = $bookings->where('vehicle_id', $v->id); @endphp
                    <tr>
                        <td class="sticky left-0 z-10 bg-white border-r border-[#E5E7EB] px-3 py-2 font-medium text-[#181D23]">
                            {{ $v->registration_number }}<br><span class="text-[10px] font-normal text-[#667085]">{{ $v->name }}</span>
                        </td>
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $cellDate = $month->copy()->day($d);
                                $hit = $vBookings->first(fn($b) => $cellDate->betweenIncluded($b->pickup_at->copy()->startOfDay(), $b->return_at->copy()->endOfDay()));
                                $bg = $hit ? match($hit->status) {
                                    'active' => 'bg-[#181D23] text-white',
                                    'confirmed', 'ready_for_pickup' => 'bg-[#2563EB] text-white',
                                    'pending' => 'bg-[#9CA3AF] text-white',
                                    'completed' => 'bg-[#059669] text-white',
                                    default => 'bg-[#E5E7EB] text-[#475467]',
                                } : '';
                            @endphp
                            <td class="p-0.5 text-center border-r border-[#F1F3F5]">
                                @if($hit)
                                    <a href="{{ route('admin.bookings.show', $hit) }}" title="{{ $hit->booking_number }} — {{ $hit->customer?->full_name }} ({{ $hit->status }})" class="block rounded h-6 leading-6 {{ $bg }} font-semibold">•</a>
                                @else
                                    <span class="block h-6"></span>
                                @endif
                            </td>
                        @endfor
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="flex flex-wrap gap-4 text-[12px] text-[#475467]">
        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-[#9CA3AF]"></span> Pending</span>
        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-[#2563EB]"></span> Confirmed / Ready</span>
        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-[#181D23]"></span> Active Rental</span>
        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-[#059669]"></span> Completed</span>
    </div>
</div>
@endsection
