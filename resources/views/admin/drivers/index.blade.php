@extends('layouts.admin')
@section('title', 'Drivers')
@section('header', 'Driver Management')
@section('content')
<div class="space-y-6">
    @if(auth()->user()->hasPermission('drivers.manage'))
        <form method="POST" action="{{ route('admin.drivers.store') }}" class="card p-5 grid sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div class="sm:col-span-4"><h2 class="text-sm font-bold text-[#181D23]">Add Driver</h2></div>
            <div><label class="form-label">Full Name *</label><input name="full_name" required class="form-input"></div>
            <div><label class="form-label">Phone *</label><input name="phone" required class="form-input"></div>
            <div><label class="form-label">Licence # *</label><input name="licence_number" required class="form-input"></div>
            <div><label class="form-label">Licence Expiry *</label><input type="date" name="licence_expiry" required class="form-input"></div>
            <div><label class="form-label">Branch</label><select name="branch_id" class="form-input">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Daily Rate *</label><input type="number" step="0.01" name="daily_rate" value="3500" required class="form-input"></div>
            <div><label class="form-label">Allowance / Day *</label><input type="number" step="0.01" name="allowance_per_day" value="1200" required class="form-input"></div>
            <input type="hidden" name="status" value="available">
            <button class="btn-accent">+ Save Driver</button>
        </form>
    @endif
    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB] text-sm">
            <thead class="bg-slate-50"><tr><th class="th">Code</th><th class="th">Name</th><th class="th">Phone</th><th class="th">Licence / Expiry</th><th class="th">Branch</th><th class="th">Daily Rate</th><th class="th">Trips</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @foreach($drivers as $d)
                    <tr>
                        <td class="td font-mono text-xs">{{ $d->driver_code }}</td>
                        <td class="td font-bold text-[#181D23]">{{ $d->full_name }}</td>
                        <td class="td text-xs">{{ $d->phone }}</td>
                        <td class="td text-xs">{{ $d->licence_number }}<br><span class="{{ $d->licence_expiry->lt(now()->addDays(30)) ? 'text-[#DC2626] font-semibold' : 'text-[#9CA3AF]' }}">Exp: {{ $d->licence_expiry->format('d M Y') }}</span></td>
                        <td class="td text-xs">{{ $d->branch?->name ?? 'All' }}</td>
                        <td class="td text-xs">{{ money($d->daily_rate) }}</td>
                        <td class="td font-semibold">{{ $d->assignments_count }}</td>
                        <td class="td"><x-status-badge :status="$d->status" /></td>
                        <td class="td text-right"><a href="{{ route('admin.drivers.show', $d) }}" class="text-xs font-semibold text-[#181D23] hover:underline">Profile &rarr;</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $drivers->links() }}
</div>
@endsection
