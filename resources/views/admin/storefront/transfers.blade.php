@extends('layouts.admin')
@section('title', 'Airport Transfers')
@section('header', 'Transfers & Fixed Routes')
@section('breadcrumb', 'Storefront / Transfers')
@section('content')
<div class="space-y-6">
    <!-- Transfer Bookings -->
    <div class="card overflow-x-auto">
        <div class="px-5 py-3.5 border-b border-[#E5E7EB] font-semibold text-[15px] text-[#181D23]">Transfer Requests</div>
        <table class="w-full divide-y divide-[#E5E7EB]">
            <thead>
                <tr>
                    <th class="th">Ref #</th>
                    <th class="th">Passenger</th>
                    <th class="th">Route &amp; Flight</th>
                    <th class="th">Pickup</th>
                    <th class="th">Class</th>
                    <th class="th text-right">Fare</th>
                    <th class="th">Status</th>
                    <th class="th text-right">Manage</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F1F3F5]">
                @forelse($bookings as $tb)
                    <tr class="hover:bg-[#F9FAFB]">
                        <td class="td font-mono font-semibold text-[12px] whitespace-nowrap">{{ $tb->reference_number }}</td>
                        <td class="td">
                            <p class="font-semibold text-[#181D23]">{{ $tb->full_name }}</p>
                            <p class="text-[11.5px] text-[#667085]">{{ $tb->phone }} • {{ $tb->passengers }} pax / {{ $tb->luggage }} bags</p>
                        </td>
                        <td class="td text-[12px]">
                            <p class="font-medium">{{ $tb->pickup_location }} → {{ $tb->dropoff_location }}</p>
                            @if($tb->flight_number)<p class="text-[#667085]">Flight: {{ $tb->flight_number }}</p>@endif
                        </td>
                        <td class="td text-[12px] whitespace-nowrap">{{ $tb->pickup_at->format('d M Y H:i') }}</td>
                        <td class="td capitalize text-[12px]">{{ $tb->vehicle_class }}</td>
                        <td class="td text-right font-semibold tabular-nums whitespace-nowrap">{{ money($tb->quoted_price) }}</td>
                        <td class="td"><x-status-badge :status="$tb->status" /></td>
                        <td class="td text-right whitespace-nowrap">
                            @if(auth()->user()->hasPermission('bookings.manage'))
                                <form method="POST" action="{{ route('admin.transfers.update', $tb) }}" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    <input type="hidden" name="quoted_price" value="{{ $tb->quoted_price }}">
                                    <select name="driver_id" class="form-input h-8 w-32 text-[11.5px]">
                                        <option value="">No driver</option>
                                        @foreach($drivers as $d)
                                            <option value="{{ $d->id }}" @selected($tb->driver_id == $d->id)>{{ $d->full_name }}</option>
                                        @endforeach
                                    </select>
                                    <select name="status" class="form-input h-8 w-28 text-[11.5px]">
                                        @foreach(['pending', 'confirmed', 'assigned', 'completed', 'cancelled'] as $st)
                                            <option value="{{ $st }}" @selected($tb->status === $st)>{{ ucfirst($st) }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn-secondary h-8 min-h-0 px-2.5 text-[11.5px]">Save</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="td text-center py-8 text-[#667085]">No transfer requests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $bookings->links() }}</div>

    <!-- Fixed Transfer Routes Management -->
    <div class="card p-5 space-y-4">
        <h2 class="text-[15px] font-semibold text-[#181D23]">Fixed-Fare Transfer Routes</h2>
        @if(auth()->user()->hasPermission('pricing.manage'))
            <form method="POST" action="{{ route('admin.transfer-routes.store') }}" class="grid gap-3 sm:grid-cols-4 lg:grid-cols-9 items-end">
                @csrf
                <div class="lg:col-span-2"><label class="form-label text-[11.5px]">Origin *</label><input name="origin" required placeholder="BIA Airport" class="form-input h-9"></div>
                <div class="lg:col-span-2"><label class="form-label text-[11.5px]">Destination *</label><input name="destination" required placeholder="Mirissa" class="form-input h-9"></div>
                <div><label class="form-label text-[11.5px]">Km *</label><input type="number" name="distance_km" required value="150" class="form-input h-9"></div>
                <div><label class="form-label text-[11.5px]">Duration *</label><input name="estimated_duration" required value="2 hrs 30m" class="form-input h-9"></div>
                <div><label class="form-label text-[11.5px]">Sedan *</label><input type="number" name="sedan_price" required class="form-input h-9"></div>
                <div><label class="form-label text-[11.5px]">SUV *</label><input type="number" name="suv_price" required class="form-input h-9"></div>
                <div><label class="form-label text-[11.5px]">Van *</label><input type="number" name="van_price" required class="form-input h-9"></div>
                <div><label class="form-label text-[11.5px]">Luxury *</label><input type="number" name="luxury_price" required class="form-input h-9"></div>
                <div><button class="btn-primary w-full h-9">+ Add Route</button></div>
            </form>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-[#E5E7EB]">
                <thead>
                    <tr><th class="th">Route</th><th class="th">Distance / Time</th><th class="th text-right">Sedan</th><th class="th text-right">SUV</th><th class="th text-right">Van</th><th class="th text-right">Luxury</th><th class="th text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-[#F1F3F5]">
                    @foreach($routes as $r)
                        <tr>
                            <td class="td font-medium">{{ $r->origin }} → {{ $r->destination }}</td>
                            <td class="td text-[12px] text-[#667085]">{{ $r->distance_km }} km • {{ $r->estimated_duration }}</td>
                            <td class="td text-right tabular-nums">{{ money($r->sedan_price) }}</td>
                            <td class="td text-right tabular-nums">{{ money($r->suv_price) }}</td>
                            <td class="td text-right tabular-nums">{{ money($r->van_price) }}</td>
                            <td class="td text-right tabular-nums">{{ money($r->luxury_price) }}</td>
                            <td class="td text-right">
                                @if(auth()->user()->hasPermission('pricing.manage'))
                                    <form method="POST" action="{{ route('admin.transfer-routes.destroy', $r) }}" onsubmit="return confirm('Delete this route?')">@csrf @method('DELETE')<button class="text-[12px] font-medium text-[#DC2626] hover:underline">Delete</button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
