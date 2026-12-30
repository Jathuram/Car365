@extends('layouts.admin')
@section('title', 'Expenses')
@section('header', 'Expense Management')
@section('content')
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2">
        <x-stat-card label="Approved Expenses (Filtered)" :value="money($totalApproved)" color="rose" />
        <x-stat-card label="Pending Approval" :value="money($totalPending)" color="amber" />
    </div>
    @if(auth()->user()->hasPermission('expenses.create'))
        <form method="POST" action="{{ route('admin.expenses.store') }}" enctype="multipart/form-data" class="card p-5 grid sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div class="sm:col-span-4"><h2 class="text-sm font-bold text-[#181D23]">Record Expense</h2></div>
            <div><label class="form-label">Category *</label><select name="category_id" required class="form-input">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Branch *</label><select name="branch_id" required class="form-input">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Vehicle (Optional)</label><select name="vehicle_id" class="form-input"><option value="">General</option>@foreach($vehicles as $v)<option value="{{ $v->id }}">{{ $v->registration_number }}</option>@endforeach</select></div>
            <div><label class="form-label">Date *</label><input type="date" name="expense_date" value="{{ today()->toDateString() }}" required class="form-input"></div>
            <div class="sm:col-span-2"><label class="form-label">Title *</label><input name="title" required class="form-input"></div>
            <div><label class="form-label">Amount (LKR) *</label><input type="number" step="0.01" name="amount" required class="form-input"></div>
            <div><label class="form-label">Method</label><select name="payment_method" class="form-input"><option value="cash">Cash</option><option value="bank_transfer">Bank Transfer</option><option value="card">Card</option></select></div>
            <div class="sm:col-span-2"><label class="form-label">Attachment (Receipt)</label><input type="file" name="attachment" class="form-input"></div>
            <button class="btn-accent">+ Save Expense</button>
        </form>
    @endif
    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB] text-xs">
            <thead class="bg-slate-50"><tr><th class="th">Ref #</th><th class="th">Date</th><th class="th">Category</th><th class="th">Title</th><th class="th">Branch / Vehicle</th><th class="th">Amount</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @foreach($expenses as $e)
                    <tr>
                        <td class="td font-bold">{{ $e->expense_number }}</td>
                        <td class="td">{{ $e->expense_date->format('d M Y') }}</td>
                        <td class="td">{{ $e->category?->name }}</td>
                        <td class="td font-semibold">{{ $e->title }}</td>
                        <td class="td">{{ $e->branch?->name }} {{ $e->vehicle ? '/ ' . $e->vehicle->registration_number : '' }}</td>
                        <td class="td font-bold">{{ money($e->amount) }}</td>
                        <td class="td"><x-status-badge :status="$e->status" /></td>
                        <td class="td text-right space-x-2">
                            @if($e->attachment_path)<a href="{{ route('admin.expenses.attachment', $e) }}" class="text-[#181D23] hover:underline">File</a>@endif
                            @if($e->status === 'pending' && auth()->user()->hasPermission('expenses.approve'))
                                <form method="POST" action="{{ route('admin.expenses.status', $e) }}" class="inline">@csrf<button name="status" value="approved" class="text-[#059669] font-semibold hover:underline">Approve</button></form>
                                <form method="POST" action="{{ route('admin.expenses.status', $e) }}" class="inline">@csrf<button name="status" value="rejected" class="text-[#DC2626] font-semibold hover:underline">Reject</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $expenses->links() }}
    @if(auth()->user()->hasPermission('expenses.approve'))
        <form method="POST" action="{{ route('admin.expenses.categories.store') }}" class="card p-5 grid sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div class="sm:col-span-4"><h3 class="text-sm font-bold text-[#181D23]">Add Expense Category</h3></div>
            <input name="name" placeholder="Category Name" required class="form-input">
            <input name="code" placeholder="CODE" required class="form-input">
            <input name="description" placeholder="Description" class="form-input">
            <button class="btn-secondary text-xs">+ Add Category</button>
        </form>
    @endif
</div>
@endsection
