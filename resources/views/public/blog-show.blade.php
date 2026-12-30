@extends('layouts.app')
@section('title', $post->title)
@section('content')
<section class="bg-[#181D23] text-white py-10">
    <div class="w-full px-4 sm:px-6 lg:px-10 max-w-5xl">
        <nav class="text-[12px] text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-white">Home</a>
            <span class="mx-1.5">/</span>
            <a href="{{ route('pages.blogs') }}" class="hover:text-white">Blogs</a>
            <span class="mx-1.5">/</span>
            <span class="text-white">{{ $post->category }}</span>
        </nav>
        <h1 class="mt-3 text-[28px] sm:text-[36px] font-extrabold tracking-tight leading-tight">{{ $post->title }}</h1>
        <p class="mt-2 text-[13px] text-slate-300">By {{ $post->author_name }} • {{ $post->published_at?->format('d M Y') }} • {{ $post->read_time_minutes }} min read</p>
    </div>
</section>

<div class="w-full px-4 py-8 sm:px-6 lg:px-10 grid gap-8 lg:grid-cols-12 items-start">
    <article class="lg:col-span-8 card p-7 sm:p-9 space-y-5 text-[14.5px] text-[#343D48] leading-relaxed">
        <p class="text-[16px] font-medium text-[#181D23] border-b border-[#F1F3F5] pb-4">{{ $post->excerpt }}</p>
        <div class="space-y-4">
            @foreach(preg_split('/\R{2,}/', trim($post->content)) as $block)
                @if(str_starts_with(trim($block), '### '))
                    <h2 class="text-[18px] font-bold text-[#181D23] pt-2">{{ substr(trim($block), 4) }}</h2>
                @else
                    <p class="whitespace-pre-line">{{ trim($block) }}</p>
                @endif
            @endforeach
        </div>
        <div class="pt-6 border-t border-[#E5E7EB] flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('pages.blogs') }}" class="btn-secondary rounded-full px-4">← Back to All Guides</a>
            <div class="flex gap-2">
                <a href="{{ route('pages.permits') }}" class="btn-secondary rounded-full px-4">Apply for Permit</a>
                <a href="{{ route('fleet.index') }}" class="btn-primary rounded-full px-5">Explore Fleet</a>
            </div>
        </div>
    </article>

    <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
        <div class="card p-6 bg-[#181D23] text-white border-[#181D23]">
            <h3 class="text-[16px] font-bold">Ready to Hit the Road?</h3>
            <p class="mt-1.5 text-[13px] text-slate-300">Book an inspected vehicle or airport transfer directly online with real-time availability.</p>
            <div class="mt-4 flex flex-col gap-2">
                <a href="{{ route('fleet.index') }}" class="inline-flex items-center justify-center rounded-xl bg-white px-4 py-2.5 text-[13px] font-semibold text-[#181D23] hover:bg-[#F1F3F5]">Browse Available Vehicles</a>
                <a href="{{ route('pages.transfers') }}" class="inline-flex items-center justify-center rounded-xl border border-white/20 px-4 py-2.5 text-[13px] font-medium text-white hover:bg-white/10">Book Airport Transfer</a>
            </div>
        </div>

        @if($related->count())
            <div class="card p-5 space-y-3">
                <h3 class="text-[14.5px] font-bold text-[#181D23]">More Travel Guides</h3>
                <div class="divide-y divide-[#F1F3F5]">
                    @foreach($related as $rel)
                        <a href="{{ route('pages.blogs.show', $rel->slug) }}" class="block py-3 first:pt-1 last:pb-0 hover:text-[#2563EB]">
                            <p class="text-[13.5px] font-semibold text-[#181D23] leading-snug">{{ $rel->title }}</p>
                            <p class="mt-0.5 text-[11.5px] text-[#667085]">{{ $rel->category }} • {{ $rel->read_time_minutes }} min read</p>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </aside>
</div>
@endsection
