@extends('layouts.app')
@section('title', 'Support Requests')
@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    <h1 class="text-2xl font-extrabold text-[#181D23]">Support Requests</h1>
    <div class="card p-6">
        <form method="POST" action="{{ route('customer.support.store') }}" class="grid gap-4 sm:grid-cols-3">
            @csrf
            <div class="sm:col-span-2"><label class="form-label">Subject *</label><input name="subject" required class="form-input"></div>
            <div>
                <label class="form-label">Priority</label>
                <select name="priority" class="form-input"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option><option value="low">Low</option></select>
            </div>
            <div class="sm:col-span-2">
                <label class="form-label">Related Booking</label>
                <select name="booking_id" class="form-input">
                    <option value="">General Inquiry</option>
                    @foreach($bookings as $b)<option value="{{ $b->id }}">{{ $b->booking_number }}</option>@endforeach
                </select>
            </div>
            <div class="sm:col-span-3"><label class="form-label">Message *</label><textarea name="message" rows="3" required class="form-input"></textarea></div>
            <div><button type="submit" class="btn-primary">Submit Ticket</button></div>
        </form>
    </div>
    <div class="space-y-3">
        @forelse($tickets as $t)
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <p class="font-bold text-[#181D23]">{{ $t->ticket_number }} — {{ $t->subject }}</p>
                    <x-status-badge :status="$t->status" />
                </div>
                <p class="mt-2 text-sm text-[#475467]">{{ $t->message }}</p>
                @if($t->admin_reply)
                    <div class="mt-3 rounded-lg bg-slate-50 border border-[#E5E7EB] p-3 text-xs text-[#343D48]">
                        <strong class="text-[#181D23]">Support Reply:</strong> {{ $t->admin_reply }}
                    </div>
                @endif
            </div>
        @empty
            <p class="card p-6 text-center text-sm text-[#667085]">No support requests yet.</p>
        @endforelse
    </div>
    {{ $tickets->links() }}
</div>
@endsection
