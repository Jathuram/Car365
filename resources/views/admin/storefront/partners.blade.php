@extends('layouts.admin')
@section('title', 'Fleet Partners')
@section('header', 'Partner Vehicle Inquiries')
@section('breadcrumb', 'Storefront / Partners')
@section('content')
<div class="card overflow-x-auto">
    <table class="w-full divide-y divide-[#E5E7EB]">
        <thead>
            <tr><th class="th">Ref #</th><th class="th">Owner</th><th class="th">Vehicle</th><th class="th">City</th><th class="th text-right">Expected Monthly</th><th class="th">Status</th><th class="th text-right">Update</th></tr>
        </thead>
        <tbody class="divide-y divide-[#F1F3F5]">
            @forelse($inquiries as $inq)
                <tr class="hover:bg-[#F9FAFB]">
                    <td class="td font-mono font-semibold text-[12px]">{{ $inq->reference_number }}</td>
                    <td class="td"><p class="font-semibold text-[#181D23]">{{ $inq->full_name }}</p><p class="text-[11.5px] text-[#667085]">{{ $inq->email }} • {{ $inq->phone }}</p></td>
                    <td class="td"><p class="font-medium">{{ $inq->vehicle_make_model }} ({{ $inq->vehicle_year }})</p><p class="text-[11.5px] text-[#667085]">{{ $inq->vehicle_category }} {{ $inq->registration_number ? '• ' . $inq->registration_number : '' }}</p></td>
                    <td class="td text-[12px]">{{ $inq->city }}</td>
                    <td class="td text-right tabular-nums">{{ $inq->expected_monthly_rate ? money($inq->expected_monthly_rate) : '—' }}</td>
                    <td class="td"><x-status-badge :status="$inq->status" /></td>
                    <td class="td text-right">
                        <form method="POST" action="{{ route('admin.partners.update', $inq) }}" class="inline-flex items-center gap-1.5">
                            @csrf
                            <select name="status" class="form-input h-8 w-28 text-[11.5px]">
                                @foreach(['pending', 'reviewing', 'approved', 'rejected'] as $st)
                                    <option value="{{ $st }}" @selected($inq->status === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            <button class="btn-secondary h-8 min-h-0 px-2.5 text-[11.5px]">Save</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="td text-center py-8 text-[#667085]">No partner inquiries yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $inquiries->links() }}</div>
@endsection
