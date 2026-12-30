@extends('layouts.admin')

@section('title', 'Travel Destinations')
@section('header', 'Travel Destinations')
@section('breadcrumb', 'Website Management / Travel Destinations')

@section('content')
@include('admin.website.partials.cms-toolbar', [
    'title' => 'Explore Sri Lanka — Travel Destinations',
    'subtitle' => 'Manage destination photographs, titles, subtitles, ordering, and visibility in the editorial travel grid.',
    'hasDrafts' => $hasDrafts,
])

<div class="space-y-4">
    @foreach($items as $item)
        <form method="POST" action="{{ route('admin.website.items.update', $item) }}" enctype="multipart/form-data" class="card p-5">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <div class="lg:col-span-4">
                    @include('admin.website.partials.media-selector', [
                        'label' => 'Destination Photograph',
                        'mediaFieldName' => 'media_asset_id',
                        'uploadFieldName' => 'photo_upload',
                        'altFieldName' => 'photo_alt',
                        'currentAsset' => $item->media,
                        'library' => $library,
                        'aspectClass' => 'h-36',
                    ])
                </div>
                <div class="lg:col-span-8 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="label">Destination Name *</label>
                            <input type="text" name="title" value="{{ $item->title }}" required class="input h-9">
                        </div>
                        <div>
                            <label class="label">Short Highlight Tag</label>
                            <input type="text" name="tag" value="{{ $item->tag }}" placeholder="e.g. Highland Tea Country" class="input h-9">
                        </div>
                    </div>

                    <div>
                        <label class="label">Short Description</label>
                        <input type="text" name="description" value="{{ $item->description }}" placeholder="Travel notes or recommended vehicle type" class="input h-9">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label class="label">Link URL</label>
                            <input type="text" name="cta_url" value="{{ $item->cta_url ?: '/transfers' }}" class="input h-9">
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="w-24">
                                <label class="label">Order</label>
                                <input type="number" name="sort_order" value="{{ $item->sort_order }}" min="0" class="input h-9">
                            </div>
                            <label class="mt-5 inline-flex items-center gap-2 text-[13px] text-[#343D48] cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" {{ $item->is_active ? 'checked' : '' }} class="rounded border-[#D1D5DB] text-[#181D23]">
                                Active
                            </label>
                        </div>
                        <div class="flex items-center justify-end gap-2">
                            <button type="submit" class="btn-primary h-9 px-3.5 text-[12.5px]">Save</button>
                            <button type="button" onclick="if(confirm('Remove this destination?')) document.getElementById('del-dest-{{ $item->id }}').submit();" class="btn-secondary h-9 px-3 text-[12.5px] text-[#DC2626]">Delete</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        <form id="del-dest-{{ $item->id }}" method="POST" action="{{ route('admin.website.items.destroy', $item) }}" class="hidden">@csrf @method('DELETE')</form>
    @endforeach
</div>

<form method="POST" action="{{ route('admin.website.items.store') }}" enctype="multipart/form-data" class="mt-6 card p-5">
    @csrf
    <input type="hidden" name="type" value="destination">
    <h2 class="text-[15px] font-semibold text-[#181D23] mb-4">Add Travel Destination</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="label">Destination Name *</label>
            <input type="text" name="title" required placeholder="e.g. Trincomalee" class="input h-9">
        </div>
        <div>
            <label class="label">Highlight Tag</label>
            <input type="text" name="tag" placeholder="e.g. East Coast Beaches" class="input h-9">
        </div>
        <div>
            <label class="label">Link URL</label>
            <input type="text" name="cta_url" value="/transfers" class="input h-9">
        </div>
        <div class="md:col-span-3">
            <label class="label">Short Description</label>
            <input type="text" name="description" placeholder="e.g. Pigeon Island & coastal scenic drives" class="input h-9">
        </div>
        <div class="md:col-span-2">
            <label class="label">Upload Genuine Destination Photograph</label>
            <input type="file" name="photo_upload" accept=".jpg,.jpeg,.png,.webp" class="input h-9 pt-1.5 text-[12px]">
        </div>
        <div class="flex items-end justify-end gap-3">
            <div class="w-24">
                <label class="label">Order</label>
                <input type="number" name="sort_order" value="{{ $items->count() + 1 }}" min="0" class="input h-9">
            </div>
            <input type="hidden" name="is_active" value="1">
            <button type="submit" class="btn-primary h-9">Add Destination</button>
        </div>
    </div>
</form>
@endsection
