@extends('layouts.admin')
@section('title', 'Customers')
@section('header', 'Customer Management')
@section('content')
<div class="space-y-5">
    <form method="GET" class="card p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]"><label class="form-label">Search</label><input name="q" value="{{ request('q') }}" placeholder="Name, NIC/Passport, Phone, Email..." class="form-input"></div>
        <div><label class="form-label">Status</label>
            <select name="status" class="form-input"><option value="">All</option><option value="verified" @selected(request('status')==='verified')>Verified</option><option value="unverified" @selected(request('status')==='unverified')>Unverified</option><option value="restricted" @selected(request('status')==='restricted')>Restricted</option></select>
        </div>
        <button class="btn-primary">Filter</button>
        @if(auth()->user()->hasPermission('customers.manage'))
            <a href="{{ route('admin.customers.create') }}" class="btn-accent ml-auto">+ Register Customer</a>
        @endif
    </form>
    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB]">
            <thead class="bg-slate-50"><tr><th class="th">Code</th><th class="th">Customer</th><th class="th">ID / Licence</th><th class="th">Phone</th><th class="th">Bookings</th><th class="th">Outstanding</th><th class="th">Verification</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($customers as $c)
                    <tr class="hover:bg-slate-50">
                        <td class="td font-mono text-xs">{{ $c->customer_code }}</td>
                        <td class="td"><a href="{{ route('admin.customers.show', $c) }}" class="font-bold text-[#181D23] hover:underline">{{ $c->full_name }}</a><p class="text-xs text-[#667085]">{{ $c->email }}</p></td>
                        <td class="td text-xs">{{ strtoupper($c->id_type) }}: <strong>{{ $c->id_number }}</strong><br><span class="text-[#9CA3AF]">DL: {{ $c->driving_licence_no ?: '—' }}</span></td>
                        <td class="td text-xs">{{ $c->phone }}</td>
                        <td class="td font-semibold">{{ $c->bookings_count }}</td>
                        <td class="td text-xs font-semibold {{ ($c->outstanding_sum ?? 0) > 0 ? 'text-[#DC2626]' : 'text-[#059669]' }}">{{ money($c->outstanding_sum ?? 0) }}</td>
                        <td class="td space-x-1"><x-status-badge :status="$c->is_verified ? 'verified' : 'pending'" />@if($c->is_restricted)<x-status-badge status="rejected">Restricted</x-status-badge>@endif</td>
                        <td class="td text-right"><a href="{{ route('admin.customers.show', $c) }}" class="text-xs font-semibold text-[#181D23] hover:underline">Profile &rarr;</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="td text-center py-8 text-[#667085]">No customers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
</div>
@endsection
