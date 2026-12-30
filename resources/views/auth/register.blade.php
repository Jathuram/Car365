@extends('layouts.auth')
@section('title', 'Customer Registration')
@section('container_width', 'max-w-[660px]')
@section('content')
<div class="card overflow-hidden shadow-[0_8px_28px_rgba(24,29,35,0.06)]">
    <div class="border-b border-[#E5E7EB] px-7 py-5 flex flex-wrap items-center justify-between gap-4 bg-white">
        <div>
            <h1 class="text-[20px] font-semibold tracking-tight text-[#181D23]">Create Customer Account</h1>
            <p class="mt-0.5 text-[13px] text-[#667085]">Reserve vehicles online, view invoices, and upload documents securely.</p>
        </div>
        <img src="{{ asset('images/car365-logo.png') }}" alt="Car365 Logo" class="h-11 w-auto object-contain">
    </div>
    <form method="POST" action="{{ route('register.store') }}" class="p-7 space-y-4 bg-white">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="form-label">Full Name <span class="text-[#DC2626]">*</span></label>
                <input name="name" value="{{ old('name') }}" required class="form-input" placeholder="As shown on NIC / Passport">
            </div>
            <div>
                <label class="form-label">Email Address <span class="text-[#DC2626]">*</span></label>
                <input name="email" type="email" value="{{ old('email') }}" required class="form-input">
            </div>
            <div>
                <label class="form-label">Phone Number <span class="text-[#DC2626]">*</span></label>
                <input name="phone" value="{{ old('phone') }}" required class="form-input" placeholder="+94 77 123 4567">
            </div>
            <div>
                <label class="form-label">ID Type <span class="text-[#DC2626]">*</span></label>
                <select name="id_type" required class="form-input">
                    <option value="nic" @selected(old('id_type')==='nic')>NIC (National Identity Card)</option>
                    <option value="passport" @selected(old('id_type')==='passport')>Passport</option>
                </select>
            </div>
            <div>
                <label class="form-label">NIC / Passport Number <span class="text-[#DC2626]">*</span></label>
                <input name="id_number" value="{{ old('id_number') }}" required class="form-input" placeholder="921234567V">
            </div>
            <div>
                <label class="form-label">Driving Licence Number</label>
                <input name="driving_licence_no" value="{{ old('driving_licence_no') }}" class="form-input">
            </div>
            <div>
                <label class="form-label">Licence Expiry Date</label>
                <input name="licence_expiry" type="date" value="{{ old('licence_expiry') }}" class="form-input">
            </div>
            <div>
                <label class="form-label">City</label>
                <input name="city" value="{{ old('city') }}" class="form-input">
            </div>
            <div>
                <label class="form-label">Address</label>
                <input name="address" value="{{ old('address') }}" class="form-input">
            </div>
            <div>
                <label class="form-label">Password <span class="text-[#DC2626]">*</span></label>
                <input name="password" type="password" required class="form-input">
            </div>
            <div>
                <label class="form-label">Confirm Password <span class="text-[#DC2626]">*</span></label>
                <input name="password_confirmation" type="password" required class="form-input">
            </div>
        </div>
        <button type="submit" class="btn-primary w-full h-10 text-[13.5px]">Create Account</button>
        <p class="text-center text-[13px] text-[#667085] pt-1">Already registered? <a href="{{ route('login') }}" class="font-semibold text-[#181D23] hover:underline">Sign In</a></p>
    </form>
</div>
@endsection
