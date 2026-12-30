@extends('layouts.admin')
@section('title', 'Users & Roles')
@section('header', 'Users, Roles & Permissions')
@section('breadcrumb', 'Administration / Users & Roles')
@section('content')
<div class="space-y-5">
    <form method="POST" action="{{ route('admin.users.store') }}" class="card p-5 grid sm:grid-cols-6 gap-3 items-end">
        @csrf
        <div class="sm:col-span-6"><h2 class="text-[14px] font-semibold text-[#181D23]">Create Staff / User Account</h2></div>
        <input name="name" placeholder="Full Name" required class="form-input">
        <input name="email" type="email" placeholder="Email" required class="form-input">
        <select name="role_id" required class="form-input">@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
        <select name="branch_id" class="form-input"><option value="">All Branches</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
        <input name="password" type="password" placeholder="Password (min 8)" required class="form-input">
        <button class="btn-primary">+ Add User</button>
    </form>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] px-5 py-3">
            <div>
                <h2 class="text-[14px] font-semibold text-[#181D23]">System Users</h2>
                <p class="text-[12px] text-[#667085]">Ordered by role hierarchy (Super Administrator → Customer)</p>
            </div>
            <form method="GET" class="flex items-center gap-2">
                <select name="role_id" onchange="this.form.submit()" class="form-input h-8 w-52 text-[12px]">
                    <option value="">All Roles</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" @selected(request('role_id') == $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
                @if(request()->filled('role_id'))
                    <a href="{{ route('admin.users.index') }}" class="btn-secondary min-h-0 h-8 px-2.5 text-[12px]">Reset</a>
                @endif
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-[#E5E7EB]">
                <thead>
                    <tr>
                        <th class="th">Name</th>
                        <th class="th">Email</th>
                        <th class="th">Role</th>
                        <th class="th">Branch</th>
                        <th class="th">Last Login</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse($users as $u)
                        <tr x-data="{ editing: false }" class="hover:bg-[#F9FAFB]">
                            <td class="td font-semibold text-[#181D23]">{{ $u->name }}</td>
                            <td class="td text-[#475467]">{{ $u->email }}</td>
                            <td class="td font-medium text-[#343D48]">{{ $u->role?->name }}</td>
                            <td class="td text-[#475467]">{{ $u->branch?->name ?? 'All Branches' }}</td>
                            <td class="td text-[12px] text-[#667085]">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="td">
                                <x-status-badge :status="$u->is_active ? 'active_ok' : 'inactive'">{{ $u->is_active ? 'Active' : 'Inactive' }}</x-status-badge>
                            </td>
                            <td class="td text-right space-x-3 whitespace-nowrap">
                                <button type="button" @click="editing = !editing" class="text-[12px] font-medium text-[#181D23] hover:text-[#2563EB]">Edit</button>
                                <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="inline">@csrf<button class="text-[12px] font-medium hover:underline {{ $u->is_active ? 'text-[#DC2626]' : 'text-[#059669]' }}">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button></form>
                                <form x-show="editing" x-cloak method="POST" action="{{ route('admin.users.update', $u) }}" class="mt-2.5 p-2.5 bg-[#F9FAFB] rounded-lg border border-[#E5E7EB] flex flex-wrap gap-2 justify-end text-left">
                                    @csrf @method('PUT')
                                    <input name="name" value="{{ $u->name }}" required class="form-input h-8 w-40 text-[12px]">
                                    <select name="role_id" class="form-input h-8 w-44 text-[12px]">@foreach($roles as $r)<option value="{{ $r->id }}" @selected($u->role_id==$r->id)>{{ $r->name }}</option>@endforeach</select>
                                    <select name="branch_id" class="form-input h-8 w-40 text-[12px]"><option value="">All Branches</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected($u->branch_id==$b->id)>{{ $b->name }}</option>@endforeach</select>
                                    <input name="password" type="password" placeholder="New password (opt)" class="form-input h-8 w-44 text-[12px]">
                                    <button class="btn-primary min-h-0 h-8 px-3 text-[12px]">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="td text-center py-8 text-[#667085]">No users found for this role.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card p-5 space-y-4">
        <h2 class="text-[15px] font-semibold text-[#181D23]">Role Permission Matrix</h2>
        @foreach($roles->whereNotIn('slug', ['super_admin', 'customer']) as $role)
            <form method="POST" action="{{ route('admin.roles.permissions', $role) }}" class="rounded-lg border border-[#E5E7EB] p-4 space-y-3">
                @csrf
                <div class="flex justify-between items-center"><h3 class="text-[14px] font-semibold text-[#181D23]">{{ $role->name }}</h3><button class="btn-primary min-h-0 h-8 px-3 text-[12px]">Save {{ $role->name }} Permissions</button></div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[12px] text-[#343D48]">
                    @foreach($permissions as $module => $perms)
                        @foreach($perms as $perm)
                            <label class="flex items-center gap-1.5">
                                <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" @checked($role->permissions->contains('id', $perm->id))>
                                <span>{{ $perm->name }}</span>
                            </label>
                        @endforeach
                    @endforeach
                </div>
            </form>
        @endforeach
    </div>
</div>
@endsection
