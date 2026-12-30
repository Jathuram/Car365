@extends('layouts.app')
@section('title', 'Customer Profile')
@section('content')
<div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-extrabold text-[#181D23] mb-6">My Customer Profile</h1>
    <form method="POST" action="{{ route('customer.profile.update') }}" class="card p-6 space-y-4">
        @csrf @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="form-label">Full Name *</label><input name="full_name" value="{{ old('full_name', $customer->full_name) }}" required class="form-input"></div>
            <div><label class="form-label">Phone *</label><input name="phone" value="{{ old('phone', $customer->phone) }}" required class="form-input"></div>
            <div><label class="form-label">Alternate Phone</label><input name="alternate_phone" value="{{ old('alternate_phone', $customer->alternate_phone) }}" class="form-input"></div>
            <div><label class="form-label">Driving Licence #</label><input name="driving_licence_no" value="{{ old('driving_licence_no', $customer->driving_licence_no) }}" class="form-input"></div>
            <div><label class="form-label">Licence Expiry</label><input name="licence_expiry" type="date" value="{{ old('licence_expiry', $customer->licence_expiry?->format('Y-m-d')) }}" class="form-input"></div>
            <div><label class="form-label">City</label><input name="city" value="{{ old('city', $customer->city) }}" class="form-input"></div>
            <div><label class="form-label">Address</label><input name="address" value="{{ old('address', $customer->address) }}" class="form-input"></div>
            <div><label class="form-label">Emergency Contact Name</label><input name="emergency_contact_name" value="{{ old('emergency_contact_name', $customer->emergency_contact_name) }}" class="form-input"></div>
            <div><label class="form-label">Emergency Contact Phone</label><input name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $customer->emergency_contact_phone) }}" class="form-input"></div>
        </div>
        <div class="flex justify-between items-center pt-2">
            <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-[#343D48] hover:underline">Change Password &rarr;</a>
            <button type="submit" class="btn-primary">Save Changes</button>
        </div>
    </form>
</div>
@endsection
