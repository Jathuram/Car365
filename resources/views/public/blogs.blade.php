@extends('layouts.app')
@section('title', 'Travel Guides & Blog')
@section('content')
<section class="bg-[#181D23] text-white py-10">
    <div class="w-full px-4 sm:px-6 lg:px-10 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-widest text-slate-400">Car365 Journal</p>
            <h1 class="mt-1 text-[28px] sm:text-[34px] font-extrabold tracking-tight">Sri Lanka Driving Guides &amp; Road Trip Tips</h1>
            <p class="mt-1.5 text-[13.5px] text-slate-300">Practical routes, driving permit guidance, and local insights for smooth island travel.</p>
        </div>
        <form method="GET" class="flex items-center gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Search articles..." class="h-10 rounded-xl border border-white/20 bg-white/10 px-3.5 text-[13px] text-white placeholder:text-slate-400 focus:border-white focus:outline-none">
            <button class="rounded-xl bg-white px-4 h-10 text-[13px] font-semibold text-[#181D23] hover:bg-[#F1F3F5] cursor-pointer">Search</button>
        </form>
    </div>
</section>

<section class="w-full px-4 py-8 sm:px-6 lg:px-10 space-y-6">
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('pages.blogs') }}" class="rounded-full px-4 py-1.5 text-[12.5px] font-medium transition {{ !request('category') ? 'bg-[#181D23] text-white' : 'border border-[#E5E7EB] bg-white text-[#475467] hover:border-[#181D23]' }}">All Articles</a>
        @foreach($categories as $cat)
            <a href="{{ route('pages.blogs', ['category' => $cat]) }}" class="rounded-full px-4 py-1.5 text-[12.5px] font-medium transition {{ request('category') === $cat ? 'bg-[#181D23] text-white' : 'border border-[#E5E7EB] bg-white text-[#475467] hover:border-[#181D23]' }}">{{ $cat }}</a>
        @endforeach
    </div>

    <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
        @forelse($posts as $post)
            <article class="card overflow-hidden flex flex-col justify-between hover:border-[#181D23]/40 transition">
                <div class="p-6">
                    <div class="flex items-center justify-between gap-2 text-[11.5px] text-[#667085]">
                        <span class="rounded-full bg-[#F4F5F7] border border-[#E5E7EB] px-2.5 py-0.5 font-semibold text-[#181D23]">{{ $post->category }}</span>
                        <span>{{ $post->read_time_minutes }} min read • {{ $post->published_at?->format('d M Y') }}</span>
                    </div>
                    <h2 class="mt-3 text-[18px] font-bold text-[#181D23] leading-snug">
                        <a href="{{ route('pages.blogs.show', $post->slug) }}" class="hover:text-[#2563EB] transition">{{ $post->title }}</a>
                    </h2>
                    <p class="mt-2 text-[13.5px] text-[#475467] leading-relaxed">{{ $post->excerpt }}</p>
                </div>
                <div class="border-t border-[#F1F3F5] px-6 py-4 flex items-center justify-between text-[12.5px]">
                    <span class="text-[#667085]">By <strong class="text-[#181D23]">{{ $post->author_name }}</strong></span>
                    <a href="{{ route('pages.blogs.show', $post->slug) }}" class="font-semibold text-[#181D23] hover:text-[#2563EB]">Read Article →</a>
                </div>
            </article>
        @empty
            <div class="md:col-span-2 xl:col-span-3 card p-12 text-center text-[#667085]">No articles found matching your search.</div>
        @endforelse
    </div>

    <div>{{ $posts->links() }}</div>
</section>
@endsection
