@if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-cloak class="mb-4 flex items-center justify-between gap-3 rounded-lg border border-[#059669]/25 bg-[#ECFDF5] px-4 py-2.5 text-[13px] text-[#065F46]">
        <div class="flex items-center gap-2">
            <svg class="h-4 w-4 shrink-0 text-[#059669]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span>{{ session('success') }}</span>
        </div>
        <button @click="show = false" class="text-[#059669] hover:text-[#065F46] text-base leading-none">&times;</button>
    </div>
@endif

@if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-cloak class="mb-4 flex items-center justify-between gap-3 rounded-lg border border-[#DC2626]/25 bg-[#FEF2F2] px-4 py-2.5 text-[13px] text-[#991B1B]">
        <div class="flex items-center gap-2">
            <svg class="h-4 w-4 shrink-0 text-[#DC2626]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') }}</span>
        </div>
        <button @click="show = false" class="text-[#DC2626] hover:text-[#991B1B] text-base leading-none">&times;</button>
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div class="mb-4 rounded-lg border border-[#DC2626]/25 bg-[#FEF2F2] px-4 py-3 text-[13px] text-[#991B1B]">
        <p class="font-semibold mb-1">Please correct the following errors:</p>
        <ul class="list-disc pl-5 space-y-0.5 text-[12px]">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
