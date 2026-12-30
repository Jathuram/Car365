@extends('layouts.admin')
@section('title', 'Invoices')
@section('header', 'Invoice Management')
@section('content')
<div class="space-y-5">
    <form method="GET" class="card p-4 flex flex-wrap gap-3">
        <input name="q" value="{{ request('q') }}" placeholder="Invoice # or Customer..." class="form-input w-64">
        <select name="status" class="form-input"><option value="">All Statuses</option>@foreach(['unpaid','partially_paid','paid','void'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>@endforeach</select>
        <button class="btn-primary">Filter</button>
    </form>
    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB]">
            <thead class="bg-slate-50"><tr><th class="th">Invoice #</th><th class="th">Booking</th><th class="th">Customer</th><th class="th">Type</th><th class="th">Date</th><th class="th">Total</th><th class="th">Balance</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($invoices as $inv)
                    <tr>
                        <td class="td font-bold text-[#181D23]">{{ $inv->invoice_number }}</td>
                        <td class="td text-xs"><a href="{{ route('admin.bookings.show', $inv->booking) }}" class="hover:underline">{{ $inv->booking->booking_number }}</a></td>
                        <td class="td text-xs">{{ $inv->customer?->full_name }}</td>
                        <td class="td text-xs capitalize">{{ $inv->type }}</td>
                        <td class="td text-xs">{{ $inv->issue_date->format('d M Y') }}</td>
                        <td class="td font-semibold">{{ money($inv->total_amount) }}</td>
                        <td class="td font-semibold {{ $inv->balance_amount > 0 ? 'text-[#DC2626]' : 'text-[#059669]' }}">{{ money($inv->balance_amount) }}</td>
                        <td class="td"><x-status-badge :status="$inv->status" /></td>
                        <td class="td text-right space-x-2"><a href="{{ route('admin.invoices.show', $inv) }}" class="text-xs font-semibold text-[#181D23] hover:underline">View</a><a href="{{ route('admin.invoices.pdf', $inv) }}" class="text-xs font-semibold text-[#343D48] hover:underline">PDF</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="td text-center py-8 text-[#667085]">No invoices yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $invoices->links() }}
</div>
@endsection
