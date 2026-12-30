@extends('layouts.admin')
@section('title', $vehicle->exists ? 'Edit Vehicle' : 'Add Vehicle')
@section('header', $vehicle->exists ? 'Edit ' . $vehicle->registration_number : 'Add New Vehicle')
@section('content')
<form method="POST" action="{{ $vehicle->exists ? route('admin.vehicles.update', $vehicle) : route('admin.vehicles.store') }}" enctype="multipart/form-data" class="space-y-5 w-full">
    @csrf
    @if($vehicle->exists) @method('PUT') @endif

    <div class="card p-6 grid gap-4 sm:grid-cols-3">
        <div class="sm:col-span-3"><h2 class="text-sm font-bold text-[#181D23]">Basic Information</h2></div>
        <div><label class="form-label">Registration # *</label><input name="registration_number" value="{{ old('registration_number', $vehicle->registration_number) }}" required class="form-input"></div>
        <div><label class="form-label">Display Name *</label><input name="name" value="{{ old('name', $vehicle->name) }}" required class="form-input" placeholder="Toyota Aqua Hybrid"></div>
        <div><label class="form-label">Status *</label><select name="status" class="form-input">@foreach(\App\Models\Vehicle::STATUSES as $st)<option value="{{ $st }}" @selected(old('status', $vehicle->status ?: 'available')===$st)>{{ ucfirst($st) }}</option>@endforeach</select></div>
        <div><label class="form-label">Brand *</label><input name="brand" value="{{ old('brand', $vehicle->brand) }}" required class="form-input"></div>
        <div><label class="form-label">Model *</label><input name="model" value="{{ old('model', $vehicle->model) }}" required class="form-input"></div>
        <div><label class="form-label">Year *</label><input type="number" name="year" value="{{ old('year', $vehicle->year ?: date('Y')) }}" required class="form-input"></div>
        <div><label class="form-label">Branch *</label><select name="branch_id" required class="form-input">@foreach($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $vehicle->branch_id)==$b->id)>{{ $b->name }}</option>@endforeach</select></div>
        <div><label class="form-label">Category *</label><select name="category_id" required class="form-input">@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $vehicle->category_id)==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label class="form-label">Color *</label><input name="color" value="{{ old('color', $vehicle->color) }}" required class="form-input"></div>
        <div><label class="form-label">Transmission *</label><select name="transmission" class="form-input"><option value="automatic" @selected(old('transmission',$vehicle->transmission)==='automatic')>Automatic</option><option value="manual" @selected(old('transmission',$vehicle->transmission)==='manual')>Manual</option></select></div>
        <div><label class="form-label">Fuel Type *</label><select name="fuel_type" class="form-input">@foreach(['petrol','diesel','hybrid','electric'] as $ft)<option value="{{ $ft }}" @selected(old('fuel_type',$vehicle->fuel_type)===$ft)>{{ ucfirst($ft) }}</option>@endforeach</select></div>
        <div><label class="form-label">Seats *</label><input type="number" name="seats" value="{{ old('seats', $vehicle->seats ?: 5) }}" required class="form-input"></div>
        <div><label class="form-label">Chassis Number *</label><input name="chassis_number" value="{{ old('chassis_number', $vehicle->chassis_number) }}" required class="form-input"></div>
        <div><label class="form-label">Engine Number</label><input name="engine_number" value="{{ old('engine_number', $vehicle->engine_number) }}" class="form-input"></div>
        <div><label class="form-label">Current Mileage (km) *</label><input type="number" name="current_mileage" value="{{ old('current_mileage', $vehicle->current_mileage ?: 0) }}" required class="form-input"></div>
    </div>

    <div class="card p-6 grid gap-4 sm:grid-cols-3">
        <div class="sm:col-span-3"><h2 class="text-sm font-bold text-[#181D23]">Rates &amp; Mileage Policy ({{ currency_code() }})</h2></div>
        <div><label class="form-label">Hourly Rate</label><input type="number" step="0.01" name="hourly_rate" value="{{ old('hourly_rate', $vehicle->hourly_rate ?: 0) }}" class="form-input"></div>
        <div><label class="form-label">Daily Rate *</label><input type="number" step="0.01" name="daily_rate" value="{{ old('daily_rate', $vehicle->daily_rate) }}" required class="form-input"></div>
        <div><label class="form-label">Weekly Rate</label><input type="number" step="0.01" name="weekly_rate" value="{{ old('weekly_rate', $vehicle->weekly_rate ?: 0) }}" class="form-input"></div>
        <div><label class="form-label">Monthly Rate</label><input type="number" step="0.01" name="monthly_rate" value="{{ old('monthly_rate', $vehicle->monthly_rate ?: 0) }}" class="form-input"></div>
        <div><label class="form-label">Security Deposit *</label><input type="number" step="0.01" name="security_deposit" value="{{ old('security_deposit', $vehicle->security_deposit ?: 0) }}" required class="form-input"></div>
        <div><label class="form-label">Included km / Day *</label><input type="number" name="included_mileage_per_day" value="{{ old('included_mileage_per_day', $vehicle->included_mileage_per_day ?: 100) }}" required class="form-input"></div>
        <div><label class="form-label">Extra km Rate *</label><input type="number" step="0.01" name="extra_km_rate" value="{{ old('extra_km_rate', $vehicle->extra_km_rate ?: 80) }}" required class="form-input"></div>
        <div><label class="form-label">Late Return / Hour *</label><input type="number" step="0.01" name="late_return_hourly_rate" value="{{ old('late_return_hourly_rate', $vehicle->late_return_hourly_rate ?: 1000) }}" required class="form-input"></div>
    </div>

    <div class="card p-6 grid gap-4 sm:grid-cols-3">
        <div class="sm:col-span-3"><h2 class="text-sm font-bold text-[#181D23]">Ownership, Compliance &amp; Media</h2></div>
        <div><label class="form-label">Ownership</label><select name="ownership_type" class="form-input">@foreach(['company','leased','partner'] as $ot)<option value="{{ $ot }}" @selected(old('ownership_type',$vehicle->ownership_type)===$ot)>{{ ucfirst($ot) }}</option>@endforeach</select></div>
        <div><label class="form-label">Owner Name</label><input name="owner_name" value="{{ old('owner_name', $vehicle->owner_name) }}" class="form-input"></div>
        <div><label class="form-label">Insurance Provider</label><input name="insurance_provider" value="{{ old('insurance_provider', $vehicle->insurance_provider) }}" class="form-input"></div>
        <div><label class="form-label">Insurance Policy #</label><input name="insurance_policy_no" value="{{ old('insurance_policy_no', $vehicle->insurance_policy_no) }}" class="form-input"></div>
        <div><label class="form-label">Insurance Expiry</label><input type="date" name="insurance_expiry" value="{{ old('insurance_expiry', $vehicle->insurance_expiry?->format('Y-m-d')) }}" class="form-input"></div>
        <div><label class="form-label">Revenue Licence Expiry</label><input type="date" name="revenue_licence_expiry" value="{{ old('revenue_licence_expiry', $vehicle->revenue_licence_expiry?->format('Y-m-d')) }}" class="form-input"></div>
        <div><label class="form-label">Service Due Date</label><input type="date" name="service_due_date" value="{{ old('service_due_date', $vehicle->service_due_date?->format('Y-m-d')) }}" class="form-input"></div>
        <div><label class="form-label">Service Due Mileage</label><input type="number" name="service_due_mileage" value="{{ old('service_due_mileage', $vehicle->service_due_mileage) }}" class="form-input"></div>
        <div><label class="form-label">Primary Image</label><input type="file" name="primary_image_file" accept="image/*" class="form-input"></div>
        <div class="sm:col-span-2"><label class="form-label">Features (comma separated)</label><input name="features" value="{{ old('features', $vehicle->features) }}" class="form-input" placeholder="AC, Bluetooth, Reverse Camera, Airbags"></div>
        <div><label class="form-label">Gallery Photos</label><input type="file" name="gallery[]" multiple accept="image/*" class="form-input"></div>
        <div class="sm:col-span-3 flex items-center gap-2"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $vehicle->is_featured))><span class="text-sm text-[#343D48]">Feature this vehicle on the public homepage</span></div>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="btn-accent px-6">Save Vehicle</button>
        <a href="{{ route('admin.vehicles.index') }}" class="btn-secondary">Cancel</a>
    </div>
</form>
@endsection
