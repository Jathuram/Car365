@extends('layouts.app')
@section('title', 'Rental Services')
@section('meta_description', 'Explore Car365 rental services: self-drive cars, chauffeur-driven rentals, airport transfers, temporary Sri Lanka driving permits, corporate leases, and vehicle delivery.')
@section('content')
<section class="border-b border-[#E5E7EB] bg-[#181D23] text-white py-12">
    <div class="w-full px-4 sm:px-6 lg:px-10 max-w-4xl">
        <p class="text-[11.5px] font-semibold uppercase tracking-widest text-slate-400">{{ company_name() }} Services</p>
        <h1 class="mt-2 text-[32px] sm:text-[38px] font-extrabold tracking-tight leading-tight">Complete Car Rental &amp; Mobility Services</h1>
        <p class="mt-2.5 text-[14.5px] text-slate-300 leading-relaxed">
            Every service is operated directly through our reservation, fleet maintenance, and branch dispatch teams across Sri Lanka.
        </p>
    </div>
</section>

@php
    $cmsServices = cms_items('service');
    $photoServices = $cmsServices->filter(fn ($s) => $s->media && $s->media->is_active)->values();
    $textServices = $cmsServices->filter(fn ($s) => !($s->media && $s->media->is_active))->values();
@endphp
<section class="w-full px-4 py-12 sm:px-6 lg:px-10 space-y-10">
    @if($photoServices->count())
        <div class="grid gap-6 lg:grid-cols-3">
            @foreach($photoServices as $srv)
                <div class="card overflow-hidden flex flex-col">
                    <div class="aspect-[16/10] bg-[#F4F5F7] overflow-hidden border-b border-[#E5E7EB]">
                        <img src="{{ $srv->media->url }}" alt="{{ $srv->media->alt_text ?: $srv->title }}" style="{{ $srv->media->focal_style }}" loading="lazy" class="h-full w-full object-cover">
                    </div>
                    <div class="p-6 flex-1 flex flex-col justify-between">
                        <div>
                            <h2 class="text-[18px] font-bold text-[#181D23]">{{ $srv->title }}</h2>
                            <p class="mt-2 text-[13.5px] text-[#475467] leading-relaxed">{{ $srv->description }}</p>
                        </div>
                        <a href="{{ $srv->cta_url ?: route('fleet.index') }}" class="btn-primary mt-5 w-fit px-5">{{ $srv->cta_text ?: 'Explore Service' }}</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if($textServices->count())
        <div class="grid gap-5 md:grid-cols-3">
            @foreach($textServices as $srv)
                <div class="card p-6 flex flex-col justify-between">
                    <div>
                        <h3 class="text-[16px] font-bold text-[#181D23]">{{ $srv->title }}</h3>
                        <p class="mt-2 text-[13.5px] text-[#475467] leading-relaxed">{{ $srv->description }}</p>
                    </div>
                    <a href="{{ $srv->cta_url ?: route('pages.contact') }}" class="mt-4 inline-flex text-[13px] font-semibold text-[#181D23] hover:text-[#2563EB]">{{ $srv->cta_text ?: 'Learn More' }} →</a>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
