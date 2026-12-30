@extends('layouts.admin')
@section('title', 'Database Backups')
@section('header', 'Database Backups (Private Storage)')
@section('content')
<div class="space-y-5 w-full">
    <form method="POST" action="{{ route('admin.backups.create') }}" class="card p-5 flex flex-wrap items-end gap-3">
        @csrf
        <div class="flex-1 min-w-[200px]"><label class="form-label">Backup Note</label><input name="notes" placeholder="Before major rate update..." class="form-input"></div>
        <button class="btn-accent">Create Secure Backup Now</button>
    </form>
    <div class="card p-4 bg-[#F4F5F7] border-[#E5E7EB] text-xs text-[#181D23]">
        <strong>Security &amp; Restoration:</strong> Backups are stored exclusively in private disk storage (<code>storage/app/private/backups</code>) and are never publicly reachable by URL. To restore a SQL dump, download it and run <code>mysql -u root car_rental_system &lt; backup_file.sql</code> on the server after verifying your target database.
    </div>
    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB] text-xs">
            <thead class="bg-slate-50"><tr><th class="th">Filename</th><th class="th">Size</th><th class="th">Created By</th><th class="th">Date</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($backups as $b)
                    <tr>
                        <td class="td font-mono font-semibold">{{ $b->filename }}</td>
                        <td class="td">{{ number_format($b->file_size / 1024, 1) }} KB</td>
                        <td class="td">{{ $b->creator?->name ?? 'System' }}</td>
                        <td class="td">{{ $b->created_at->format('d M Y H:i') }}</td>
                        <td class="td"><x-status-badge :status="$b->status" /></td>
                        <td class="td text-right">@if($b->status === 'completed')<a href="{{ route('admin.backups.download', $b) }}" class="text-[#181D23] font-semibold hover:underline">Download</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td text-center py-8 text-[#9CA3AF]">No backups created yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
