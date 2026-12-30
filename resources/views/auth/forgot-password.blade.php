@extends('layouts.auth')
@section('title', 'Forgot Password')
@section('container_width', 'max-w-[430px]')
@section('content')
<div class="card overflow-hidden shadow-[0_8px_28px_rgba(24,29,35,0.06)]">
    <div class="border-b border-[#E5E7EB] px-7 py-6 text-center bg-white">
        <img src="{{ asset('images/car365-logo.png') }}" alt="Car365 Logo" class="mx-auto mb-3 h-12 w-auto object-contain">
        <h1 class="text-[20px] font-semibold text-[#181D23]">Reset Your Password</h1>
        <p class="mt-1 text-[13px] text-[#667085]">Enter your account email to generate a password reset link.</p>
    </div>
    <div class="p-7 bg-white">
        @if(session('reset_preview_url'))
            <div class="mb-4 rounded-lg bg-[#F4F5F7] border border-[#E5E7EB] p-3 text-xs text-[#343D48] break-all">
                <strong>Local Dev Preview Link:</strong> <a class="underline" href="{{ session('reset_preview_url') }}">{{ session('reset_preview_url') }}</a>
            </div>
        @endif
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label class="form-label">Email Address</label>
                <input name="email" type="email" value="{{ old('email') }}" required autofocus class="form-input" placeholder="you@example.com">
            </div>
            <button type="submit" class="btn-primary w-full h-10">Send Reset Link</button>
            <a href="{{ route('login') }}" class="block text-center text-[13px] font-medium text-[#667085] hover:text-[#181D23]">Back to Sign In</a>
        </form>
    </div>
</div>
@endsection
