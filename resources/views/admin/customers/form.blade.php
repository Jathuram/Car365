@extends('layouts.admin')
@section('title', $customer->exists ? 'Edit Customer' : 'Register Customer')
@section('header', $customer->exists ? 'Edit ' . $customer->full_name : 'Register New Customer')
@section('content')
<form method="POST" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}" enctype="multipart/form-data" class="card p-6 w-full space-y-4" x-data="{
    dupWarning: '',
    async checkDup() {
        @if($customer->exists) return; @endif
        const idNum = $refs.id_number?.value || '';
        const email = $refs.email?.value || '';
        if (!idNum && !email) { this.dupWarning = ''; return; }
        try {
            const res = await fetch('{{ route('admin.customers.check-duplicate') }}?id_number=' + encodeURIComponent(idNum) + '&email=' + encodeURIComponent(email));
            const data = await res.json();
            this.dupWarning = data.duplicate ? ('Possible duplicate found: ' + data.customer.full_name + ' (' + data.customer.customer_code + ' — ' + data.customer.id_number + ')') : '';
        } catch(e) {}
    }
}">
    @csrf
    @if($customer->exists) @method('PUT') @endif
    <div x-show="dupWarning" x-cloak class="rounded-lg border border-[#D1D5DB] bg-[#F4F5F7] px-4 py-2.5 text-xs font-semibold text-[#181D23]" x-text="dupWarning"></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2"><label class="form-label">Full Name *</label><input name="full_name" value="{{ old('full_name', $customer->full_name) }}" required class="form-input"></div>
        <div><label class="form-label">Email *</label><input x-ref="email" @blur="checkDup()" name="email" type="email" value="{{ old('email', $customer->email) }}" required class="form-input"></div>
        <div><label class="form-label">Phone *</label><input name="phone" value="{{ old('phone', $customer->phone) }}" required class="form-input"></div>
        <div><label class="form-label">ID Type *</label><select name="id_type" class="form-input"><option value="nic" @selected(old('id_type',$customer->id_type)==='nic')>NIC</option><option value="passport" @selected(old('id_type',$customer->id_type)==='passport')>Passport</option></select></div>
        <div><label class="form-label">NIC / Passport # *</label><input x-ref="id_number" @blur="checkDup()" name="id_number" value="{{ old('id_number', $customer->id_number) }}" required class="form-input"></div>
        <div><label class="form-label">Driving Licence #</label><input name="driving_licence_no" value="{{ old('driving_licence_no', $customer->driving_licence_no) }}" class="form-input"></div>
        <div><label class="form-label">Licence Expiry</label><input type="date" name="licence_expiry" value="{{ old('licence_expiry', $customer->licence_expiry?->format('Y-m-d')) }}" class="form-input"></div>
        <div><label class="form-label">Branch</label><select name="branch_id" class="form-input"><option value="">None</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id',$customer->branch_id)==$b->id)>{{ $b->name }}</option>@endforeach</select></div>
        <div><label class="form-label">City</label><input name="city" value="{{ old('city', $customer->city) }}" class="form-input"></div>
        <div class="sm:col-span-2"><label class="form-label">Address</label><input name="address" value="{{ old('address', $customer->address) }}" class="form-input"></div>
        <div><label class="form-label">Emergency Contact Name</label><input name="emergency_contact_name" value="{{ old('emergency_contact_name', $customer->emergency_contact_name) }}" class="form-input"></div>
        <div><label class="form-label">Emergency Contact Phone</label><input name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $customer->emergency_contact_phone) }}" class="form-input"></div>
        <div class="sm:col-span-2"><label class="form-label">Internal Notes</label><textarea name="internal_notes" rows="2" class="form-input">{{ old('internal_notes', $customer->internal_notes) }}</textarea></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_verified" value="1" @checked(old('is_verified', $customer->is_verified))> Identity &amp; Licence Verified</label>
    </div>
    <div class="flex gap-3"><button class="btn-accent px-6">Save Customer</button><a href="{{ route('admin.customers.index') }}" class="btn-secondary">Cancel</a></div>
</form>
@endsection
