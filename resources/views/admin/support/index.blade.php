@extends('layouts.admin')
@section('title', 'Reviews & Support')
@section('header', 'Customer Reviews & Support Tickets')
@section('content')
<div class="space-y-6">
    <div class="card p-5 space-y-4">
        <h2 class="text-sm font-bold text-[#181D23]">Support Tickets</h2>
        <div class="space-y-3">
            @forelse($tickets as $t)
                <div class="rounded-lg border border-[#E5E7EB] p-4 space-y-2 text-xs">
                    <div class="flex justify-between items-center">
                        <span class="font-bold text-[#181D23]">{{ $t->ticket_number }} — {{ $t->subject }} <span class="text-[#9CA3AF]">({{ $t->contact_name }} / {{ $t->contact_email }})</span></span>
                        <x-status-badge :status="$t->status" />
                    </div>
                    <p class="text-[#475467]">{{ $t->message }}</p>
                    <form method="POST" action="{{ route('admin.support.reply', $t) }}" class="flex flex-wrap gap-2 pt-2 border-t border-[#E5E7EB]">
                        @csrf
                        <input name="admin_reply" value="{{ $t->admin_reply }}" placeholder="Write support reply..." required class="form-input flex-1 min-w-[200px]">
                        <select name="status" class="form-input w-36"><option value="in_progress">In Progress</option><option value="resolved" selected>Resolved</option><option value="closed">Closed</option></select>
                        <button class="btn-primary text-xs">Send Reply</button>
                    </form>
                </div>
            @empty
                <p class="text-[#9CA3AF] text-xs">No support tickets.</p>
            @endforelse
        </div>
    </div>

    <div class="card p-5 space-y-3">
        <h2 class="text-sm font-bold text-[#181D23]">Customer Reviews Moderation</h2>
        <table class="w-full divide-y divide-[#E5E7EB] text-xs">
            <thead class="bg-slate-50"><tr><th class="th">Customer</th><th class="th">Vehicle</th><th class="th">Rating</th><th class="th">Comment</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @foreach($reviews as $rev)
                    <tr><td class="td">{{ $rev->customer?->full_name }}</td><td class="td">{{ $rev->vehicle?->name }}</td><td class="td text-[#181D23]">{{ str_repeat('★', $rev->rating) }}</td><td class="td">{{ $rev->comment }}</td><td class="td"><x-status-badge :status="$rev->is_approved ? 'approved' : 'pending'" /></td><td class="td"><form method="POST" action="{{ route('admin.reviews.toggle', $rev) }}">@csrf<button class="text-[#181D23] font-semibold hover:underline">{{ $rev->is_approved ? 'Hide' : 'Approve' }}</button></form></td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
