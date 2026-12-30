@extends('layouts.auth')
@section('title', 'Set New Password')
@section('container_width', 'max-w-[430px]')
@section('content')
<div class="card overflow-hidden shadow-[0_8px_28px_rgba(24,29,35,0.06)]">
    <div class="border-b border-[#E5E7EB] px-7 py-6 text-center bg-white">
        <img src="{{ asset('images/car365-logo.png') }}" alt="Car365 Logo" class="mx-auto mb-3 h-12 w-auto object-contain">
        <h1 class="text-[20px] font-semibold text-[#181D23]">Choose a New Password</h1>
    </div>
    <form method="POST" action="{{ route('password.update') }}" class="p-7 space-y-4 bg-white">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="form-label">Email Address</label>
            <input name="email" type="email" value="{{ old('email', $email) }}" required class="form-input">
        </div>
        <div>
            <label class="form-label">New Password</label>
            <input name="password" type="password" required class="form-input">
        </div>
        <div>
            <label class="form-label">Confirm Password</label>
            <input name="password_confirmation" type="password" required class="form-input">
        </div>
        <button type="submit" class="btn-primary w-full h-10">Reset Password</button>
    </form>
</div>
@endsection
