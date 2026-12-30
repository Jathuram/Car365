@extends('layouts.admin')

@section('title', 'About Us Content')
@section('header', 'About Us')
@section('breadcrumb', 'Website Management / About Us')

@section('content')
@include('admin.website.partials.cms-toolbar', [
    'title' => 'About Us Section',
    'subtitle' => 'Edit company introduction copy and feature photograph shown on the homepage and About Us page.',
    'hasDrafts' => $hasDrafts,
])

<form method="POST" action="{{ route('admin.website.about.save') }}" enctype="multipart/form-data">
    @csrf
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 card p-5 space-y-4">
            <div class="border-b border-[#E5E7EB] pb-3">
                <h2 class="text-[15px] font-semibold text-[#181D23]">Company Story &amp; Overview</h2>
            </div>

            <div>
                <label class="label">Section Heading *</label>
                <input type="text" name="about_heading" required value="{{ old('about_heading', $contents['about_heading']['value'] ?? 'Practical, Reliable Mobility Across Sri Lanka') }}" class="input">
            </div>

            <div>
                <label class="label">Primary Introduction Paragraph *</label>
                <textarea name="about_intro" rows="4" required class="input h-auto py-2">{{ old('about_intro', $contents['about_intro']['value'] ?? '') }}</textarea>
            </div>

            <div>
                <label class="label">Additional Details (Shown on /about page)</label>
                <textarea name="about_secondary_text" rows="4" class="input h-auto py-2">{{ old('about_secondary_text', $contents['about_secondary_text']['value'] ?? '') }}</textarea>
            </div>

            <div class="max-w-xs">
                <label class="label">Learn More Button Text *</label>
                <input type="text" name="about_cta_text" required value="{{ old('about_cta_text', $contents['about_cta_text']['value'] ?? 'Learn More') }}" class="input">
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#E5E7EB] pt-4">
                <button type="submit" name="action" value="draft" class="btn-secondary">Save Draft</button>
                <button type="submit" name="action" value="publish" class="btn-primary">Publish Live</button>
            </div>
        </div>

        <div class="lg:col-span-5 card p-5 space-y-4">
            <div class="border-b border-[#E5E7EB] pb-3">
                <h2 class="text-[15px] font-semibold text-[#181D23]">About Feature Photograph</h2>
                <p class="text-[12px] text-[#667085]">Displayed beside the About Car365 editorial section.</p>
            </div>

            @include('admin.website.partials.media-selector', [
                'label' => 'About Section Photograph',
                'mediaFieldName' => 'about_media_id',
                'uploadFieldName' => 'about_upload',
                'altFieldName' => 'about_alt',
                'currentAsset' => $contents['about_image']['media'] ?? null,
                'fallbackUrl' => asset('images/site/about/about-fleet.webp'),
                'library' => $library,
                'aspectClass' => 'h-56',
            ])
        </div>
    </div>
</form>
@endsection
