@extends('layouts.admin')
@section('title', 'Fleet Management')
@section('header', 'Vehicles & Fleet')
@section('breadcrumb', 'Operations / Vehicles')
@section('content')
<div class="space-y-5">
    <form method="GET" class="card p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[180px]"><label class="form-label">Search</label><input name="q" value="{{ request('q') }}" placeholder="Name, Reg #, Brand..." class="form-input"></div>
        <div><label class="form-label">Status</label>
            <select name="status" class="form-input"><option value="">All</option>@foreach(\App\Models\Vehicle::STATUSES as $st)<option value="{{ $st }}" @selected(request('status')===$st)>{{ ucfirst($st) }}</option>@endforeach</select>
        </div>
        <div><label class="form-label">Category</label>
            <select name="category_id" class="form-input"><option value="">All</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id')==$c->id)>{{ $c->name }}</option>@endforeach</select>
        </div>
        <div><label class="form-label">Branch</label>
            <select name="branch_id" class="form-input"><option value="">All</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected(request('branch_id')==$b->id)>{{ $b->name }}</option>@endforeach</select>
        </div>
        <button class="btn-primary">Filter</button>
        @if(auth()->user()->hasPermission('vehicles.manage'))
            <a href="{{ route('admin.vehicles.create') }}" class="btn-accent ml-auto">+ Add Vehicle</a>
        @endif
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB]">
            <thead class="bg-[#F9FAFB]">
                <tr><th class="th">Vehicle</th><th class="th">Reg #</th><th class="th">Category</th><th class="th">Branch</th><th class="th text-right">Mileage</th><th class="th text-right">Daily Rate</th><th class="th text-right">Deposit</th><th class="th">Status</th><th class="th text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($vehicles as $v)
                    <tr class="hover:bg-[#F9FAFB]">
                        <td class="td">
                            <div class="flex items-center gap-3">
                                <img src="{{ $v->image_url }}" class="h-10 w-16 rounded-md object-cover bg-[#F4F5F7] shrink-0 border border-[#E5E7EB]" alt="{{ $v->name }}">
                                <div><a href="{{ route('admin.vehicles.show', $v) }}" class="font-semibold text-[#181D23] hover:text-[#2563EB]">{{ $v->name }}</a><p class="text-[11px] text-[#667085]">{{ $v->year }} • {{ ucfirst($v->transmission) }} • {{ ucfirst($v->fuel_type) }}</p></div>
                            </div>
                        </td>
                        <td class="td font-mono font-medium text-[12px]">{{ $v->registration_number }}</td>
                        <td class="td text-[12px] text-[#475467]">{{ $v->category->name }}</td>
                        <td class="td text-[12px] text-[#475467]">{{ $v->branch->name }}</td>
                        <td class="td text-right text-[12px] tabular-nums whitespace-nowrap">{{ number_format($v->current_mileage) }} km</td>
                        <td class="td text-right font-medium tabular-nums whitespace-nowrap">{{ money($v->daily_rate) }}</td>
                        <td class="td text-right text-[12px] tabular-nums whitespace-nowrap text-[#475467]">{{ money($v->security_deposit) }}</td>
                        <td class="td"><x-status-badge :status="$v->status" /></td>
                        <td class="td text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.vehicles.show', $v) }}" class="text-[12px] font-medium text-[#181D23] hover:text-[#2563EB]">View</a>
                            @if(auth()->user()->hasPermission('vehicles.manage'))
                                <a href="{{ route('admin.vehicles.edit', $v) }}" class="text-[12px] font-medium text-[#475467] hover:text-[#181D23]">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="td text-center py-8 text-[#667085]">No vehicles found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $vehicles->links() }}
</div>
@endsection
