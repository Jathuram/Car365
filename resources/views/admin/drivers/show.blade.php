@extends('layouts.admin')
@section('title', $driver->full_name)
@section('header', 'Driver Profile — ' . $driver->full_name)
@section('content')
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-4">
        <x-stat-card label="Status" :value="ucfirst(str_replace('_',' ',$driver->status))" color="navy" />
        <x-stat-card label="Completed Trips" :value="$totalTrips" color="emerald" />
        <x-stat-card label="Total Allowances" :value="money($totalAllowances)" color="amber" />
        <x-stat-card label="Rating" :value="$driver->rating_avg . ' / 5'" color="blue" />
    </div>
    @if(auth()->user()->hasPermission('drivers.manage'))
        <form method="POST" action="{{ route('admin.drivers.update', $driver) }}" class="card p-5 grid sm:grid-cols-4 gap-3 items-end">
            @csrf @method('PUT')
            <div class="sm:col-span-4"><h2 class="text-sm font-bold text-[#181D23]">Update Driver Profile</h2></div>
            <div><label class="form-label">Full Name *</label><input name="full_name" value="{{ $driver->full_name }}" required class="form-input"></div>
            <div><label class="form-label">Phone *</label><input name="phone" value="{{ $driver->phone }}" required class="form-input"></div>
            <div><label class="form-label">Licence # *</label><input name="licence_number" value="{{ $driver->licence_number }}" required class="form-input"></div>
            <div><label class="form-label">Licence Expiry *</label><input type="date" name="licence_expiry" value="{{ $driver->licence_expiry->format('Y-m-d') }}" required class="form-input"></div>
            <div><label class="form-label">Daily Rate *</label><input type="number" step="0.01" name="daily_rate" value="{{ $driver->daily_rate }}" required class="form-input"></div>
            <div><label class="form-label">Allowance / Day *</label><input type="number" step="0.01" name="allowance_per_day" value="{{ $driver->allowance_per_day }}" required class="form-input"></div>
            <div><label class="form-label">Status *</label><select name="status" class="form-input">@foreach(['available','on_trip','off_duty','inactive'] as $st)<option value="{{ $st }}" @selected($driver->status===$st)>{{ ucfirst(str_replace('_',' ',$st)) }}</option>@endforeach</select></div>
            <button class="btn-primary">Save Changes</button>
        </form>
    @endif
    <div class="card overflow-x-auto">
        <div class="px-5 py-3 border-b border-[#E5E7EB] font-bold text-sm text-[#181D23]">Trip History &amp; Schedule</div>
        <table class="w-full divide-y divide-[#E5E7EB] text-xs">
            <thead class="bg-slate-50"><tr><th class="th">Booking #</th><th class="th">Vehicle</th><th class="th">Customer</th><th class="th">Period</th><th class="th">Allowance</th><th class="th">Expenses</th><th class="th">Status</th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($driver->assignments as $a)
                    <tr><td class="td font-bold">{{ $a->booking?->booking_number }}</td><td class="td">{{ $a->vehicle?->name }}</td><td class="td">{{ $a->booking?->customer?->full_name }}</td><td class="td">{{ $a->start_at->format('d M Y') }} – {{ $a->end_at->format('d M Y') }}</td><td class="td">{{ money($a->allowance_amount) }}</td><td class="td">{{ money($a->trip_expenses_total) }}</td><td class="td"><x-status-badge :status="$a->status" /></td></tr>
                @empty
                    <tr><td colspan="7" class="td text-center py-6 text-[#9CA3AF]">No assignments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
