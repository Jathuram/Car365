@extends('layouts.admin')
@section('title', 'Audit Logs')
@section('header', 'System Audit Logs')
@section('content')
<div class="space-y-4">
    <form method="GET" class="card p-4 flex flex-wrap gap-3">
        <input name="q" value="{{ request('q') }}" placeholder="Search description..." class="form-input w-64">
        <select name="module" class="form-input w-44"><option value="">All Modules</option>@foreach($modules as $m)<option value="{{ $m }}" @selected(request('module')===$m)>{{ ucfirst($m) }}</option>@endforeach</select>
        <select name="action" class="form-input w-44"><option value="">All Actions</option>@foreach(['create','update','delete','login','logout','register','status_change','payment','refund','reversal','handover','return','permission_change','backup','download','verify','transfer'] as $act)<option value="{{ $act }}" @selected(request('action')===$act)>{{ ucfirst(str_replace('_',' ',$act)) }}</option>@endforeach</select>
        <button class="btn-primary">Filter</button>
    </form>
    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB] text-xs">
            <thead class="bg-slate-50"><tr><th class="th">Timestamp</th><th class="th">User</th><th class="th">Module</th><th class="th">Action</th><th class="th">Description</th><th class="th">IP</th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @foreach($logs as $log)
                    <tr>
                        <td class="td whitespace-nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="td font-semibold">{{ $log->user?->name ?? 'System' }}</td>
                        <td class="td capitalize">{{ $log->module }}</td>
                        <td class="td uppercase font-semibold">{{ $log->action }}</td>
                        <td class="td">{{ $log->description }}</td>
                        <td class="td font-mono text-[#9CA3AF]">{{ $log->ip_address }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
