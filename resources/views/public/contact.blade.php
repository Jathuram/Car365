@extends('layouts.app')
@section('title', 'Contact Us')
@section('content')
@php $contactMedia = cms_media('contact_image', 'images/site/contact/handover.webp', 'Vehicle key handover at ' . company_name()); @endphp
<div class="w-full px-4 py-8 sm:px-6 lg:px-10 space-y-6">
    <!-- Full-Width Aligned Page Header -->
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#E5E7EB] pb-5">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#181D23] leading-tight">{{ cms_text('contact_heading', 'Get in Touch') }}</h1>
            <p class="mt-1 text-[13.5px] text-[#667085]">{{ cms_text('contact_subtitle', 'Have questions about long-term leasing, airport pickup, or custom chauffeur itineraries? Reach out anytime.') }}</p>
        </div>
    </div>

    <!-- Perfectly Height-Matched 2-Column Layout -->
    <div class="grid gap-6 lg:grid-cols-12 items-stretch">
        <!-- Left Column: Handover Photo + Head Office + Branches -->
        <div class="lg:col-span-5 flex flex-col gap-5">
            <div class="overflow-hidden rounded-[12px] border border-[#E5E7EB] bg-white aspect-[16/9]">
                <img src="{{ $contactMedia['url'] }}" alt="{{ $contactMedia['alt'] }}" style="{{ $contactMedia['focal_style'] }}" class="h-full w-full object-cover">
            </div>
            <div class="card p-6 space-y-4">
                <h2 class="text-[16px] font-semibold text-[#181D23]">Head Office &amp; Direct Support</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2 text-[13px]">
                    <div class="rounded-xl border border-[#E5E7EB] bg-[#F9FAFB] p-3.5 sm:col-span-2 lg:col-span-1 xl:col-span-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#667085]">Head Office</p>
                        <p class="mt-1 font-semibold text-[#181D23]">{{ setting('company_address') }}</p>
                    </div>
                    <div class="rounded-xl border border-[#E5E7EB] bg-[#F9FAFB] p-3.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#667085]">Phone</p>
                        <p class="mt-1 font-semibold text-[#181D23] tabular-nums">{{ setting('company_phone') }}</p>
                    </div>
                    <div class="rounded-xl border border-[#E5E7EB] bg-[#F9FAFB] p-3.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#667085]">Email</p>
                        <p class="mt-1 font-semibold text-[#181D23] truncate">{{ setting('company_email') }}</p>
                    </div>
                </div>
            </div>

            <div class="card p-6 flex-1 flex flex-col">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-[16px] font-semibold text-[#181D23]">Our Rental Branches</h2>
                    <span class="text-[12px] text-[#667085]">{{ $branches->count() }} locations</span>
                </div>
                <div class="divide-y divide-[#F1F3F5] flex-1">
                    @foreach($branches as $b)
                        <div class="py-3 first:pt-1 last:pb-0 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[13.5px] font-semibold text-[#181D23]">{{ $b->name }}</p>
                                <p class="mt-0.5 text-[12px] text-[#667085]">{{ $b->address }}</p>
                            </div>
                            <span class="text-[12px] font-medium text-[#181D23] tabular-nums whitespace-nowrap shrink-0">{{ $b->phone }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Column: Send Us a Message (Stretches to exact same height as Left Column) -->
        <div class="lg:col-span-7 flex">
            <div class="card p-6 w-full flex flex-col">
                <div class="mb-5">
                    <h2 class="text-[16px] font-semibold text-[#181D23]">Send Us a Message</h2>
                    <p class="mt-0.5 text-[12.5px] text-[#667085]">Our reservations desk typically replies within 30 minutes during business hours.</p>
                </div>
                <form method="POST" action="{{ route('pages.contact.submit') }}" class="flex-1 flex flex-col gap-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label">Your Name *</label>
                            <input name="name" value="{{ old('name', auth()->user()?->name) }}" required class="form-input" placeholder="Full name">
                        </div>
                        <div>
                            <label class="form-label">Email Address *</label>
                            <input name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" required class="form-input" placeholder="you@example.com">
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label">Phone Number</label>
                            <input name="phone" value="{{ old('phone', auth()->user()?->phone) }}" class="form-input" placeholder="+94 77 123 4567">
                        </div>
                        <div>
                            <label class="form-label">Subject *</label>
                            <input name="subject" value="{{ old('subject') }}" required class="form-input" placeholder="Airport pickup, long-term rental...">
                        </div>
                    </div>
                    <div class="flex-1 flex flex-col">
                        <label class="form-label">Message *</label>
                        <textarea name="message" rows="7" required class="form-input flex-1 min-h-[160px]" placeholder="Tell us your travel dates, preferred vehicle, or any special requests...">{{ old('message') }}</textarea>
                    </div>
                    <div class="flex items-center justify-between gap-3 pt-2 border-t border-[#F1F3F5]">
                        <p class="text-[12px] text-[#667085]">Direct support ticket created immediately upon submission.</p>
                        <button type="submit" class="btn-primary px-6">Submit Inquiry</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
