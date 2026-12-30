@extends('layouts.admin')
@section('title', 'Driving Permits')
@section('header', 'Driving Permit Applications')
@section('breadcrumb', 'Storefront / Driving Permits')
@section('content')
<div class="card overflow-x-auto">
    <table class="w-full divide-y divide-[#E5E7EB]">
        <thead>
            <tr>
                <th class="th">Ref #</th>
                <th class="th">Applicant</th>
                <th class="th">Passport &amp; Licence</th>
                <th class="th">Arrival / Delivery</th>
                <th class="th text-right">Fee</th>
                <th class="th">Docs</th>
                <th class="th">Status</th>
                <th class="th text-right">Update</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#F1F3F5]">
            @forelse($permits as $p)
                <tr class="hover:bg-[#F9FAFB]">
                    <td class="td font-mono font-semibold text-[12px] whitespace-nowrap">{{ $p->reference_number }}</td>
                    <td class="td">
                        <p class="font-semibold text-[#181D23]">{{ $p->full_name }}</p>
                        <p class="text-[11.5px] text-[#667085]">{{ $p->email }} • {{ $p->phone }}</p>
                    </td>
                    <td class="td text-[12px]">
                        <p>{{ $p->nationality }} • {{ $p->passport_number }}</p>
                        <p class="text-[#667085]">Lic: {{ $p->home_licence_number }} ({{ $p->licence_country }})</p>
                    </td>
                    <td class="td text-[12px]">
                        <p class="font-medium">{{ $p->arrival_date->format('d M Y') }}</p>
                        <p class="text-[#667085] capitalize">{{ str_replace('_', ' ', $p->delivery_method) }}</p>
                    </td>
                    <td class="td text-right font-semibold tabular-nums whitespace-nowrap">{{ money($p->total_fee) }}</td>
                    <td class="td text-[12px] space-x-2 whitespace-nowrap">
                        @if($p->passport_file_path)<a href="{{ route('admin.permits.file', [$p, 'passport']) }}" class="text-[#2563EB] hover:underline">Passport</a>@endif
                        @if($p->licence_file_path)<a href="{{ route('admin.permits.file', [$p, 'licence']) }}" class="text-[#2563EB] hover:underline">Licence</a>@endif
                        @if(!$p->passport_file_path && !$p->licence_file_path)<span class="text-[#9CA3AF]">—</span>@endif
                    </td>
                    <td class="td"><x-status-badge :status="$p->status" /></td>
                    <td class="td text-right whitespace-nowrap">
                        @if(auth()->user()->hasPermission('bookings.manage'))
                            <form method="POST" action="{{ route('admin.permits.update', $p) }}" class="inline-flex items-center gap-1.5">
                                @csrf
                                <select name="status" class="form-input h-8 w-28 text-[12px]">
                                    @foreach(['pending', 'verified', 'issued', 'delivered', 'rejected'] as $st)
                                        <option value="{{ $st }}" @selected($p->status === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                                <button class="btn-secondary h-8 min-h-0 px-2.5 text-[11.5px]">Save</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="td text-center py-8 text-[#667085]">No driving permit applications submitted yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $permits->links() }}</div>
@endsection
