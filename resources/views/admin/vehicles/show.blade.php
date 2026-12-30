@extends('layouts.admin')
@section('title', $vehicle->name)
@section('header', $vehicle->name . ' (' . $vehicle->registration_number . ')')
@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-status-badge :status="$vehicle->status" />
            <span class="text-sm text-[#667085]">{{ $vehicle->category->name }} • {{ $vehicle->branch->name }}</span>
        </div>
        <div class="flex gap-2">
            @if(auth()->user()->hasPermission('vehicles.manage'))
                <a href="{{ route('admin.vehicles.edit', $vehicle) }}" class="btn-primary text-xs">Edit Vehicle</a>
                <form method="POST" action="{{ route('admin.vehicles.destroy', $vehicle) }}" onsubmit="return confirm('Archive this vehicle?')">@csrf @method('DELETE')<button class="btn-danger text-xs">Archive</button></form>
            @endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-4">
        <x-stat-card label="Daily Rate" :value="money($vehicle->daily_rate)" :subtitle="'Deposit: ' . money($vehicle->security_deposit)" color="navy" />
        <x-stat-card label="Current Mileage" :value="number_format($vehicle->current_mileage) . ' km'" :subtitle="'Service @ ' . number_format($vehicle->service_due_mileage ?? 0) . ' km'" color="blue" />
        <x-stat-card label="Collected Revenue" :value="money($totalRevenue)" color="emerald" />
        <x-stat-card label="Expenses + Maint." :value="money($totalExpenses)" :subtitle="'Est. Profit: ' . money($totalRevenue - $totalExpenses)" color="amber" />
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-5 space-y-6">
            <div class="card overflow-hidden">
                <img src="{{ $vehicle->image_url }}" class="w-full aspect-[16/10] object-cover bg-[#F4F5F7]" alt="{{ $vehicle->name }}">
                @if($vehicle->images->count())
                    <div class="p-3 bg-slate-50 grid grid-cols-3 gap-2">
                        @foreach($vehicle->images as $img)
                            <div class="relative rounded-lg overflow-hidden border {{ $img->is_primary ? 'border-[#181D23] ring-2 ring-[#181D23]' : 'border-[#E5E7EB]' }}">
                                <img src="{{ $img->url }}" class="h-16 w-full object-cover" alt="">
                                @if(auth()->user()->hasPermission('vehicles.manage'))
                                    <div class="flex justify-between bg-white px-1.5 py-1 text-[10px]">
                                        @if(!$img->is_primary)
                                            <form method="POST" action="{{ route('admin.vehicles.images.primary', [$vehicle, $img]) }}">@csrf<button class="text-[#181D23] font-semibold hover:underline">Primary</button></form>
                                        @else
                                            <span class="text-[#343D48] font-bold">Primary</span>
                                        @endif
                                        <form method="POST" action="{{ route('admin.vehicles.images.destroy', [$vehicle, $img]) }}" onsubmit="return confirm('Remove image?')">@csrf @method('DELETE')<button class="text-[#DC2626] font-semibold hover:underline">Del</button></form>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="card p-5 text-sm space-y-2">
                <h3 class="font-bold text-[#181D23]">Specifications &amp; Compliance</h3>
                <p><strong>Chassis #:</strong> {{ $vehicle->chassis_number }}</p>
                <p><strong>Insurance Expiry:</strong> {{ $vehicle->insurance_expiry?->format('d M Y') ?? 'Not set' }}</p>
                <p><strong>Revenue Licence Expiry:</strong> {{ $vehicle->revenue_licence_expiry?->format('d M Y') ?? 'Not set' }}</p>
                <p><strong>Service Due:</strong> {{ $vehicle->service_due_date?->format('d M Y') ?? 'Not set' }}</p>
                <p><strong>Ownership:</strong> {{ ucfirst($vehicle->ownership_type) }} ({{ $vehicle->owner_name ?: 'Company' }})</p>
            </div>
            @if(auth()->user()->hasPermission('vehicles.transfer'))
                <form method="POST" action="{{ route('admin.vehicles.transfer', $vehicle) }}" class="card p-5 space-y-3">
                    @csrf
                    <h3 class="font-bold text-[#181D23] text-sm">Transfer to Another Branch</h3>
                    <select name="to_branch_id" required class="form-input">@foreach($branches as $b)@if($b->id !== $vehicle->branch_id)<option value="{{ $b->id }}">{{ $b->name }}</option>@endif @endforeach</select>
                    <input name="reason" placeholder="Reason for transfer" class="form-input">
                    <button class="btn-secondary text-xs">Transfer Vehicle</button>
                </form>
            @endif
        </div>
        <div class="lg:col-span-7 space-y-6">
            <div class="card p-5 space-y-3">
                <h3 class="font-bold text-[#181D23] text-sm">Vehicle Documents (Private Storage)</h3>
                <form method="POST" action="{{ route('admin.vehicles.documents.store', $vehicle) }}" enctype="multipart/form-data" class="grid sm:grid-cols-4 gap-2">
                    @csrf
                    <select name="type" class="form-input"><option value="insurance">Insurance</option><option value="revenue_licence">Revenue Licence</option><option value="emission_test">Emission Test</option><option value="registration">Registration</option></select>
                    <input name="title" placeholder="Title" required class="form-input">
                    <input type="date" name="expiry_date" class="form-input">
                    <input type="file" name="file" required class="form-input">
                    <button class="btn-accent text-xs sm:col-span-4 w-fit">Upload Document</button>
                </form>
                <ul class="divide-y divide-[#E5E7EB] text-xs">
                    @forelse($vehicle->documents as $doc)
                        <li class="py-2 flex justify-between items-center">
                            <span><strong>{{ $doc->title }}</strong> ({{ str_replace('_', ' ', $doc->type) }}) @if($doc->expiry_date)— Exp: {{ $doc->expiry_date->format('d M Y') }}@endif</span>
                            <a href="{{ route('admin.vehicles.documents.download', $doc) }}" class="text-[#181D23] font-semibold hover:underline">Download</a>
                        </li>
                    @empty
                        <li class="py-2 text-[#9CA3AF]">No documents uploaded.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card overflow-x-auto">
                <div class="px-5 py-3 border-b border-[#E5E7EB] font-bold text-sm text-[#181D23]">Upcoming Availability Blocks</div>
                <table class="w-full divide-y divide-[#E5E7EB] text-xs">
                    <thead class="bg-slate-50"><tr><th class="th">Booking #</th><th class="th">Customer</th><th class="th">Reserved Window</th><th class="th">Status</th></tr></thead>
                    <tbody class="divide-y divide-[#E5E7EB]">
                        @forelse($upcomingCalendar as $ub)
                            <tr><td class="td"><a href="{{ route('admin.bookings.show', $ub) }}" class="font-bold text-[#181D23] hover:underline">{{ $ub->booking_number }}</a></td><td class="td">{{ $ub->customer?->full_name }}</td><td class="td">{{ $ub->pickup_at->format('d M Y H:i') }} → {{ $ub->return_at->format('d M Y H:i') }}</td><td class="td"><x-status-badge :status="$ub->status" /></td></tr>
                        @empty
                            <tr><td colspan="4" class="td text-center text-[#059669] py-3">No upcoming blocking reservations — freely available!</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card overflow-x-auto">
                <div class="px-5 py-3 border-b border-[#E5E7EB] font-bold text-sm text-[#181D23]">Damage Log</div>
                <table class="w-full divide-y divide-[#E5E7EB] text-xs">
                    <thead class="bg-slate-50"><tr><th class="th">Stage</th><th class="th">Description</th><th class="th">Est. Cost</th><th class="th">Status</th><th class="th"></th></tr></thead>
                    <tbody class="divide-y divide-[#E5E7EB]">
                        @forelse($vehicle->damages as $dmg)
                            <tr>
                                <td class="td capitalize">{{ $dmg->stage }}</td>
                                <td class="td">{{ $dmg->description }}</td>
                                <td class="td">{{ money($dmg->estimated_cost) }}</td>
                                <td class="td"><x-status-badge :status="$dmg->is_resolved ? 'resolved' : 'open'" /></td>
                                <td class="td text-right">
                                    @if(!$dmg->is_resolved && auth()->user()->hasPermission('vehicles.manage'))
                                        <form method="POST" action="{{ route('admin.vehicles.damages.resolve', [$vehicle, $dmg]) }}">@csrf<button class="text-[#059669] font-semibold hover:underline">Resolve</button></form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="td text-center text-[#9CA3AF] py-3">No damage reports recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card overflow-x-auto">
                <div class="px-5 py-3 border-b border-[#E5E7EB] font-bold text-sm text-[#181D23]">Recent Bookings</div>
                <table class="w-full divide-y divide-[#E5E7EB] text-xs">
                    <thead class="bg-slate-50"><tr><th class="th">Ref #</th><th class="th">Customer</th><th class="th">Dates</th><th class="th">Total</th><th class="th">Status</th></tr></thead>
                    <tbody class="divide-y divide-[#E5E7EB]">
                        @forelse($vehicle->bookings as $b)
                            <tr><td class="td"><a href="{{ route('admin.bookings.show', $b) }}" class="font-bold text-[#181D23] hover:underline">{{ $b->booking_number }}</a></td><td class="td">{{ $b->customer?->full_name }}</td><td class="td">{{ $b->pickup_at->format('d M') }} → {{ $b->return_at->format('d M Y') }}</td><td class="td">{{ money($b->grand_total) }}</td><td class="td"><x-status-badge :status="$b->status" /></td></tr>
                        @empty
                            <tr><td colspan="5" class="td text-center text-[#9CA3AF]">No bookings yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
