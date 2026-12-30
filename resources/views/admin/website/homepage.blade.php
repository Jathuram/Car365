@extends('layouts.admin')

@section('title', 'Homepage & Hero Banners')
@section('header', 'Homepage & Hero Banners')
@section('breadcrumb', 'Website Management / Homepage & Hero Banners')

@section('content')
@include('admin.website.partials.cms-toolbar', [
    'title' => 'Homepage & Hero Banners',
    'subtitle' => 'Manage hero headlines, call-to-action buttons, desktop/mobile hero photographs, and promotional hero slides.',
    'hasDrafts' => $hasDrafts,
])

<form method="POST" action="{{ route('admin.website.homepage.save') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Hero Copy & CTA Controls -->
        <div class="lg:col-span-7 card p-5 space-y-4">
            <div class="border-b border-[#E5E7EB] pb-3">
                <h2 class="text-[15px] font-semibold text-[#181D23]">Primary Hero Content</h2>
                <p class="text-[12px] text-[#667085]">Displayed above the fold on the Car365 public homepage.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="label">Eyebrow Tagline</label>
                    <input type="text" name="hero_eyebrow" value="{{ old('hero_eyebrow', $contents['hero_eyebrow']['value'] ?? 'Car365 • Sri Lanka Vehicle Rentals') }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Main Headline *</label>
                    <input type="text" name="hero_heading" required value="{{ old('hero_heading', $contents['hero_heading']['value'] ?? 'Your Journey. Your Car. Your Freedom.') }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Supporting Description *</label>
                    <textarea name="hero_description" rows="3" required class="input h-auto py-2">{{ old('hero_description', $contents['hero_description']['value'] ?? '') }}</textarea>
                </div>

                <div>
                    <label class="label">Primary Button Label *</label>
                    <input type="text" name="hero_primary_cta_text" required value="{{ old('hero_primary_cta_text', $contents['hero_primary_cta_text']['value'] ?? 'Explore Our Fleet') }}" class="input">
                </div>
                <div>
                    <label class="label">Primary Button URL *</label>
                    <input type="text" name="hero_primary_cta_url" required value="{{ old('hero_primary_cta_url', $contents['hero_primary_cta_url']['value'] ?? '/vehicles') }}" class="input">
                </div>

                <div>
                    <label class="label">Secondary Button Label *</label>
                    <input type="text" name="hero_secondary_cta_text" required value="{{ old('hero_secondary_cta_text', $contents['hero_secondary_cta_text']['value'] ?? 'Book Now') }}" class="input">
                </div>
                <div>
                    <label class="label">Secondary Button URL *</label>
                    <input type="text" name="hero_secondary_cta_url" required value="{{ old('hero_secondary_cta_url', $contents['hero_secondary_cta_url']['value'] ?? '#rental-search') }}" class="input">
                </div>

                <div>
                    <label class="label">Photo Overlay Badge Title</label>
                    <input type="text" name="hero_badge_title" value="{{ old('hero_badge_title', $contents['hero_badge_title']['value'] ?? 'Self-Drive & Chauffeur Fleet') }}" class="input">
                </div>
                <div>
                    <label class="label">Photo Overlay Badge Subtitle</label>
                    <input type="text" name="hero_badge_subtitle" value="{{ old('hero_badge_subtitle', $contents['hero_badge_subtitle']['value'] ?? '') }}" class="input">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#E5E7EB] pt-4">
                <button type="submit" name="action" value="draft" class="btn-secondary">Save Draft (Preview First)</button>
                <button type="submit" name="action" value="publish" class="btn-primary">Publish Changes Live</button>
            </div>
        </div>

        <!-- Desktop & Mobile Hero Photographs -->
        <div class="lg:col-span-5 card p-5 space-y-5">
            <div class="border-b border-[#E5E7EB] pb-3">
                <h2 class="text-[15px] font-semibold text-[#181D23]">Desktop &amp; Mobile Hero Photographs</h2>
                <p class="text-[12px] text-[#667085]">Upload genuine automotive photographs (auto-converted to optimized WebP).</p>
            </div>

            @include('admin.website.partials.media-selector', [
                'label' => 'Desktop Hero Photograph (16:10 landscape)',
                'mediaFieldName' => 'hero_desktop_media_id',
                'uploadFieldName' => 'hero_desktop_upload',
                'altFieldName' => 'hero_desktop_alt',
                'currentAsset' => $contents['hero_desktop_image']['media'] ?? null,
                'fallbackUrl' => asset('images/site/hero/hero-car.webp'),
                'library' => $library,
                'aspectClass' => 'h-44',
            ])

            @include('admin.website.partials.media-selector', [
                'label' => 'Mobile Hero Photograph (optimized for < 640px screens)',
                'mediaFieldName' => 'hero_mobile_media_id',
                'uploadFieldName' => 'hero_mobile_upload',
                'altFieldName' => 'hero_mobile_alt',
                'currentAsset' => $contents['hero_mobile_image']['media'] ?? null,
                'fallbackUrl' => asset('images/site/hero/hero-car.webp'),
                'library' => $library,
                'aspectClass' => 'h-36',
            ])
        </div>
    </div>
