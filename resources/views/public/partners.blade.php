@extends('layouts.app')
@section('title', 'Fleet Partners')
@section('content')
<section class="bg-[#181D23] text-white py-10">
    <div class="w-full px-4 sm:px-6 lg:px-10 max-w-4xl">
        <span class="inline-flex rounded-full border border-white/15 bg-white/[0.06] px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-slate-300">
            Vehicle Owner Program • Monthly Guaranteed Payouts
        </span>
        <h1 class="mt-3 text-[28px] sm:text-[36px] font-extrabold tracking-tight leading-tight">Partner With {{ company_name() }} &amp; Earn From Your Vehicle</h1>
        <p class="mt-2 text-[14px] text-slate-300 leading-relaxed">
            List your well-maintained sedan, hybrid, SUV, or van with our commercial fleet. We handle customer KYC verification, insurance compliance, documented handovers, scheduled maintenance tracking, and transparent monthly statements.
        </p>
    </div>
</section>

<section class="w-full px-4 py-8 sm:px-6 lg:px-10">
    <div class="grid gap-8 lg:grid-cols-12 items-stretch">
        <div class="lg:col-span-5 flex flex-col gap-5">
            <div class="card p-6 space-y-4">
                <h2 class="text-[16px] font-bold text-[#181D23]">Why Fleet Owners Choose {{ company_name() }}</h2>
                <div class="space-y-3 text-[13px] text-[#475467]">
                    @foreach([
                        ['Verified Renters Only', 'Every customer undergoes NIC/passport and driving licence verification before handover.'],
                        ['Documented Inspections', 'Full mileage, fuel, and damage condition reports logged at every check-out and check-in.'],
                        ['Transparent Monthly Earnings', 'Receive itemized rental revenue, maintenance, and payout summaries on schedule.'],
                        ['Preventive Care', 'Scheduled service reminders and approved workshops keep your vehicle in prime condition.'],
                    ] as [$t, $d])
                        <div class="rounded-xl border border-[#E5E7EB] bg-[#F9FAFB] p-3.5">
                            <p class="font-semibold text-[#181D23]">{{ $t }}</p>
                            <p class="mt-0.5 text-[12.5px]">{{ $d }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="lg:col-span-7 flex">
            <div class="card p-6 w-full flex flex-col justify-between">
                <div>
                    <h2 class="text-[17px] font-bold text-[#181D23]">Submit Your Vehicle for Onboarding</h2>
                    <p class="mt-0.5 text-[12.5px] text-[#667085] mb-5">Our fleet manager will review your details and schedule an inspection.</p>
                </div>
                <form method="POST" action="{{ route('pages.partners.submit') }}" class="space-y-4 flex-1 flex flex-col justify-between">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="form-label">Owner Full Name *</label><input name="full_name" value="{{ old('full_name') }}" required class="form-input"></div>
                        <div><label class="form-label">Email Address *</label><input name="email" type="email" value="{{ old('email') }}" required class="form-input"></div>
                        <div><label class="form-label">Phone Number *</label><input name="phone" value="{{ old('phone') }}" required class="form-input"></div>
                        <div><label class="form-label">City / Branch Area *</label><input name="city" value="{{ old('city') }}" required class="form-input" placeholder="Colombo, Kandy, Negombo..."></div>
                        <div><label class="form-label">Vehicle Make &amp; Model *</label><input name="vehicle_make_model" value="{{ old('vehicle_make_model') }}" required class="form-input" placeholder="e.g., Toyota Aqua Hybrid"></div>
                        <div><label class="form-label">Manufacturing Year *</label><input type="number" name="vehicle_year" min="2005" max="{{ date('Y') + 1 }}" value="{{ old('vehicle_year', 2021) }}" required class="form-input"></div>
                        <div>
                            <label class="form-label">Category *</label>
                            <select name="vehicle_category" required class="form-input">
                                @foreach($categories as $c)
                                    <option value="{{ $c->name }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label class="form-label">Registration Number</label><input name="registration_number" value="{{ old('registration_number') }}" class="form-input" placeholder="e.g., CBC-1234"></div>
                        <div class="sm:col-span-2"><label class="form-label">Expected Monthly Payout ({{ currency_code() }})</label><input type="number" name="expected_monthly_rate" value="{{ old('expected_monthly_rate') }}" class="form-input" placeholder="e.g., 160000"></div>
                        <div class="sm:col-span-2"><label class="form-label">Additional Details</label><textarea name="notes" rows="3" class="form-input" placeholder="Current mileage, insurance status, availability window...">{{ old('notes') }}</textarea></div>
                    </div>
                    <div class="pt-3 border-t border-[#F1F3F5] flex justify-end">
                        <button type="submit" class="btn-primary px-6 h-10">Submit Partner Application</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
