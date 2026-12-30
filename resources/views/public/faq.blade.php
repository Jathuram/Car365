@extends('layouts.app')
@section('title', 'FAQ')
@section('content')
<div class="w-full px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#E5E7EB] pb-5">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-[#181D23]">Frequently Asked Questions</h1>
            <p class="mt-1 text-[13.5px] text-[#667085]">Everything you need to know about renting with {{ company_name() }}.</p>
        </div>
        <a href="{{ route('pages.contact') }}" class="btn-primary px-5">Still have questions? Contact Us</a>
    </div>

    <div class="grid gap-4 lg:grid-cols-2" x-data="{ open: 0 }">
        @foreach([
            ['What documents are required to rent a car?', 'Sri Lankan citizens need a valid NIC and driving licence. International visitors require a passport and a valid International Driving Permit or endorsed driving licence.'],
            ['How does the refundable security deposit work?', 'The security deposit is held separately from rental fees during the rental period. It is refunded after the vehicle return inspection once any additional charges (if applicable) are settled.'],
            ['Is there a mileage limit?', 'Most vehicles include 100 km per rental day by default. Extra kilometres are charged transparently at the vehicle\'s listed per-km rate.'],
            ['Can I book with a chauffeur/driver?', 'Yes! Simply choose "Chauffeur" during vehicle search or checkout. Driver charges and allowances are clearly itemized.'],
            ['What is your cancellation policy?', setting('cancellation_policy', 'Free cancellation up to 48 hours before scheduled pickup.')],
            ['Do you offer airport pickup and drop-off?', 'Yes, our Negombo Airport Desk (BIA) operates 24/7 with optional arrival hall meet & greet.'],
        ] as $idx => [$q, $a])
            <div class="card overflow-hidden self-start">
                <button @click="open = open === {{ $idx }} ? -1 : {{ $idx }}" class="flex w-full items-center justify-between gap-3 p-5 text-left text-[14.5px] font-semibold text-[#181D23] hover:bg-[#F9FAFB] transition cursor-pointer">
                    <span>{{ $q }}</span>
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-[#F4F5F7] text-[#181D23] text-[16px] leading-none" x-text="open === {{ $idx }} ? '−' : '+'"></span>
                </button>
                <div x-show="open === {{ $idx }}" x-cloak class="px-5 pb-5 text-[13.5px] text-[#475467] leading-relaxed border-t border-[#F1F3F5] pt-3">{{ $a }}</div>
            </div>
        @endforeach
    </div>
</div>
@endsection