</form>

<!-- Additional Hero Banners Manager -->
<div class="mt-6 card p-5">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] pb-3 mb-4">
        <div>
            <h2 class="text-[15px] font-semibold text-[#181D23]">Hero Banner Slides</h2>
            <p class="text-[12px] text-[#667085]">Add multiple banners to rotate on the homepage hero or keep a single focused hero photograph.</p>
        </div>
    </div>

    <div class="space-y-4">
        @foreach($banners as $banner)
            <form method="POST" action="{{ route('admin.website.items.update', $banner) }}" enctype="multipart/form-data" class="rounded-[10px] border border-[#E5E7EB] bg-[#F9FAFB] p-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                    <div class="lg:col-span-3">
                        @include('admin.website.partials.media-selector', [
                            'label' => 'Banner Photo',
                            'mediaFieldName' => 'media_asset_id',
                            'uploadFieldName' => 'photo_upload',
                            'currentAsset' => $banner->media,
                            'library' => $library,
                            'aspectClass' => 'h-28',
                        ])
                    </div>
                    <div class="lg:col-span-9 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="label">Banner Title</label>
                            <input type="text" name="title" value="{{ $banner->title }}" required class="input h-9">
                        </div>
                        <div>
                            <label class="label">Subtitle</label>
                            <input type="text" name="subtitle" value="{{ $banner->subtitle }}" class="input h-9">
                        </div>
                        <div>
                            <label class="label">Button Text</label>
                            <input type="text" name="cta_text" value="{{ $banner->cta_text }}" class="input h-9">
                        </div>
                        <div>
                            <label class="label">Link URL</label>
                            <input type="text" name="cta_url" value="{{ $banner->cta_url }}" class="input h-9">
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="w-24">
                                <label class="label">Order</label>
                                <input type="number" name="sort_order" value="{{ $banner->sort_order }}" min="0" class="input h-9">
                            </div>
                            <label class="mt-5 inline-flex items-center gap-2 text-[13px] text-[#343D48] cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" {{ $banner->is_active ? 'checked' : '' }} class="rounded border-[#D1D5DB] text-[#181D23]">
                                Active
                            </label>
                        </div>
                        <div class="flex items-end justify-end gap-2">
                            <button type="submit" class="btn-primary h-9 px-3 text-[12.5px]">Save Slide</button>
                            <button type="button" onclick="if(confirm('Remove this banner slide?')) document.getElementById('del-banner-{{ $banner->id }}').submit();" class="btn-secondary h-9 px-3 text-[12.5px] text-[#DC2626]">Delete</button>
                        </div>
                    </div>
                </div>
            </form>
            <form id="del-banner-{{ $banner->id }}" method="POST" action="{{ route('admin.website.items.destroy', $banner) }}" class="hidden">@csrf @method('DELETE')</form>
        @endforeach
    </div>

    <!-- Add New Hero Slide -->
    <form method="POST" action="{{ route('admin.website.items.store') }}" enctype="multipart/form-data" class="mt-5 rounded-[10px] border border-dashed border-[#D1D5DB] bg-white p-4">
        @csrf
        <input type="hidden" name="type" value="hero_banner">
        <h3 class="text-[13.5px] font-semibold text-[#181D23] mb-3">Add New Hero Banner Slide</h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div>
                <label class="label">Title *</label>
                <input type="text" name="title" required placeholder="e.g. Airport Arrival Fleet" class="input h-9">
            </div>
            <div>
                <label class="label">Subtitle</label>
                <input type="text" name="subtitle" placeholder="e.g. Instant handover at BIA" class="input h-9">
            </div>
            <div>
                <label class="label">Button Text</label>
                <input type="text" name="cta_text" placeholder="Explore Fleet" class="input h-9">
            </div>
            <div>
                <label class="label">Link URL</label>
                <input type="text" name="cta_url" placeholder="/vehicles" class="input h-9">
            </div>
            <div class="md:col-span-2">
                <label class="label">Upload Desktop Photograph</label>
                <input type="file" name="photo_upload" accept=".jpg,.jpeg,.png,.webp" class="input h-9 pt-1.5 text-[12px]">
            </div>
            <div class="md:col-span-2 flex items-end justify-end gap-3">
                <div class="w-24">
                    <label class="label">Order</label>
                    <input type="number" name="sort_order" value="{{ $banners->count() + 1 }}" min="0" class="input h-9">
                </div>
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="btn-primary h-9">Add Slide</button>
            </div>
        </div>
    </form>
</div>
@endsection
