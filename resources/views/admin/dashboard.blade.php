@extends('layouts.admin')
@section('title', 'Dashboard')
@section('header', 'Dashboard')
@section('content')
<div class="space-y-5">
    <!-- Section 1: Total Revenue Header & 3 Prominent KPI Cards (Fleetly Layout in Our Charcoal Theme) -->
    <div>
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-[20px] font-semibold tracking-tight text-[#181D23] leading-tight">Total Revenue</h1>
                <p class="mt-0.5 text-[12.5px] text-[#667085]">
                    {{ $currentBranch?->name ?? 'All Branches' }} • Monitor earnings &amp; fleet performance ({{ $fromDate->format('d M Y') }} – {{ $toDate->format('d M Y') }})
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if(auth()->user()->isSuperAdmin())
                    <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                        <input type="hidden" name="period" value="{{ $period }}">
                        <input type="hidden" name="chart_range" value="{{ $chartRange }}">
                        <select name="branch_id" onchange="this.form.submit()" class="form-input h-9 w-auto min-w-[165px] text-[12.5px]">
                            <option value="">All Branches</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" @selected($branchId == $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
                @if(auth()->user()->hasPermission('bookings.create'))
                    <a href="{{ route('admin.bookings.create') }}" class="btn-secondary h-9 text-[12.5px]">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        New Booking
                    </a>
                @endif
                <a href="{{ route('admin.reports.index', ['report' => 'revenue']) }}" class="btn-primary h-9 text-[12.5px]">
                    <span>Revenue Detail</span>
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                </a>
            </div>
        </div>

        <div class="grid gap-4 grid-cols-1 md:grid-cols-3">
            <!-- Card 1: Solid Charcoal Featured Income Card -->
            <x-stat-card
                variant="primary"
                label="Income"
                :value="money($monthlyRevenue)"
                :badge="$revenueDiffPct !== null ? (($revenueDiffPct >= 0 ? '↗ +' : '↘ ') . $revenueDiffPct . '%') : null"
                :badgeTone="($revenueDiffPct ?? 0) >= 0 ? 'emerald' : 'rose'"
                :subtitle="$prevRevenue > 0 ? ('Compared to ' . money($prevRevenue) . ' previous period') : 'Completed rental payments (deposits excluded)'"
                :href="route('admin.reports.index', ['report' => 'revenue'])">
                <x-slot:icon><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
            </x-stat-card>

            <!-- Card 2: Expense -->
            <x-stat-card
                label="Expense"
                :value="money($monthlyExpenses)"
                :badge="$expenseDiffPct !== null ? (($expenseDiffPct >= 0 ? '↗ +' : '↘ ') . $expenseDiffPct . '%') : null"
                :badgeTone="($expenseDiffPct ?? 0) > 0 ? 'rose' : 'emerald'"
                :subtitle="$prevExpenses > 0 ? ('Compared to ' . money($prevExpenses) . ' previous period') : 'Approved fleet & branch operating expenses'"
                :href="route('admin.expenses.index')">
                <x-slot:icon><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg></x-slot:icon>
            </x-stat-card>

            <!-- Card 3: Operating Profit & Fleet Pulse -->
            <x-stat-card
                label="Operating Profit"
                :value="money($estimatedProfit)"
                :badge="$utilization . '% Utilized'"
                :badgeTone="$estimatedProfit >= 0 ? 'emerald' : 'rose'"
                :subtitle="$availableVehicles . '/' . $totalVehicles . ' cars available • ' . $activeRentals . ' active • ' . ($overdueRentals > 0 ? $overdueRentals . ' overdue' : money($pendingPayments) . ' due')"
                :color="$estimatedProfit < 0 ? 'rose' : 'emerald'"
                :href="route('admin.reports.index', ['report' => 'income_expense'])">
                <x-slot:icon><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg></x-slot:icon>
            </x-stat-card>
        </div>
    </div>

    <!-- Section 2: Middle Row — Performance Report (Dual Smooth Spline Chart) + Vehicle Availability -->
    <div class="grid gap-5 lg:grid-cols-12">
        <!-- Left 8 cols: Performance Report -->
        <div class="card p-5 lg:col-span-8 min-w-0 flex flex-col">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-[16px] font-semibold text-[#181D23]">Performance Report</h2>
                    <p class="text-[12px] text-[#667085]">Monthly rental income vs approved expenses ({{ currency_code() }})</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['chart_range' => '6m'])) }}"
                       class="rounded-[8px] px-3 py-1.5 text-[12px] font-medium transition {{ $chartRange === '6m' ? 'bg-[#181D23] text-white' : 'border border-[#E5E7EB] bg-white text-[#475467] hover:bg-[#F1F3F5]' }}">
                        Last 6 Months
                    </a>
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['chart_range' => 'year'])) }}"
                       class="rounded-[8px] px-3 py-1.5 text-[12px] font-medium transition {{ $chartRange === 'year' ? 'bg-[#181D23] text-white' : 'border border-[#E5E7EB] bg-white text-[#475467] hover:bg-[#F1F3F5]' }}">
                        This Year
                    </a>
                </div>
            </div>
            <div class="relative h-[285px] flex-1">
                <canvas id="revenueChart"></canvas>
            </div>
            <div class="mt-3 flex items-center gap-5 text-[12px] text-[#475467] pt-2 border-t border-[#F1F3F5]">
                <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-[3px] bg-[#181D23]"></span>Rental Revenue</span>
                <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-[3px] bg-[#CBD5E1]"></span>Expenses</span>
                <span class="ml-auto text-[11.5px] text-[#667085]">Customers: <strong class="text-[#181D23] tabular-nums">{{ $totalCustomers }}</strong> • Pending Due: <strong class="text-[#181D23] tabular-nums">{{ money($pendingPayments) }}</strong></span>
            </div>
        </div>

        <!-- Right 4 cols: Vehicle Availability Panel (Fleetly Layout) -->
        <div class="card p-5 lg:col-span-4 min-w-0 flex flex-col">
            <div class="mb-3 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[16px] font-semibold text-[#181D23]">Vehicle Availability</h2>
                    <p class="text-[11.5px] text-[#667085]">{{ $availableVehicles }} ready • {{ $maintenanceVehicles }} in service</p>
                </div>
                <a href="{{ route('admin.vehicles.index') }}" class="btn-primary h-8 px-2.5 text-[12px]">
                    <span>See Details</span>
                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                </a>
            </div>
            <div class="divide-y divide-[#F1F3F5] flex-1">
                @forelse($fleetAvailabilityPreview as $v)
                    <a href="{{ route('admin.vehicles.show', $v) }}" class="flex items-center gap-3 py-2.5 hover:bg-[#F9FAFB] -mx-2 px-2 rounded-lg transition">
                        <div class="flex h-12 w-20 shrink-0 items-center justify-center rounded-lg bg-[#F4F5F7] overflow-hidden border border-[#E5E7EB]/60">
                            <img src="{{ $v->image_url }}" alt="{{ $v->name }}" class="h-full w-full object-cover">
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[13px] font-semibold text-[#181D23] truncate leading-tight">{{ $v->name }}</p>
                            <p class="text-[11px] font-medium text-[#667085] mt-0.5">{{ $v->registration_number }}</p>
                            <p class="text-[11px] text-[#667085] truncate">{{ $v->seats }} Passengers • {{ ucfirst($v->transmission) }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            @if($v->status === 'maintenance')
                                <span class="inline-flex items-center gap-1 rounded-md border border-[#E5E7EB] bg-[#F3F4F6] px-2 py-1 text-[11px] font-medium text-[#343D48]">
                                    <svg class="h-3 w-3 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                    In Service
                                </span>
                            @else
                                <p class="text-[11px] text-[#667085]">{{ ucfirst($v->status) }}</p>
                                <p class="text-[13px] font-bold text-[#181D23] tabular-nums whitespace-nowrap">{{ currency_code() }} {{ number_format($v->daily_rate, 0) }}<span class="text-[10.5px] font-normal text-[#667085]">/day</span></p>
                            @endif
                        </div>
                    </a>
                @empty
                    <p class="py-10 text-center text-[13px] text-[#667085]">No vehicles in fleet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Section 3: Full-Width Booking Overview Table (Fleetly Layout) -->
    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] px-5 py-4">
            <div>
                <h2 class="text-[16px] font-semibold text-[#181D23]">Booking Overview</h2>
                <p class="text-[12px] text-[#667085]">Latest reservations across {{ $currentBranch?->name ?? 'all branches' }}</p>
            </div>
            <a href="{{ route('admin.bookings.index') }}" class="btn-primary h-8 px-3 text-[12px]">
                <span>View All Bookings</span>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-[#E5E7EB]">
                <thead>
                    <tr>
                        <th class="th">Booking ID</th>
                        <th class="th">Customer</th>
                        <th class="th">Status</th>
                        <th class="th">Vehicle</th>
                        <th class="th">Start Date</th>
                        <th class="th">End Date</th>
                        <th class="th text-right">Est. Revenue</th>
                        <th class="th text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F1F3F5]">
                    @forelse($recentBookings as $b)
                        @php
                            $initials = strtoupper(substr($b->customer?->full_name ?? 'CU', 0, 2));
                            $displayStatus = $b->isOverdue() ? 'overdue' : $b->status;
                        @endphp
                        <tr class="hover:bg-[#F9FAFB] transition">
                            <td class="td font-semibold text-[#181D23] whitespace-nowrap">{{ $b->booking_number }}</td>
                            <td class="td">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#F1F3F5] border border-[#E5E7EB] text-[10.5px] font-semibold text-[#181D23]">{{ $initials }}</span>
                                    <span class="font-medium text-[#181D23] truncate max-w-[170px]">{{ $b->customer?->full_name }}</span>
                                </div>
                            </td>
                            <td class="td"><x-status-badge :status="$displayStatus" /></td>
                            <td class="td">
                                <span class="font-medium text-[#181D23]">{{ $b->vehicle?->name }}</span>
                                <span class="block text-[11px] text-[#667085]">{{ $b->vehicle?->registration_number }}</span>
                            </td>
                            <td class="td text-[12.5px] text-[#475467] whitespace-nowrap">{{ $b->pickup_at->format('d M Y') }}</td>
                            <td class="td text-[12.5px] text-[#475467] whitespace-nowrap">{{ $b->return_at->format('d M Y') }}</td>
                            <td class="td text-right font-semibold text-[#181D23] tabular-nums whitespace-nowrap">{{ money($b->grand_total) }}</td>
                            <td class="td text-right whitespace-nowrap">
                                <a href="{{ route('admin.bookings.show', $b) }}" class="btn-primary h-7 min-h-0 px-3 text-[12px]">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="td text-center py-8 text-[#667085]">No reservations recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 4: Compact Operational Row (Today's Schedule + Expiry Alerts + Quick Actions) -->
    <div class="grid gap-5 lg:grid-cols-12">
        <!-- Today's Schedule -->
        <div class="card p-5 lg:col-span-4 min-w-0 flex flex-col">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-[14.5px] font-semibold text-[#181D23]">Today's Schedule</h3>
                <span class="text-[11.5px] text-[#667085]">{{ $todayPickups }} out • {{ $todayReturns }} in</span>
            </div>
            <div class="divide-y divide-[#F1F3F5] flex-1 overflow-y-auto max-h-56 pr-1">
                @forelse($todaySchedule as $item)
                    @php $isPickup = $item->pickup_at->isToday() && in_array($item->status, ['pending', 'confirmed', 'ready_for_pickup']); @endphp
                    <a href="{{ route('admin.bookings.show', $item) }}" class="flex items-start justify-between gap-2 py-2.5 hover:bg-[#F9FAFB] -mx-2 px-2 rounded-md">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-[#181D23] truncate">{{ $item->vehicle?->registration_number }} • {{ $item->customer?->full_name }}</p>
                            <p class="text-[11px] text-[#667085]">{{ $isPickup ? 'Pickup' : 'Return' }} {{ ($isPickup ? $item->pickup_at : $item->return_at)->format('H:i') }}</p>
                        </div>
                        <x-status-badge :status="$item->isOverdue() ? 'overdue' : $item->status" />
                    </a>
                @empty
                    <p class="py-8 text-center text-[12.5px] text-[#667085]">No pickups or returns scheduled today.</p>
                @endforelse
            </div>
        </div>

        <!-- Compliance & Expiry Alerts -->
        <div class="card p-5 lg:col-span-4 min-w-0 flex flex-col">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-[14.5px] font-semibold text-[#181D23]">Maintenance &amp; Expiry Alerts</h3>
                <a href="{{ route('admin.maintenance.index') }}" class="text-[12px] font-medium text-[#2563EB] hover:underline">Manage</a>
            </div>
            <div class="divide-y divide-[#F1F3F5] text-[12px] flex-1 overflow-y-auto max-h-56">
                @foreach($expiringInsurance as $v)
                    <a href="{{ route('admin.vehicles.show', $v) }}" class="flex items-center justify-between py-2 hover:bg-[#F9FAFB] px-1 rounded">
                        <span class="text-[#343D48]"><span class="font-semibold text-[#DC2626]">Insurance</span> • {{ $v->registration_number }}</span>
                        <span class="text-[#667085] tabular-nums">{{ $v->insurance_expiry->format('d M Y') }}</span>
                    </a>
                @endforeach
                @foreach($expiringLicences as $v)
                    <a href="{{ route('admin.vehicles.show', $v) }}" class="flex items-center justify-between py-2 hover:bg-[#F9FAFB] px-1 rounded">
                        <span class="text-[#343D48]"><span class="font-semibold text-[#181D23]">Licence</span> • {{ $v->registration_number }}</span>
                        <span class="text-[#667085] tabular-nums">{{ $v->revenue_licence_expiry->format('d M Y') }}</span>
                    </a>
                @endforeach
                @foreach($serviceDueVehicles as $v)
                    <a href="{{ route('admin.maintenance.index', ['vehicle_id' => $v->id]) }}" class="flex items-center justify-between py-2 hover:bg-[#F9FAFB] px-1 rounded">
                        <span class="text-[#343D48]"><span class="font-semibold text-[#475467]">Service Due</span> • {{ $v->registration_number }}</span>
                        <span class="text-[#667085]">{{ $v->service_due_date?->format('d M') ?? 'Mileage' }}</span>
                    </a>
                @endforeach
                @foreach($expiringDriverLicences as $d)
                    <a href="{{ route('admin.drivers.show', $d) }}" class="flex items-center justify-between py-2 hover:bg-[#F9FAFB] px-1 rounded">
                        <span class="text-[#343D48]"><span class="font-semibold text-[#2563EB]">Driver Lic.</span> • {{ $d->full_name }}</span>
                        <span class="text-[#667085] tabular-nums">{{ $d->licence_expiry->format('d M Y') }}</span>
                    </a>
                @endforeach
                @if($expiringInsurance->isEmpty() && $expiringLicences->isEmpty() && $serviceDueVehicles->isEmpty() && $expiringDriverLicences->isEmpty())
                    <p class="py-8 text-center text-[#059669]">All compliance documents and services are up to date.</p>
                @endif
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card p-5 lg:col-span-4 min-w-0">
            <h3 class="text-[14.5px] font-semibold text-[#181D23] mb-3">Quick Actions</h3>
            <div class="grid grid-cols-2 gap-2">
                @php
                    $actions = [
                        ['New Booking', route('admin.bookings.create'), 'bookings.create'],
                        ['Add Vehicle', route('admin.vehicles.create'), 'vehicles.manage'],
                        ['Add Customer', route('admin.customers.create'), 'customers.manage'],
                        ['Handover', $firstHandoverBooking ? route('admin.handovers.create', $firstHandoverBooking) : route('admin.bookings.index', ['status' => 'confirmed']), 'handovers.manage'],
                        ['Vehicle Return', $firstActiveBooking ? route('admin.returns.create', $firstActiveBooking) : route('admin.bookings.index', ['status' => 'active']), 'returns.manage'],
                        ['Record Payment', route('admin.payments.index'), 'payments.record'],
                        ['Invoices', route('admin.invoices.index'), 'invoices.manage'],
                        ['Record Expense', route('admin.expenses.index'), 'expenses.create'],
                    ];
                @endphp
                @foreach($actions as [$label, $url, $perm])
                    @if(auth()->user()->hasPermission($perm))
                        <a href="{{ $url }}" class="flex items-center justify-between rounded-[9px] border border-[#E5E7EB] bg-[#F9FAFB] px-3 py-2 text-[12.5px] font-medium text-[#181D23] hover:bg-[#181D23] hover:text-white hover:border-[#181D23] transition">
                            <span class="truncate">{{ $label }}</span>
                            <svg class="h-3.5 w-3.5 shrink-0 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const revCtx = document.getElementById('revenueChart');
    if (revCtx && window.Chart) {
        const currency = @json(currency_code());
        new Chart(revCtx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'Rental Revenue (' + currency + ')',
                        data: @json($chartRevenue),
                        backgroundColor: '#181D23',
                        borderRadius: 5,
                        barPercentage: 0.72,
                    },
                    {
                        label: 'Expenses (' + currency + ')',
                        data: @json($chartExpenses),
                        backgroundColor: '#CBD5E1',
                        borderRadius: 5,
                        barPercentage: 0.72,
                    },
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#FFFFFF',
                        titleColor: '#181D23',
                        bodyColor: '#475467',
                        borderColor: '#E5E7EB',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (item) => ` ${item.dataset.label}: ${currency} ${Number(item.raw || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#667085', font: { family: 'Inter', size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#F1F3F5' },
                        ticks: { color: '#667085', font: { family: 'Inter', size: 11 } }
                    }
                }
            }
        });
    }
});
</script>
@endpush
