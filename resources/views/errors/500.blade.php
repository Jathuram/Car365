@extends('layouts.app')
@section('title', 'Server Error')
@section('content')
<div class="mx-auto max-w-md px-4 py-20 text-center">
    <div class="card p-8 space-y-4">
        <p class="text-[36px] font-bold text-[#DC2626] tabular-nums">500</p>
        <h1 class="text-[18px] font-semibold text-[#181D23]">Unexpected Server Error</h1>
        <p class="text-[13px] text-[#667085]">Something went wrong while processing your request. Please try again shortly.</p>
        <div class="flex justify-center gap-2 pt-2">
            <a href="{{ url()->previous() }}" class="btn-secondary">Go Back</a>
            <a href="{{ route('home') }}" class="btn-primary">Home</a>
        </div>
    </div>
</div>
@endsection
