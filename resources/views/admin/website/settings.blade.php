@extends('layouts.admin')

@section('title', 'Website Settings')
@section('header', 'Website Settings')
@section('breadcrumb', 'Website Management / Website Settings')

@section('content')
@include('admin.website.partials.cms-toolbar', [
    'title' => 'Website Branding, Section Visibility & SEO',
    'subtitle' => 'Manage website logo, favicon, homepage section toggles, and search engine metadata without touching code.',
    'hasDrafts' => $hasDrafts,
])

<form method="POST" action="{{ route('admin.website.settings.save') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Logo, Favicon & SEO -->
        <div class="lg:col-span-6 card p-5 space-y-5">
            <div class="border-b border-[#E5E7EB] pb-3">
                <h2 class="text-[15px] font-semibold text-[#181D23]">Brand Identity &amp; SEO</h2>
                <p class="text-[12px] text-[#667085]">Existing Car365 logo and favicon remain active unless manually replaced.</p>
            </div>

            <div>
                <label class="label">Website Brand Name *</label>
                <input type="text" name="company_name" required value="{{ old('company_name', company_name()) }}" class="input">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-[10px] border border-[#E5E7EB] bg-[#F9FAFB] p-3.5 space-y-2.5" x-data="{ preview: '{{ cms_logo_url() }}' }">
                    <label class="label">Website Logo</label>
                    <div class="flex h-20 items-center justify-center rounded-[8px] border border-[#E5E7EB] bg-white p-2">
                        <img :src="preview" alt="Current Logo" class="max-h-14 w-auto object-contain">
                    </div>
                    <input type="file" name="logo_upload" accept=".jpg,.jpeg,.png,.webp" @change="const f=$event.target.files[0]; if(f){ const r=new FileReader(); r.onload=e=>preview=e.target.result; r.readAsDataURL(f); }" class="input h-8 pt-1 text-[11.5px]">
                    @if(setting('company_logo'))
                        <label class="inline-flex items-center gap-1.5 text-[12px] text-[#475467] cursor-pointer">
                            <input type="checkbox" name="reset_logo" value="1" class="rounded border-[#D1D5DB] text-[#181D23]">
                            Restore default Car365 logo
                        </label>
                    @endif
                </div>

                <div class="rounded-[10px] border border-[#E5E7EB] bg-[#F9FAFB] p-3.5 space-y-2.5" x-data="{ preview: '{{ cms_favicon_url() }}' }">
                    <label class="label">Website Favicon</label>
                    <div class="flex h-20 items-center justify-center rounded-[8px] border border-[#E5E7EB] bg-white p-2">
                        <img :src="preview" alt="Current Favicon" class="h-12 w-12 rounded object-contain">
                    </div>
                    <input type="file" name="favicon_upload" accept=".png,.webp,.jpg,.jpeg,.ico" @change="const f=$event.target.files[0]; if(f){ const r=new FileReader(); r.onload=e=>preview=e.target.result; r.readAsDataURL(f); }" class="input h-8 pt-1 text-[11.5px]">
                    @if(setting('company_favicon'))
                        <label class="inline-flex items-center gap-1.5 text-[12px] text-[#475467] cursor-pointer">
                            <input type="checkbox" name="reset_favicon" value="1" class="rounded border-[#D1D5DB] text-[#181D23]">
                            Restore default Car365 favicon
                        </label>
                    @endif
                </div>
            </div>

            <div>
                <label class="label">Default SEO Meta Description</label>
                <textarea name="seo_meta_description" rows="3" maxlength="320" class="input h-auto py-2">{{ old('seo_meta_description', $seoDescription) }}</textarea>
            </div>
        </div>

        <!-- Homepage Section Visibility Switches -->
        <div class="lg:col-span-6 card p-5 space-y-4">
            <div class="border-b border-[#E5E7EB] pb-3">
                <h2 class="text-[15px] font-semibold text-[#181D23]">Homepage Section Visibility</h2>
                <p class="text-[12px] text-[#667085]">Enable or disable individual sections on the public homepage immediately.</p>
            </div>

            <div class="divide-y divide-[#F1F3F5]">
                @foreach($toggles as $key => $label)
                    <label class="flex items-center justify-between py-2.5 cursor-pointer">
                        <span class="text-[13.5px] font-medium text-[#181D23]">{{ $label }}</span>
                        <input type="checkbox" name="{{ $key }}" value="1" {{ ($values[$key] ?? true) ? 'checked' : '' }} class="h-4 w-4 rounded border-[#D1D5DB] text-[#181D23] focus:ring-[#181D23]">
                    </label>
                @endforeach
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-[#E5E7EB] pt-4">
                <button type="submit" class="btn-primary">Save Website Settings</button>
            </div>
        </div>
    </div>
</form>
@endsection
