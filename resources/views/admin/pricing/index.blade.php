@extends('layouts.admin')
@section('title', 'Categories & Rates')
@section('header', 'Categories, Seasonal Rates & Add-ons')
@section('breadcrumb', 'Fleet Management / Categories & Rates')
@section('content')
<div class="space-y-4">
    <div class="grid gap-4 lg:grid-cols-12 items-stretch">
        <!-- Vehicle Categories (locked to Add-on Services height & internally scrollable) -->
        <div class="relative lg:col-span-7 min-h-[260px]">
            <div class="card overflow-hidden flex flex-col lg:absolute lg:inset-0">
            <div class="border-b border-[#E5E7EB] px-4 py-2.5 shrink-0 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[14px] font-semibold text-[#181D23] leading-tight">Vehicle Categories</h2>
                    <p class="text-[11px] text-[#667085]">Edit default daily rates and refundable deposits inline</p>
                </div>
                <span class="text-[11px] text-[#667085] tabular-nums">{{ $categories->count() }} total</span>
            </div>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 border-b border-[#E5E7EB] bg-[#F9FAFB] px-4 py-2.5 items-end shrink-0">
                @csrf
                <div><label class="form-label text-[11px] mb-1">Category Name</label><input name="name" placeholder="e.g., Convertible" required class="form-input h-8 text-[12px]"></div>
                <div><label class="form-label text-[11px] mb-1">Daily Rate ({{ currency_code() }})</label><input name="default_daily_rate" type="number" step="1" placeholder="12000" required class="form-input h-8 text-[12px] tabular-nums"></div>
                <div><label class="form-label text-[11px] mb-1">Deposit ({{ currency_code() }})</label><input name="default_deposit" type="number" step="1" placeholder="40000" required class="form-input h-8 text-[12px] tabular-nums"></div>
                <button class="btn-primary min-h-0 h-8 text-[12px]">+ Add Category</button>
            </form>
            <div class="overflow-y-auto overflow-x-auto flex-1 min-h-0">
                <table class="w-full divide-y divide-[#E5E7EB]">
                    <thead class="sticky top-0 z-10 bg-[#F9FAFB]">
                        <tr>
                            <th class="th py-1.5 px-3 text-[11px]">Name</th>
                            <th class="th py-1.5 px-2 text-center text-[11px]">Cars</th>
                            <th class="th py-1.5 px-3 text-right text-[11px]">Daily Rate</th>
                            <th class="th py-1.5 px-3 text-right text-[11px]">Deposit</th>
                            <th class="th py-1.5 px-3 text-right text-[11px]">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E7EB]">
                        @foreach($categories as $c)
                            <tr class="hover:bg-[#F9FAFB]">
                                <td class="px-3 py-1.5 align-middle">
                                    <form id="cat-{{ $c->id }}" method="POST" action="{{ route('admin.categories.update', $c) }}">@csrf @method('PUT')</form>
                                    <input form="cat-{{ $c->id }}" name="name" value="{{ $c->name }}" class="form-input h-7 text-[12px] min-w-[115px] py-0.5">
                                </td>
                                <td class="px-2 py-1.5 align-middle text-center text-[12px] text-[#667085] tabular-nums">{{ $c->vehicles_count }}</td>
                                <td class="px-3 py-1.5 align-middle text-right">
                                    <input form="cat-{{ $c->id }}" name="default_daily_rate" type="number" step="1" value="{{ (int) round($c->default_daily_rate) }}" class="form-input h-7 w-24 ml-auto text-right text-[12px] tabular-nums py-0.5 px-2.5">
                                </td>
                                <td class="px-3 py-1.5 align-middle text-right">
                                    <input form="cat-{{ $c->id }}" name="default_deposit" type="number" step="1" value="{{ (int) round($c->default_deposit) }}" class="form-input h-7 w-28 ml-auto text-right text-[12px] tabular-nums py-0.5 px-2.5">
                                </td>
                                <td class="px-3 py-1.5 align-middle text-right">
                                    <button form="cat-{{ $c->id }}" class="btn-secondary min-h-0 h-7 px-2.5 text-[11px]">Save</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            </div>
        </div>

        <!-- Add-on Services (full natural height, defines the row height) -->
        <div class="card overflow-hidden lg:col-span-5 flex flex-col">
            <div class="border-b border-[#E5E7EB] px-4 py-2.5 shrink-0 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[14px] font-semibold text-[#181D23] leading-tight">Add-on Services</h2>
                    <p class="text-[11px] text-[#667085]">Optional extras for online &amp; counter checkout</p>
                </div>
                <span class="text-[11px] text-[#667085] tabular-nums">{{ $addons->count() }} total</span>
            </div>
            <form method="POST" action="{{ route('admin.addons.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-2 border-b border-[#E5E7EB] bg-[#F9FAFB] px-4 py-2.5 items-end shrink-0">
                @csrf
                <div><label class="form-label text-[11px] mb-1">Add-on Name</label><input name="name" placeholder="Roof Rack" required class="form-input h-8 text-[12px]"></div>
                <div><label class="form-label text-[11px] mb-1">Code</label><input name="code" placeholder="ROOF_RACK" required class="form-input h-8 text-[12px]"></div>
                <div><label class="form-label text-[11px] mb-1">Billing &amp; Price</label>
                    <div class="flex gap-1.5">
                        <select name="pricing_type" class="form-input h-8 text-[12px]"><option value="per_day">Per Day</option><option value="per_booking">Per Trip</option></select>
                        <input name="price" type="number" step="0.01" placeholder="500" required class="form-input h-8 w-24 shrink-0 text-[12px] tabular-nums">
                    </div>
                </div>
                <button class="btn-primary min-h-0 h-8 text-[12px]">+ Add Service</button>
            </form>
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-[#E5E7EB]">
                    <thead>
                        <tr>
                            <th class="th py-1.5 px-3 text-[11px]">Name</th>
                            <th class="th py-1.5 px-2 text-[11px]">Billing</th>
                            <th class="th py-1.5 px-2 text-right text-[11px]">Price</th>
                            <th class="th py-1.5 px-3 text-right text-[11px]">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E7EB]">
                        @foreach($addons as $a)
                            <tr class="hover:bg-[#F9FAFB]">
                                <td class="px-3 py-1.5 text-[12px] font-medium text-[#181D23]">{{ $a->name }}</td>
                                <td class="px-2 py-1.5 text-[11px] text-[#667085] whitespace-nowrap">{{ str_replace('_', ' ', $a->pricing_type) }}</td>
                                <td class="px-2 py-1.5 text-right text-[12px] tabular-nums whitespace-nowrap">{{ money($a->price) }}</td>
                                <td class="px-3 py-1.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2 text-[11px]">
                                        <form method="POST" action="{{ route('admin.addons.toggle', $a) }}">@csrf<button class="font-medium hover:underline {{ $a->is_active ? 'text-[#059669]' : 'text-[#667085]' }}">{{ $a->is_active ? 'Active' : 'Off' }}</button></form>
                                        <form method="POST" action="{{ route('admin.addons.destroy', $a) }}" onsubmit="return confirm('Delete add-on?')">@csrf @method('DELETE')<button class="text-[#DC2626] font-medium hover:underline">Del</button></form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Seasonal & Peak Pricing Rules -->
    <div class="card overflow-hidden">
        <div class="border-b border-[#E5E7EB] px-4 py-2.5 flex items-center justify-between gap-2">
            <div>
                <h2 class="text-[14px] font-semibold text-[#181D23] leading-tight">Seasonal &amp; Peak Pricing Rules</h2>
                <p class="text-[11px] text-[#667085]">Automatically applied by the server-side pricing engine</p>
            </div>
            <span class="text-[11px] text-[#667085] tabular-nums">{{ $seasonalRates->count() }} rule(s)</span>
        </div>
        <form method="POST" action="{{ route('admin.seasonal-rates.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-8 gap-2 border-b border-[#E5E7EB] bg-[#F9FAFB] px-4 py-2.5 items-end">
            @csrf
            <div class="lg:col-span-2"><label class="form-label text-[11px] mb-1">Rule Name *</label><input name="name" required class="form-input h-8 text-[12px]" placeholder="April New Year Peak"></div>
            <div><label class="form-label text-[11px] mb-1">Category</label><select name="category_id" class="form-input h-8 text-[12px]"><option value="">All</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="form-label text-[11px] mb-1">Start Date *</label><input type="date" name="start_date" required class="form-input h-8 text-[12px]"></div>
            <div><label class="form-label text-[11px] mb-1">End Date *</label><input type="date" name="end_date" required class="form-input h-8 text-[12px]"></div>
            <div><label class="form-label text-[11px] mb-1">Rate × *</label><input type="number" step="0.01" name="multiplier" value="1.15" required class="form-input h-8 text-[12px] tabular-nums"></div>
            <div><label class="form-label text-[11px] mb-1">Wknd × *</label><input type="number" step="0.01" name="weekend_multiplier" value="1.05" required class="form-input h-8 text-[12px] tabular-nums"></div>
            <div class="flex gap-1.5 items-end">
                <div class="w-14 shrink-0"><label class="form-label text-[11px] mb-1">Prio</label><input type="number" name="priority" value="10" required class="form-input h-8 text-[12px] tabular-nums px-2"></div>
                <button class="btn-primary min-h-0 h-8 flex-1 text-[12px] px-2">+ Save</button>
            </div>
        </form>
        <div class="overflow-x-auto max-h-[140px] overflow-y-auto">
            <table class="w-full divide-y divide-[#E5E7EB]">
                <thead class="sticky top-0 z-10"><tr><th class="th py-1.5 px-4 text-[11px]">Rule Name</th><th class="th py-1.5 px-4 text-[11px]">Scope</th><th class="th py-1.5 px-4 text-[11px]">Date Window</th><th class="th py-1.5 px-4 text-right text-[11px]">Multiplier</th><th class="th py-1.5 px-4 text-right text-[11px]">Weekend</th><th class="th py-1.5 px-4 text-right text-[11px]">Action</th></tr></thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse($seasonalRates as $sr)
                        <tr class="hover:bg-[#F9FAFB]">
                            <td class="px-4 py-2 text-[12px] font-medium text-[#181D23]">{{ $sr->name }}</td>
                            <td class="px-4 py-2 text-[12px] text-[#475467]">{{ $sr->vehicle?->name ?? $sr->category?->name ?? 'All Vehicles' }}</td>
                            <td class="px-4 py-2 text-[12px] text-[#475467] tabular-nums whitespace-nowrap">{{ $sr->start_date->format('d M Y') }} – {{ $sr->end_date->format('d M Y') }}</td>
                            <td class="px-4 py-2 text-right text-[12px] tabular-nums">{{ $sr->multiplier }}×</td>
                            <td class="px-4 py-2 text-right text-[12px] tabular-nums">{{ $sr->weekend_multiplier }}×</td>
                            <td class="px-4 py-2 text-right"><form method="POST" action="{{ route('admin.seasonal-rates.destroy', $sr) }}">@csrf @method('DELETE')<button class="text-[11px] font-medium text-[#DC2626] hover:underline">Delete</button></form></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-4 text-center text-[12px] text-[#667085]">No seasonal rules configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
