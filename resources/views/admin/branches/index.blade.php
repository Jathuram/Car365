@extends('layouts.admin')
@section('title', 'Branches')
@section('header', 'Branch Management')
@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('admin.branches.store') }}" class="card p-5 grid gap-3 sm:grid-cols-4 items-end">
        @csrf
        <div class="sm:col-span-4"><h2 class="text-sm font-bold text-[#181D23]">Add New Branch</h2></div>
        <div><label class="form-label">Name *</label><input name="name" required class="form-input"></div>
        <div><label class="form-label">Code *</label><input name="code" required class="form-input" placeholder="GAL-01"></div>
        <div><label class="form-label">City *</label><input name="city" required class="form-input"></div>
        <div><label class="form-label">Phone *</label><input name="phone" required class="form-input"></div>
        <div class="sm:col-span-2"><label class="form-label">Address *</label><input name="address" required class="form-input"></div>
        <div><label class="form-label">Manager</label><input name="manager_name" class="form-input"></div>
        <div><label class="form-label">Hours</label><input name="opening_hours" value="08:00 - 20:00" class="form-input"></div>
        <div><button class="btn-accent">+ Create Branch</button></div>
    </form>

    <div class="grid gap-4 md:grid-cols-3">
        @foreach($branches as $b)
            <div class="card p-5 space-y-2" x-data="{ editing: false }">
                <div class="flex justify-between items-start">
                    <div><span class="rounded bg-[#F4F5F7] px-2 py-0.5 text-[10px] font-bold text-[#181D23]">{{ $b->code }}</span><h3 class="mt-1 font-bold text-[#181D23]">{{ $b->name }}</h3></div>
                    <x-status-badge :status="$b->is_active ? 'active_ok' : 'inactive'">{{ $b->is_active ? 'Active' : 'Inactive' }}</x-status-badge>
                </div>
                <p class="text-xs text-[#475467]">{{ $b->address }} ({{ $b->city }})</p>
                <p class="text-xs font-semibold">{{ $b->phone }} • {{ $b->opening_hours }}</p>
                <div class="pt-3 border-t border-[#E5E7EB] flex items-center justify-between text-xs text-[#667085]">
                    <div class="flex gap-3">
                        <span><strong>{{ $b->vehicles_count }}</strong> cars</span>
                        <span><strong>{{ $b->users_count }}</strong> staff</span>
                        <span><strong>{{ $b->pickup_bookings_count }}</strong> bks</span>
                    </div>
                    <button @click="editing = !editing" class="font-semibold text-[#181D23] hover:underline">Edit</button>
                </div>
                <form x-show="editing" x-cloak method="POST" action="{{ route('admin.branches.update', $b) }}" class="pt-3 border-t border-[#E5E7EB] space-y-2 text-xs">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $b->name }}" required class="form-input text-xs py-1">
                    <input name="code" value="{{ $b->code }}" required class="form-input text-xs py-1">
                    <input name="city" value="{{ $b->city }}" required class="form-input text-xs py-1">
                    <input name="phone" value="{{ $b->phone }}" required class="form-input text-xs py-1">
                    <input name="address" value="{{ $b->address }}" required class="form-input text-xs py-1">
                    <input name="opening_hours" value="{{ $b->opening_hours }}" class="form-input text-xs py-1">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" @checked($b->is_active)> Active</label>
                    <button class="btn-primary text-xs w-full">Update Branch</button>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
