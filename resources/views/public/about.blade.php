@extends('layouts.app')
@section('title', 'About Us')
@section('meta_description', 'Learn about ' . company_name() . ', our maintained fleet, active Sri Lanka branches, and transparent rental standards.')
@section('content')
@php $aboutMedia = cms_media('about_image', 'images/site/about/about-fleet.webp', company_name() . ' fleet'); @endphp
<div class="w-full px-4 py-10 sm:px-6 lg:px-10 space-y-10">
    <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
        <div class="lg:col-span-6 space-y-4">
            <p class="text-[11.5px] font-semibold uppercase tracking-widest text-[#667085]">Who We Are</p>
            <h1 class="text-[30px] sm:text-[36px] font-extrabold tracking-tight text-[#181D23] leading-tight">{{ cms_text('about_heading', 'About ' . company_name()) }}</h1>
            <p class="text-[14.5px] text-[#475467] leading-relaxed">
                {{ cms_text('about_intro', 'We operate a modern, regularly serviced fleet of ' . $vehicleCount . ' rentable vehicles across Sri Lanka, serving business travellers, families, and international visitors with self-drive cars, chauffeur-driven rentals, airport transfers, and driving permit assistance.') }}
            </p>
            <p class="text-[14px] text-[#475467] leading-relaxed">
                {{ cms_text('about_secondary_text', 'Every reservation is backed by real-time availability checks, documented handover and return inspections, itemized rental agreements, and refundable security deposits held separately from rental fees.') }}
            </p>
            <div class="pt-2 flex flex-wrap gap-3">
                <a href="{{ route('fleet.index') }}" class="btn-primary px-5">Explore Our Fleet</a>
                <a href="{{ route('pages.services') }}" class="btn-secondary px-5">Our Services</a>
            </div>
        </div>
        <div class="lg:col-span-6">
            <div class="overflow-hidden rounded-[14px] border border-[#E5E7EB] bg-white aspect-[16/10]">
                <img src="{{ $aboutMedia['url'] }}" alt="{{ $aboutMedia['alt'] }}" style="{{ $aboutMedia['focal_style'] }}" class="h-full w-full object-cover">
            </div>
        </div>
    </div>

    <div>
        <h2 class="text-[20px] font-bold text-[#181D23] mb-4">Our Active Branches</h2>
        <div class="grid gap-5 md:grid-cols-3">
            @foreach($branches as $b)
                <div class="card p-6 flex flex-col justify-between">
                    <div>
                        <span class="rounded-md bg-[#F4F5F7] border border-[#E5E7EB] px-2 py-0.5 text-[11px] font-semibold text-[#181D23]">{{ $b->code }}</span>
                        <h3 class="mt-3 text-[16px] font-semibold text-[#181D23]">{{ $b->name }}</h3>
                        <p class="mt-1 text-[13px] text-[#475467]">{{ $b->address }}</p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-[#F1F3F5] flex items-center justify-between text-[12px]">
                        <span class="font-semibold text-[#181D23] tabular-nums">{{ $b->phone }}</span>
                        <span class="text-[#667085]">{{ $b->opening_hours }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
