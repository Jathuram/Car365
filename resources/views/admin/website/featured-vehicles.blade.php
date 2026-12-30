@extends('layouts.admin')

@section('title', 'Featured Vehicles')
@section('header', 'Featured Vehicles')
@section('breadcrumb', 'Website Management / Featured Vehicles')

@section('content')
@include('admin.website.partials.cms-toolbar', [
    'title' => 'Featured Vehicles Display',
    'subtitle' => 'Select which fleet vehicles appear in the Homepage Featured Fleet section and replace vehicle photographs directly.',
    'hasDrafts' => $hasDrafts,
])

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#E5E7EB] text-[13px]">
            <thead class="bg-[#F9FAFB] text-[11.5px] font-semibold uppercase tracking-wider text-[#667085]">
                <tr>
                    <th class="px-4 py-3 text-left">Vehicle</th>
                    <th class="px-4 py-3 text-left">Category &amp; Branch</th>
                    <th class="px-4 py-3 text-right">Daily Rate</th>
                    <th class="px-4 py-3 text-left">Featured &amp; Primary Photo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E5E7EB] bg-white">
                @foreach($vehicles as $v)
                    <tr class="hover:bg-[#F9FAFB]">
                        <td class="px-4 py-3.5 align-top">
                            <div class="flex items-center gap-3">
                                <img src="{{ $v->image_url }}" alt="{{ $v->name }}" class="h-14 w-20 rounded-[8px] border border-[#E5E7EB] object-cover shrink-0 bg-[#F1F3F5]">
                                <div>
                                    <p class="font-semibold text-[#181D23]">{{ $v->name }}</p>
                                    <p class="text-[12px] text-[#667085]">{{ $v->registration_number }} • {{ $v->year }}</p>
                                    <a href="{{ route('admin.vehicles.edit', $v) }}" class="text-[11.5px] font-medium text-[#2563EB] hover:underline">Edit Full Vehicle</a>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 align-top text-[#475467]">
                            <p class="font-medium text-[#181D23]">{{ $v->category?->name ?? '—' }}</p>
                            <p class="text-[12px] text-[#667085]">{{ $v->branch?->name ?? '—' }}</p>
                        </td>
                        <td class="px-4 py-3.5 align-top text-right font-semibold tabular-nums text-[#181D23]">
                            {{ money($v->daily_rate) }}
                        </td>
                        <td class="px-4 py-3.5 align-top">
                            <form method="POST" action="{{ route('admin.website.featured-vehicles.update', $v) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                                @csrf
                                <label class="inline-flex items-center gap-2 rounded-md border border-[#E5E7EB] bg-[#F9FAFB] px-3 py-1.5 text-[12.5px] font-medium text-[#181D23] cursor-pointer">
                                    <input type="checkbox" name="is_featured" value="1" {{ $v->is_featured ? 'checked' : '' }} class="rounded border-[#D1D5DB] text-[#181D23]">
                                    Featured on Homepage
                                </label>
                                <input type="file" name="photo_upload" accept=".jpg,.jpeg,.png,.webp" class="w-52 rounded-[8px] border border-[#E5E7EB] bg-white px-2 py-1 text-[12px] text-[#475467]" title="Replace vehicle photograph">
                                <select name="media_asset_id" class="input h-8 w-44 text-[12px]">
                                    <option value="">Or pick from Library...</option>
                                    @foreach($library as $asset)
                                        <option value="{{ $asset->id }}">{{ \Illuminate\Support\Str::limit($asset->title, 28) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-primary h-8 px-3 text-[12px]">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
