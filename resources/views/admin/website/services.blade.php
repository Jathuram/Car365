@extends('layouts.admin')

@section('title', 'Website Services')
@section('header', 'Services')
@section('breadcrumb', 'Website Management / Services')

@section('content')
@include('admin.website.partials.cms-toolbar', [
    'title' => 'Rental Services Management',
    'subtitle' => 'Manage service cards, descriptions, ordering, photographs, and visibility on the homepage and Services page.',
    'hasDrafts' => $hasDrafts,
])

<!-- Existing Services List -->
<div class="space-y-4">
    @foreach($items as $item)
        <form method="POST" action="{{ route('admin.website.items.update', $item) }}" enctype="multipart/form-data" class="card p-5">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <div class="lg:col-span-4">
                    @include('admin.website.partials.media-selector', [
                        'label' => 'Service Photograph',
                        'mediaFieldName' => 'media_asset_id',
                        'uploadFieldName' => 'photo_upload',
                        'altFieldName' => 'photo_alt',
                        'currentAsset' => $item->media,
                        'library' => $library,
                        'aspectClass' => 'h-36',
                    ])
                </div>
                <div class="lg:col-span-8 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="label">Service Title *</label>
                            <input type="text" name="title" value="{{ $item->title }}" required class="input h-9">
                        </div>
                        <div>
                            <label class="label">Tag / Display Group</label>
                            <input type="text" name="tag" value="{{ $item->tag }}" placeholder="Featured or Standard" class="input h-9">
                        </div>
                    </div>

                    <div>
                        <label class="label">Description</label>
                        <textarea name="description" rows="2" class="input h-auto py-2">{{ $item->description }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                        <div>
                            <label class="label">CTA Button Label</label>
                            <input type="text" name="cta_text" value="{{ $item->cta_text }}" placeholder="Explore Service" class="input h-9">
                        </div>
                        <div>
                            <label class="label">Target Link URL</label>
                            <input type="text" name="cta_url" value="{{ $item->cta_url }}" placeholder="/vehicles" class="input h-9">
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
                            <button type="submit" class="btn-primary h-9 px-3.5 text-[12.5px]">Save Service</button>
                            <button type="button" onclick="if(confirm('Remove this service?')) document.getElementById('del-srv-{{ $item->id }}').submit();" class="btn-secondary h-9 px-3 text-[12.5px] text-[#DC2626]">Delete</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        <form id="del-srv-{{ $item->id }}" method="POST" action="{{ route('admin.website.items.destroy', $item) }}" class="hidden">@csrf @method('DELETE')</form>
    @endforeach
</div>

<!-- Add New Service -->
<form method="POST" action="{{ route('admin.website.items.store') }}" enctype="multipart/form-data" class="mt-6 card p-5">
    @csrf
    <input type="hidden" name="type" value="service">
    <h2 class="text-[15px] font-semibold text-[#181D23] mb-4">Add New Service</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="label">Service Title *</label>
            <input type="text" name="title" required placeholder="e.g. Wedding Car Hire" class="input h-9">
        </div>
        <div>
            <label class="label">Tag / Group</label>
            <input type="text" name="tag" placeholder="e.g. Featured or Standard" class="input h-9">
        </div>
        <div>
            <label class="label">Link URL</label>
            <input type="text" name="cta_url" value="/services" class="input h-9">
        </div>
        <div>
            <label class="label">CTA Button Label</label>
            <input type="text" name="cta_text" value="Learn More" class="input h-9">
        </div>
        <div class="md:col-span-2">
            <label class="label">Description</label>
            <textarea name="description" rows="2" placeholder="Concise factual description of the service..." class="input h-auto py-2"></textarea>
        </div>
        <div class="md:col-span-2">
            <label class="label">Upload Service Photograph (optional)</label>
            <input type="file" name="photo_upload" accept=".jpg,.jpeg,.png,.webp" class="input h-9 pt-1.5 text-[12px]">
        </div>
        <div class="flex items-end justify-end gap-3">
            <div class="w-24">
                <label class="label">Order</label>
                <input type="number" name="sort_order" value="{{ $items->count() + 1 }}" min="0" class="input h-9">
            </div>
            <input type="hidden" name="is_active" value="1">
            <button type="submit" class="btn-primary h-9">Add Service</button>
        </div>
    </div>
</form>
@endsection
