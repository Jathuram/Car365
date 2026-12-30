@extends('layouts.admin')
@section('title', 'Maintenance')
@section('header', 'Vehicle Maintenance & Suppliers')
@section('content')
<div class="space-y-6">
    @if(auth()->user()->hasPermission('maintenance.manage'))
        <form method="POST" action="{{ route('admin.maintenance.store') }}" class="card p-5 grid sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div class="sm:col-span-4"><h2 class="text-sm font-bold text-[#181D23]">Schedule Maintenance / Repair (Blocks Bookings)</h2></div>
            <div><label class="form-label">Vehicle *</label><select name="vehicle_id" required class="form-input">@foreach($vehicles as $v)<option value="{{ $v->id }}">{{ $v->registration_number }} — {{ $v->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Type *</label><select name="type" class="form-input"><option value="scheduled">Scheduled Service</option><option value="preventive">Preventive</option><option value="repair">Repair</option><option value="inspection">Inspection</option><option value="accident">Accident</option></select></div>
            <div><label class="form-label">Supplier</label><select name="supplier_id" class="form-input"><option value="">Internal</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Status *</label><select name="status" class="form-input"><option value="scheduled">Scheduled</option><option value="in_progress">In Progress</option><option value="completed">Completed</option></select></div>
            <div class="sm:col-span-2"><label class="form-label">Title *</label><input name="title" required class="form-input" placeholder="e.g., 40,000km Full Service"></div>
            <div><label class="form-label">Start Date/Time *</label><input type="datetime-local" name="start_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="form-input"></div>
            <div><label class="form-label">End Date/Time *</label><input type="datetime-local" name="end_at" value="{{ now()->addDay()->format('Y-m-d\TH:i') }}" required class="form-input"></div>
            <div><label class="form-label">Labor Cost</label><input type="number" step="0.01" name="labor_cost" value="0" class="form-input"></div>
            <div><label class="form-label">Parts Cost</label><input type="number" step="0.01" name="parts_cost" value="0" class="form-input"></div>
            <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="block_bookings" value="1" checked> Block overlapping bookings</label>
            <button class="btn-accent">+ Save Record</button>
        </form>
    @endif

    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB] text-xs">
            <thead class="bg-slate-50"><tr><th class="th">Ref #</th><th class="th">Vehicle</th><th class="th">Title</th><th class="th">Supplier</th><th class="th">Period</th><th class="th">Total Cost</th><th class="th">Status</th><th class="th">Update</th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @foreach($records as $m)
                    <tr>
                        <td class="td font-bold">{{ $m->reference_no }}</td>
                        <td class="td">{{ $m->vehicle?->registration_number }}</td>
                        <td class="td font-semibold">{{ $m->title }}<br><span class="text-[#9CA3AF] capitalize">{{ $m->type }}</span></td>
                        <td class="td">{{ $m->supplier?->name ?? 'Internal' }}</td>
                        <td class="td">{{ $m->start_at->format('d M') }} → {{ $m->end_at->format('d M Y') }}</td>
                        <td class="td font-bold">{{ money($m->total_cost) }}</td>
                        <td class="td"><x-status-badge :status="$m->status" /></td>
                        <td class="td">
                            @if(auth()->user()->hasPermission('maintenance.manage') && !in_array($m->status,['completed','cancelled']))
                                <form method="POST" action="{{ route('admin.maintenance.status', $m) }}" class="flex gap-1">@csrf
                                    @if($m->status === 'scheduled')<button name="status" value="in_progress" class="btn-secondary text-[11px] px-2 py-1">Start</button>@endif
                                    <button name="status" value="completed" class="btn-primary text-[11px] px-2 py-1">Complete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $records->links() }}

    @if(auth()->user()->hasPermission('maintenance.manage'))
        <div class="grid gap-5 lg:grid-cols-2 items-start">
            <div class="card p-5 space-y-4">
                <form method="POST" action="{{ route('admin.suppliers.store') }}" class="grid grid-cols-2 gap-2">
                    @csrf
                    <h3 class="col-span-2 text-sm font-bold text-[#181D23]">Suppliers &amp; Workshops</h3>
                    <input name="name" placeholder="Supplier Name" required class="form-input">
                    <input name="phone" placeholder="Phone" required class="form-input">
                    <select name="category" class="form-input"><option value="workshop">Workshop</option><option value="parts">Parts</option><option value="insurance">Insurance</option><option value="cleaning">Cleaning</option></select>
                    <button class="btn-secondary text-xs">+ Add Supplier</button>
                </form>
                <ul class="divide-y divide-[#E5E7EB] text-xs">
                    @foreach($suppliers as $sup)
                        <li class="py-1.5 flex justify-between items-center">
                            <span><strong>{{ $sup->name }}</strong> ({{ $sup->category }}) — {{ $sup->phone }}</span>
                            <form method="POST" action="{{ route('admin.suppliers.toggle', $sup) }}">@csrf<button class="underline font-semibold {{ $sup->is_active ? 'text-[#059669]' : 'text-[#DC2626]' }}">{{ $sup->is_active ? 'Active' : 'Disabled' }}</button></form>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="card p-5">
                <h3 class="text-sm font-bold text-[#181D23] mb-2">Upcoming Preventive Service Reminders</h3>
                <ul class="divide-y divide-[#E5E7EB] text-xs">
                    @foreach($schedules->take(8) as $s)
                        <li class="py-2 flex flex-wrap justify-between items-center gap-2">
                            <span><strong>{{ $s->vehicle?->registration_number }}</strong> — {{ $s->title }} <span class="text-[#9CA3AF]">({{ $s->next_due_date?->format('d M Y') }} / {{ number_format($s->next_due_mileage ?? 0) }} km)</span></span>
                            <form method="POST" action="{{ route('admin.maintenance.schedules.complete', $s) }}">@csrf<button class="text-[#059669] font-semibold hover:underline">Mark Done</button></form>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</div>
@endsection
