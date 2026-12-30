@extends('layouts.admin')
@section('title', 'Reports & Analytics')
@section('header', 'Reports & Analytics')
@section('content')
<div class="space-y-5">
    <form method="GET" class="card p-4 flex flex-wrap items-end gap-3 no-print">
        <div>
            <label class="form-label">Report Type</label>
            <select name="report" class="form-input">
                @php
                    $canFin = auth()->user()->hasPermission('reports.financial');
                    $reportOptions = array_filter([
                        'revenue' => $canFin ? 'Rental Revenue' : null,
                        'income_expense' => $canFin ? 'Income & Expense Summary' : null,
                        'outstanding' => $canFin ? 'Outstanding Payments' : null,
                        'deposits' => $canFin ? 'Security Deposits & Refunds' : null,
                        'refunds' => $canFin ? 'Refunds Ledger' : null,
                        'vehicle_profit' => $canFin ? 'Vehicle Utilization & Profit' : null,
                        'bookings' => 'Booking History',
                        'overdue' => 'Overdue Rentals',
                        'cancellations' => 'Cancellations & No-Shows',
                        'maintenance' => 'Maintenance History',
                        'drivers' => 'Driver Performance',
                        'customers' => 'Customer History & Value',
                        'branches' => 'Branch Performance',
                    ]);
                @endphp
                @foreach($reportOptions as $k => $lbl)
                    <option value="{{ $k }}" @selected($report===$k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="form-label">From</label><input type="date" name="from_date" value="{{ $from->toDateString() }}" class="form-input"></div>
        <div><label class="form-label">To</label><input type="date" name="to_date" value="{{ $to->toDateString() }}" class="form-input"></div>
        <div><label class="form-label">Branch</label><select name="branch_id" class="form-input"><option value="">All Branches</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected($branchId==$b->id)>{{ $b->name }}</option>@endforeach</select></div>
        <div><label class="form-label">Vehicle</label><select name="vehicle_id" class="form-input"><option value="">All Vehicles</option>@foreach($vehicles as $v)<option value="{{ $v->id }}" @selected($vehicleId==$v->id)>{{ $v->registration_number }} — {{ $v->name }}</option>@endforeach</select></div>
        <button class="btn-primary">Generate</button>
        <div class="ml-auto flex gap-2">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-accent text-xs">Export Excel (.xlsx)</a>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn-secondary text-xs">Export PDF</a>
            <button type="button" onclick="window.print()" class="btn-secondary text-xs">Print</button>
        </div>
    </form>

    <div class="card p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="text-lg font-extrabold text-[#181D23]">{{ $data['title'] }}</h2>
            <div class="flex flex-wrap gap-3 text-xs">
                @foreach($data['summary'] as $k => $v)
                    <span class="rounded-lg bg-slate-100 px-3 py-1.5"><strong>{{ $k }}:</strong> {{ $v }}</span>
                @endforeach
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-[#E5E7EB] text-xs">
                <thead class="bg-[#181D23] text-white"><tr>@foreach($data['headers'] as $h)<th class="px-3 py-2.5 text-left whitespace-nowrap">{{ $h }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse($data['rows'] as $row)
                        <tr class="hover:bg-slate-50">@foreach($row as $cell)<td class="px-3 py-2 whitespace-nowrap">{{ $cell }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ max(1, count($data['headers'])) }}" class="px-3 py-8 text-center text-[#9CA3AF]">No data available for the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
