@extends('layouts.app')
@section('title', 'Access Denied')
@section('content')
<div class="mx-auto max-w-md px-4 py-20 text-center">
    <div class="card p-8 space-y-4">
        <p class="text-[36px] font-bold text-[#181D23] tabular-nums">403</p>
        <h1 class="text-[18px] font-semibold text-[#181D23]">Access Forbidden</h1>
        <p class="text-[13px] text-[#667085]">{{ $exception->getMessage() ?: 'You do not have permission to view this page.' }}</p>
        <div class="flex justify-center gap-2 pt-2">
            <a href="{{ url()->previous() }}" class="btn-secondary">Go Back</a>
            <a href="{{ route('home') }}" class="btn-primary">Home</a>
        </div>
    </div>
</div>
@endsection
