@extends('layouts.app')
@section('title', 'Driver Portal')
@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-[#181D23]">Driver Trip Portal — {{ $driver->full_name }}</h1>
        <p class="text-sm text-[#667085]">Code: {{ $driver->driver_code }} • Licence: {{ $driver->licence_number }} (Exp: {{ $driver->licence_expiry->format('d M Y') }}) • Status: <x-status-badge :status="$driver->status" /></p>
    </div>
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Upcoming Trips" :value="$upcomingCount" color="amber" />
        <x-stat-card label="Active Trip" :value="$activeCount" color="blue" />
        <x-stat-card label="Completed Trips" :value="$completedCount" color="emerald" />
    </div>
    <div class="space-y-4">
        @forelse($assignments as $a)
            <div class="card p-5 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-bold text-[#181D23]">{{ $a->booking->booking_number }} — {{ $a->vehicle->name }} ({{ $a->vehicle->registration_number }})</p>
                        <p class="text-xs text-[#667085]">Customer: {{ $a->booking->customer->full_name }} ({{ $a->booking->customer->phone }}) • {{ $a->start_at->format('d M Y H:i') }} → {{ $a->end_at->format('d M Y H:i') }}</p>
                    </div>
                    <x-status-badge :status="$a->status" />
                </div>
                <div class="grid gap-4 md:grid-cols-2 pt-3 border-t border-[#E5E7EB]">
                    @if(in_array($a->status, ['assigned', 'started']))
                        <form method="POST" action="{{ route('driver.assignments.status', $a) }}" class="space-y-2">
                            @csrf
                            <p class="text-xs font-bold uppercase text-[#667085]">Update Trip Status</p>
                            <div class="flex gap-2">
                                <input type="number" name="start_mileage" placeholder="Start km" value="{{ $a->start_mileage }}" class="form-input">
                                <input type="number" name="end_mileage" placeholder="End km" value="{{ $a->end_mileage }}" class="form-input">
                            </div>
                            <button name="status" value="{{ $a->status === 'assigned' ? 'started' : 'completed' }}" class="btn-accent text-xs">
                                {{ $a->status === 'assigned' ? 'Start Trip' : 'Complete Trip' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('driver.assignments.expenses', $a) }}" class="space-y-2">
                            @csrf
                            <p class="text-xs font-bold uppercase text-[#667085]">Record Trip Expense</p>
                            <div class="grid grid-cols-2 gap-2">
                                <select name="category_id" required class="form-input">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                                <input name="amount" type="number" step="0.01" placeholder="Amount (LKR)" required class="form-input">
                                <input name="title" placeholder="Fuel / Toll / Parking" required class="form-input">
                                <input name="expense_date" type="date" value="{{ today()->toDateString() }}" required class="form-input">
                            </div>
                            <button type="submit" class="btn-secondary text-xs">Add Expense</button>
                        </form>
                    @else
                        <p class="text-xs text-[#667085]">Allowance: <strong>{{ money($a->allowance_amount) }}</strong> • Trip Expenses Logged: <strong>{{ money($a->trip_expenses_total) }}</strong></p>
                    @endif
                </div>
            </div>
        @empty
            <div class="card p-8 text-center text-sm text-[#667085]">No trips assigned to you yet.</div>
        @endforelse
    </div>
    {{ $assignments->links() }}
</div>
@endsection
