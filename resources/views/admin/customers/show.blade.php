@extends('layouts.admin')
@section('title', $customer->full_name)
@section('header', $customer->full_name . ' (' . $customer->customer_code . ')')
@section('content')
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-4">
        <x-stat-card label="Total Bookings" :value="$customer->bookings->count()" color="navy" />
        <x-stat-card label="Outstanding Balance" :value="money($outstanding)" :color="$outstanding > 0 ? 'rose' : 'emerald'" />
        <x-stat-card label="Verification" :value="$customer->is_verified ? 'Verified' : 'Pending'" :color="$customer->is_verified ? 'emerald' : 'amber'" />
        <x-stat-card label="Documents" :value="$customer->documents->count()" color="blue" />
    </div>
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-4 space-y-5">
            <div class="card p-5 space-y-2 text-sm">
                <div class="flex justify-between items-center mb-2"><h3 class="font-bold text-[#181D23]">Customer Profile</h3><a href="{{ route('admin.customers.edit', $customer) }}" class="text-xs font-semibold text-[#343D48] hover:underline">Edit</a></div>
                <p><strong>Email:</strong> {{ $customer->email }}</p>
                <p><strong>Phone:</strong> {{ $customer->phone }}</p>
                <p><strong>{{ strtoupper($customer->id_type) }}:</strong> {{ $customer->id_number }}</p>
                <p><strong>Licence:</strong> {{ $customer->driving_licence_no ?: '—' }} @if($customer->licence_expiry)(Exp: {{ $customer->licence_expiry->format('d M Y') }})@endif</p>
                <p><strong>Address:</strong> {{ $customer->address ?: $customer->city }}</p>
                @if($customer->internal_notes)<div class="mt-2 rounded bg-slate-50 p-2 text-xs text-[#475467]">{{ $customer->internal_notes }}</div>@endif
            </div>
            @if(auth()->user()->hasPermission('customers.verify'))
                <form method="POST" action="{{ route('admin.customers.restriction', $customer) }}" class="card p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-[#181D23]">Restriction Control</h3>
                    <input type="hidden" name="is_restricted" value="{{ $customer->is_restricted ? 0 : 1 }}">
                    @if(!$customer->is_restricted)
                        <input name="restriction_reason" placeholder="Reason to restrict customer..." class="form-input">
                        <button class="btn-danger text-xs w-full">Restrict Customer</button>
                    @else
                        <p class="text-xs text-[#DC2626]">Currently restricted: {{ $customer->restriction_reason }}</p>
                        <button class="btn-primary text-xs w-full">Remove Restriction</button>
                    @endif
                </form>
            @endif
        </div>
        <div class="lg:col-span-8 space-y-5">
            <div class="card p-5 space-y-4">
                <h3 class="font-bold text-[#181D23] text-sm">Protected Documents (Private Storage)</h3>
                <form method="POST" action="{{ route('admin.customers.documents.store', $customer) }}" enctype="multipart/form-data" class="grid sm:grid-cols-3 gap-2">
                    @csrf
                    <select name="type" class="form-input"><option value="nic_front">NIC Front</option><option value="nic_back">NIC Back</option><option value="passport">Passport</option><option value="driving_licence_front">Licence Front</option><option value="driving_licence_back">Licence Back</option></select>
                    <input type="file" name="file" required class="form-input">
                    <button class="btn-accent text-xs">Upload Document</button>
                </form>
                <div class="divide-y divide-[#E5E7EB] text-xs">
                    @forelse($customer->documents as $doc)
                        <div class="py-2.5 flex flex-wrap justify-between items-center gap-2">
                            <div><strong class="capitalize">{{ str_replace('_', ' ', $doc->type) }}</strong> — {{ $doc->original_name }} <x-status-badge :status="$doc->status" /></div>
                            <div class="flex gap-2 items-center">
                                <a href="{{ route('admin.customers.documents.download', $doc) }}" class="text-[#181D23] font-semibold hover:underline">Download</a>
                                @if($doc->status === 'pending' && auth()->user()->hasPermission('customers.verify'))
                                    <form method="POST" action="{{ route('admin.customers.documents.verify', $doc) }}" class="inline">@csrf<button name="status" value="verified" class="text-[#059669] font-semibold hover:underline">Verify</button></form>
                                    <form method="POST" action="{{ route('admin.customers.documents.verify', $doc) }}" class="inline">@csrf<button name="status" value="rejected" class="text-[#DC2626] font-semibold hover:underline">Reject</button></form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-3 text-[#9CA3AF]">No documents uploaded.</p>
                    @endforelse
                </div>
            </div>

            <div class="card overflow-x-auto">
                <div class="px-5 py-3 border-b border-[#E5E7EB] font-bold text-sm text-[#181D23]">Booking History</div>
                <table class="w-full divide-y divide-[#E5E7EB] text-xs">
                    <thead class="bg-slate-50"><tr><th class="th">Ref #</th><th class="th">Vehicle</th><th class="th">Dates</th><th class="th">Total</th><th class="th">Balance</th><th class="th">Status</th></tr></thead>
                    <tbody class="divide-y divide-[#E5E7EB]">
                        @forelse($customer->bookings as $b)
                            <tr><td class="td"><a href="{{ route('admin.bookings.show', $b) }}" class="font-bold text-[#181D23] hover:underline">{{ $b->booking_number }}</a></td><td class="td">{{ $b->vehicle?->name }}</td><td class="td">{{ $b->pickup_at->format('d M Y') }}</td><td class="td">{{ money($b->grand_total) }}</td><td class="td">{{ money($b->balance_amount) }}</td><td class="td"><x-status-badge :status="$b->status" /></td></tr>
                        @empty
                            <tr><td colspan="6" class="td text-center text-[#9CA3AF]">No bookings yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
