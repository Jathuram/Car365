@extends('layouts.auth')
@section('title', 'Sign In')
@section('container_width', 'max-w-[430px]')
@section('content')
<div class="card overflow-hidden shadow-[0_8px_28px_rgba(24,29,35,0.06)]">
    <div class="border-b border-[#E5E7EB] px-7 py-6 text-center bg-white">
        <a href="{{ route('home') }}" class="inline-block">
            <img src="{{ asset('images/car365-logo.png') }}" alt="Car365 Logo" class="mx-auto mb-3 h-14 w-auto object-contain">
        </a>
        <h1 class="text-[20px] font-semibold tracking-tight text-[#181D23]">Sign in to {{ company_name() }}</h1>
        <p class="mt-1 text-[13px] text-[#667085]">Access your bookings, driver trips, or fleet console</p>
    </div>
    <form method="POST" action="{{ route('login.attempt') }}" class="p-7 space-y-4 bg-white">
        @csrf
        <div>
            <label class="form-label" for="email">Email Address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="form-input" placeholder="you@example.com">
        </div>
        <div>
            <div class="flex items-center justify-between mb-1">
                <label class="form-label mb-0" for="password">Password</label>
                <a href="{{ route('password.request') }}" class="text-[12px] font-medium text-[#2563EB] hover:underline">Forgot password?</a>
            </div>
            <input id="password" name="password" type="password" required class="form-input" placeholder="Enter password">
        </div>
        <label class="flex items-center gap-2 text-[13px] text-[#475467] cursor-pointer">
            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-[#D1D5DB] text-[#181D23] focus:ring-[#181D23]">
            Keep me signed in
        </label>
        <button type="submit" class="btn-primary w-full h-10 text-[13.5px]">Sign In</button>
        <p class="text-center text-[13px] text-[#667085] pt-1">
            New customer? <a href="{{ route('register') }}" class="font-semibold text-[#181D23] hover:underline">Create an account</a>
        </p>
    </form>
</div>
@endsection
