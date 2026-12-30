<div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-[#E5E7EB] bg-white px-4 py-3">
    <div class="flex items-center gap-3 min-w-0">
        <div>
            <h1 class="text-[18px] font-semibold text-[#181D23] leading-tight">{{ $title ?? 'Website Management' }}</h1>
            @if(!empty($subtitle))
                <p class="mt-0.5 text-[12.5px] text-[#667085]">{{ $subtitle }}</p>
            @endif
        </div>
        @if(!empty($hasDrafts))
            <span class="inline-flex items-center gap-1.5 rounded-md border border-[#2563EB]/25 bg-[#EFF6FF] px-2.5 py-1 text-[11.5px] font-semibold text-[#2563EB]">
                <span class="h-1.5 w-1.5 rounded-full bg-[#2563EB]"></span>
                Unpublished Drafts
            </span>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('home', ['cms_preview' => 1]) }}" target="_blank" class="btn-secondary h-9 text-[12.5px]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            Preview Draft
        </a>
        <a href="{{ route('home') }}" target="_blank" class="btn-secondary h-9 text-[12.5px]">
            Live Site
        </a>
        @if(!empty($hasDrafts))
            <form method="POST" action="{{ route('admin.website.publish-all') }}">
                @csrf
                <button type="submit" class="btn-primary h-9 text-[12.5px]">Publish All Drafts</button>
            </form>
        @endif
        <form method="POST" action="{{ route('admin.website.clear-cache') }}">
            @csrf
            <button type="submit" class="btn-secondary h-9 text-[12.5px]" title="Clear website content cache">Clear Cache</button>
        </form>
    </div>
</div>
