@extends('layouts.admin')

@section('title', 'Website Customer Reviews')
@section('header', 'Customer Reviews')
@section('breadcrumb', 'Website Management / Customer Reviews')

@section('content')
@include('admin.website.partials.cms-toolbar', [
    'title' => 'Customer Reviews Moderation',
    'subtitle' => 'Approve genuine customer feedback and choose which verified reviews appear on the public homepage.',
    'hasDrafts' => $hasDrafts,
])

<div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-[10px] border border-[#E5E7EB] bg-white px-4 py-3 text-[13px]">
    <p class="text-[#475467]">
        Homepage Reviews Section is currently
        <span class="font-semibold {{ $showReviews ? 'text-[#059669]' : 'text-[#667085]' }}">{{ $showReviews ? 'Visible' : 'Hidden' }}</span>
        (automatically hides if zero approved featured reviews exist).
    </p>
    <a href="{{ route('admin.website.settings') }}" class="text-[12.5px] font-medium text-[#2563EB] hover:underline">Manage Section Visibility</a>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#E5E7EB] text-[13px]">
            <thead class="bg-[#F9FAFB] text-[11.5px] font-semibold uppercase tracking-wider text-[#667085]">
                <tr>
                    <th class="px-4 py-3 text-left">Customer &amp; Vehicle</th>
                    <th class="px-4 py-3 text-left">Rating &amp; Comment</th>
                    <th class="px-4 py-3 text-left">Date</th>
                    <th class="px-4 py-3 text-right">Website Display Controls</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E5E7EB] bg-white">
                @forelse($reviews as $review)
                    <tr class="hover:bg-[#F9FAFB]">
                        <td class="px-4 py-3.5 align-top">
                            <p class="font-semibold text-[#181D23]">{{ $review->customer?->full_name ?? 'Customer' }}</p>
                            <p class="text-[12px] text-[#667085]">{{ $review->vehicle?->name ?? 'Vehicle' }}</p>
                            @if($review->booking)
                                <p class="text-[11px] text-[#9CA3AF]">{{ $review->booking->booking_number }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 align-top max-w-md">
                            <span class="inline-flex items-center rounded bg-[#ECFDF5] px-2 py-0.5 text-[11.5px] font-semibold text-[#059669]">{{ $review->rating }} / 5</span>
                            <p class="mt-1.5 text-[#343D48] leading-relaxed">{{ $review->comment }}</p>
                        </td>
                        <td class="px-4 py-3.5 align-top text-[#667085] whitespace-nowrap">
                            {{ $review->created_at?->format('d M Y') }}
                        </td>
                        <td class="px-4 py-3.5 align-top text-right">
                            <form method="POST" action="{{ route('admin.website.reviews.update', $review) }}" class="inline-flex flex-wrap items-center justify-end gap-3">
                                @csrf
                                <label class="inline-flex items-center gap-1.5 text-[12.5px] text-[#343D48] cursor-pointer">
                                    <input type="checkbox" name="is_approved" value="1" {{ $review->is_approved ? 'checked' : '' }} class="rounded border-[#D1D5DB] text-[#181D23]">
                                    Approved
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-[12.5px] text-[#343D48] cursor-pointer">
                                    <input type="checkbox" name="is_featured" value="1" {{ $review->is_featured ? 'checked' : '' }} class="rounded border-[#D1D5DB] text-[#181D23]">
                                    Featured on Home
                                </label>
                                <button type="submit" class="btn-primary h-8 px-3 text-[12px]">Update</button>
                                <button type="button" onclick="if(confirm('Delete this review permanently?')) document.getElementById('del-rev-{{ $review->id }}').submit();" class="btn-secondary h-8 px-2.5 text-[12px] text-[#DC2626]">Delete</button>
                            </form>
                            <form id="del-rev-{{ $review->id }}" method="POST" action="{{ route('admin.website.reviews.destroy', $review) }}" class="hidden">@csrf @method('DELETE')</form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-[#667085]">No customer reviews submitted yet. Verified reviews appear here once customers review completed bookings.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($reviews->hasPages())
        <div class="border-t border-[#E5E7EB] px-4 py-3">{{ $reviews->links() }}</div>
    @endif
</div>
@endsection
