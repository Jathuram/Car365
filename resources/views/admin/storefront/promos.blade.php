@extends('layouts.admin')
@section('title', 'Promo Codes')
@section('header', 'Promo & Discount Codes')
@section('breadcrumb', 'Storefront / Promo Codes')
@section('content')
<div class="space-y-5">
    <form method="POST" action="{{ route('admin.promos.store') }}" class="card p-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
        @csrf
        <div><label class="form-label text-[12px]">Code *</label><input name="code" required placeholder="SUMMER15" class="form-input h-9 uppercase"></div>
        <div><label class="form-label text-[12px]">Type *</label><select name="discount_type" class="form-input h-9"><option value="percent">Percentage (%)</option><option value="fixed">Fixed Amount ({{ currency_code() }})</option></select></div>
        <div><label class="form-label text-[12px]">Value *</label><input type="number" name="discount_value" required min="1" class="form-input h-9" placeholder="10"></div>
        <div><label class="form-label text-[12px]">Min Order ({{ currency_code() }})</label><input type="number" name="min_order_amount" value="0" class="form-input h-9"></div>
        <div><label class="form-label text-[12px]">Max Discount ({{ currency_code() }})</label><input type="number" name="max_discount_amount" class="form-input h-9" placeholder="Optional"></div>
        <div><button class="btn-primary w-full h-9">+ Create Promo</button></div>
        <div class="sm:col-span-2 lg:col-span-4"><label class="form-label text-[12px]">Description</label><input name="description" class="form-input h-9" placeholder="e.g., 15% off peak season rentals"></div>
        <div><label class="form-label text-[12px]">Valid From</label><input type="date" name="valid_from" class="form-input h-9"></div>
        <div><label class="form-label text-[12px]">Valid Until</label><input type="date" name="valid_until" class="form-input h-9"></div>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB]">
            <thead>
                <tr><th class="th">Code</th><th class="th">Discount</th><th class="th">Min Order</th><th class="th">Used</th><th class="th">Window</th><th class="th">Status</th><th class="th text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-[#F1F3F5]">
                @forelse($promos as $p)
                    <tr class="hover:bg-[#F9FAFB]">
                        <td class="td"><span class="font-mono font-bold text-[#181D23]">{{ $p->code }}</span><p class="text-[11.5px] text-[#667085]">{{ $p->description }}</p></td>
                        <td class="td font-semibold tabular-nums">{{ $p->discount_type === 'percent' ? number_format($p->discount_value, 0) . '%' : money($p->discount_value) }}</td>
                        <td class="td tabular-nums">{{ money($p->min_order_amount) }}</td>
                        <td class="td tabular-nums">{{ $p->used_count }}{{ $p->usage_limit ? ' / ' . $p->usage_limit : '' }}</td>
                        <td class="td text-[12px] text-[#667085]">{{ $p->valid_from?->format('d M Y') ?? 'Any' }} → {{ $p->valid_until?->format('d M Y') ?? 'No expiry' }}</td>
                        <td class="td"><x-status-badge :status="$p->is_active ? 'active_ok' : 'inactive'">{{ $p->is_active ? 'Active' : 'Disabled' }}</x-status-badge></td>
                        <td class="td text-right space-x-2 whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.promos.toggle', $p) }}" class="inline">@csrf<button class="text-[12px] font-medium text-[#181D23] hover:underline">{{ $p->is_active ? 'Disable' : 'Enable' }}</button></form>
                            <form method="POST" action="{{ route('admin.promos.destroy', $p) }}" class="inline" onsubmit="return confirm('Delete promo code?')">@csrf @method('DELETE')<button class="text-[12px] font-medium text-[#DC2626] hover:underline">Delete</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="td text-center py-8 text-[#667085]">No promo codes configured.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
