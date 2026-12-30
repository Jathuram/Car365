@extends('layouts.admin')

@section('title', 'Contact Section & Social Links')
@section('header', 'Contact Section')
@section('breadcrumb', 'Website Management / Contact Section')

@section('content')
@include('admin.website.partials.cms-toolbar', [
    'title' => 'Contact Section & Social Media Links',
    'subtitle' => 'Edit contact headlines, company address/phone/email, social links, and the handover photograph on the homepage & Contact page.',
    'hasDrafts' => $hasDrafts,
])

<form method="POST" action="{{ route('admin.website.contact.save') }}" enctype="multipart/form-data">
    @csrf
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 card p-5 space-y-5">
            <div class="border-b border-[#E5E7EB] pb-3">
                <h2 class="text-[15px] font-semibold text-[#181D23]">Contact Copy &amp; Company Details</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="label">Section Heading *</label>
                    <input type="text" name="contact_heading" required value="{{ old('contact_heading', $contents['contact_heading']['value'] ?? 'Get in Touch with Car365') }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Supporting Subtitle *</label>
                    <textarea name="contact_subtitle" rows="2" required class="input h-auto py-2">{{ old('contact_subtitle', $contents['contact_subtitle']['value'] ?? '') }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="label">Head Office Address *</label>
                    <input type="text" name="company_address" required value="{{ old('company_address', setting('company_address', 'No. 45, Galle Road, Colombo 03, Sri Lanka')) }}" class="input">
                </div>
                <div>
                    <label class="label">Primary Phone Number *</label>
                    <input type="text" name="company_phone" required value="{{ old('company_phone', setting('company_phone', '+94 11 234 5678')) }}" class="input">
                </div>
                <div>
                    <label class="label">Reservations Email *</label>
                    <input type="email" name="company_email" required value="{{ old('company_email', setting('company_email', 'reservations@ceylondrive.lk')) }}" class="input">
                </div>
            </div>

            <div class="border-t border-[#E5E7EB] pt-4">
                <h3 class="text-[14px] font-semibold text-[#181D23] mb-1">Social Media Links</h3>
                <p class="text-[12px] text-[#667085] mb-3">Leave blank to hide a social link in the website footer.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="label">Facebook URL</label>
                        <input type="url" name="social_facebook" value="{{ old('social_facebook', $contents['social_facebook']['value'] ?? '') }}" placeholder="https://facebook.com/car365" class="input">
                    </div>
                    <div>
                        <label class="label">Instagram URL</label>
                        <input type="url" name="social_instagram" value="{{ old('social_instagram', $contents['social_instagram']['value'] ?? '') }}" placeholder="https://instagram.com/car365" class="input">
                    </div>
                    <div>
                        <label class="label">LinkedIn URL</label>
                        <input type="url" name="social_linkedin" value="{{ old('social_linkedin', $contents['social_linkedin']['value'] ?? '') }}" placeholder="https://linkedin.com/company/car365" class="input">
                    </div>
                    <div>
                        <label class="label">YouTube URL</label>
                        <input type="url" name="social_youtube" value="{{ old('social_youtube', $contents['social_youtube']['value'] ?? '') }}" placeholder="https://youtube.com/@car365" class="input">
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#E5E7EB] pt-4">
                <button type="submit" name="action" value="draft" class="btn-secondary">Save Draft</button>
                <button type="submit" name="action" value="publish" class="btn-primary">Publish Live</button>
            </div>
        </div>

        <div class="lg:col-span-5 card p-5 space-y-4">
            <div class="border-b border-[#E5E7EB] pb-3">
                <h2 class="text-[15px] font-semibold text-[#181D23]">Contact Section Photograph</h2>
                <p class="text-[12px] text-[#667085]">Shown alongside the inquiry form on the homepage and Contact Us page.</p>
            </div>

            @include('admin.website.partials.media-selector', [
                'label' => 'Handover / Office Photograph',
                'mediaFieldName' => 'contact_media_id',
                'uploadFieldName' => 'contact_upload',
                'altFieldName' => 'contact_alt',
                'currentAsset' => $contents['contact_image']['media'] ?? null,
                'fallbackUrl' => asset('images/site/contact/handover.webp'),
                'library' => $library,
                'aspectClass' => 'h-56',
            ])
        </div>
    </div>
</form>
@endsection
