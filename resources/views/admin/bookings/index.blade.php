@extends('layouts.admin')
@section('title', 'Bookings')
@section('header', 'Reservations & Bookings')
@section('content')
<div class="space-y-5">
    <form method="GET" class="card p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[180px]"><label class="form-label">Search</label><input name="q" value="{{ request('q') }}" placeholder="Booking #, Customer, Plate..." class="form-input"></div>
        <div><label class="form-label">Status</label>
            <select name="status" class="form-input">
                <option value="">All</option>
                <option value="overdue" @selected(request('status')==='overdue')>Overdue</option>
                @foreach(\App\Models\Booking::STATUSES as $st)
                    <option value="{{ $st }}" @selected(request('status')===$st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="form-label">Branch</label><select name="branch_id" class="form-input"><option value="">All</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected(request('branch_id')==$b->id)>{{ $b->name }}</option>@endforeach</select></div>
        <div><label class="form-label">From</label><input type="date" name="from_date" value="{{ request('from_date') }}" class="form-input"></div>
        <div><label class="form-label">To</label><input type="date" name="to_date" value="{{ request('to_date') }}" class="form-input"></div>
        <button class="btn-primary">Filter</button>
        <div class="ml-auto flex gap-2">
            <a href="{{ route('admin.bookings.calendar') }}" class="btn-secondary text-xs">Calendar</a>
            @if(auth()->user()->hasPermission('bookings.create'))
                <a href="{{ route('admin.bookings.create') }}" class="btn-accent text-xs">+ New Booking</a>
            @endif
        </div>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB]">
        <thead class="bg-[#F9FAFB]"><tr><th class="th">Ref #</th><th class="th">Customer</th><th class="th">Vehicle</th><th class="th">Pickup → Return</th><th class="th">Type</th><th class="th text-right">Total</th><th class="th text-right">Balance</th><th class="th">Status</th><th class="th text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($bookings as $b)
                    <tr class="hover:bg-[#F9FAFB]">
                        <td class="td"><a href="{{ route('admin.bookings.show', $b) }}" class="font-semibold text-[#181D23] hover:text-[#2563EB]">{{ $b->booking_number }}</a><p class="text-[10px] text-[#667085] uppercase">{{ $b->booking_source }}</p></td>
                        <td class="td">{{ $b->customer?->full_name }}<p class="text-[11px] text-[#667085]">{{ $b->customer?->phone }}</p></td>
                        <td class="td text-[13px]"><span class="font-medium">{{ $b->vehicle?->name }}</span><br><span class="text-[11px] text-[#667085]">{{ $b->vehicle?->registration_number }}</span></td>
                        <td class="td text-[12px] whitespace-nowrap tabular-nums">{{ $b->pickup_at->format('d M Y H:i') }}<br><span class="text-[#667085]">→ {{ $b->return_at->format('d M Y H:i') }}</span></td>
                        <td class="td text-[12px] capitalize text-[#475467]">{{ str_replace('_', ' ', $b->rental_type) }}</td>
                        <td class="td text-right font-medium tabular-nums whitespace-nowrap">{{ money($b->grand_total) }}</td>
                        <td class="td text-right text-[12px] font-medium tabular-nums whitespace-nowrap {{ $b->balance_amount > 0 ? 'text-[#DC2626]' : 'text-[#059669]' }}">{{ money($b->balance_amount) }}</td>
                        <td class="td space-y-1">
                            <x-status-badge :status="$b->isOverdue() ? 'overdue' : $b->status" />
                            @if($b->extension_requested_at)<span class="block text-[10px] font-medium text-[#2563EB]">Extension Req.</span>@endif
                            @if($b->cancellation_requested_at)<span class="block text-[10px] font-medium text-[#DC2626]">Cancel Req.</span>@endif
                        </td>
                        <td class="td text-right"><a href="{{ route('admin.bookings.show', $b) }}" class="btn-secondary h-8 px-3 text-[12px]">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="td text-center py-8 text-[#667085]">No bookings match your criteria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $bookings->links() }}
</div>
@endsection
