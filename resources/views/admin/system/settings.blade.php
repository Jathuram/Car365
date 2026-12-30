@extends('layouts.admin')
@section('title', 'System Settings')
@section('header', 'Company & System Settings')
@section('content')
<div class="space-y-5 w-full">
    <form method="POST" action="{{ route('admin.settings.save') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <div class="card p-6 grid sm:grid-cols-2 gap-4">
            <h2 class="sm:col-span-2 text-sm font-bold text-[#181D23]">Company Branding &amp; Localization</h2>
            <div><label class="form-label">Company Name</label><input name="company_name" value="{{ setting('company_name') }}" class="form-input"></div>
            <div><label class="form-label">Tagline</label><input name="company_tagline" value="{{ setting('company_tagline') }}" class="form-input"></div>
            <div><label class="form-label">Address</label><input name="company_address" value="{{ setting('company_address') }}" class="form-input"></div>
            <div><label class="form-label">Phone</label><input name="company_phone" value="{{ setting('company_phone') }}" class="form-input"></div>
            <div><label class="form-label">Email</label><input name="company_email" value="{{ setting('company_email') }}" class="form-input"></div>
            <div><label class="form-label">Currency</label><input name="currency" value="{{ setting('currency', 'LKR') }}" class="form-input"></div>
            <div><label class="form-label">Timezone</label><input name="timezone" value="{{ setting('timezone', 'Asia/Colombo') }}" class="form-input"></div>
            <div><label class="form-label">Registration No.</label><input name="company_reg_no" value="{{ setting('company_reg_no') }}" class="form-input"></div>
            <div><label class="form-label">Upload Logo</label><input type="file" name="company_logo" accept="image/*" class="form-input"></div>
        </div>

        <div class="card p-6 grid sm:grid-cols-3 gap-4">
            <h2 class="sm:col-span-3 text-sm font-bold text-[#181D23]">Pricing, Tax &amp; Policies</h2>
            <div><label class="form-label">Tax Rate (%)</label><input type="number" step="0.01" name="tax_rate" value="{{ setting('tax_rate', 0) }}" class="form-input"></div>
            <div><label class="form-label">Weekend Surcharge (%)</label><input type="number" step="0.01" name="weekend_surcharge_percent" value="{{ setting('weekend_surcharge_percent', 10) }}" class="form-input"></div>
            <div><label class="form-label">Long-Term Discount ≥14d (%)</label><input type="number" step="0.01" name="long_term_discount_percent" value="{{ setting('long_term_discount_percent', 5) }}" class="form-input"></div>
            <div><label class="form-label">Default Driver Daily Rate</label><input type="number" step="0.01" name="default_driver_daily_rate" value="{{ setting('default_driver_daily_rate', 3500) }}" class="form-input"></div>
            <div><label class="form-label">Late Return Grace (Minutes)</label><input type="number" name="late_return_grace_minutes" value="{{ setting('late_return_grace_minutes', 60) }}" class="form-input"></div>
            <div><label class="form-label">Advance Payment (%)</label><input type="number" name="advance_payment_percent" value="{{ setting('advance_payment_percent', 25) }}" class="form-input"></div>
            <div><label class="form-label">Monthly Discount ≥30d (%)</label><input type="number" step="0.01" name="monthly_discount_percent" value="{{ setting('monthly_discount_percent', 15) }}" class="form-input"></div>
            <div><label class="form-label">Min Driver Age (Years)</label><input type="number" name="min_driver_age" value="{{ setting('min_driver_age', 21) }}" class="form-input"></div>
            <div><label class="form-label">Free Cancel Window (Hours)</label><input type="number" name="cancellation_free_hours" value="{{ setting('cancellation_free_hours', 48) }}" class="form-input"></div>
            <div class="sm:col-span-3 grid sm:grid-cols-4 gap-3 pt-2 border-t border-[#E5E7EB]">
                <div><label class="form-label">Booking Prefix</label><input name="booking_prefix" value="{{ setting('booking_prefix', 'BK') }}" class="form-input"></div>
                <div><label class="form-label">Invoice Prefix</label><input name="invoice_prefix" value="{{ setting('invoice_prefix', 'INV') }}" class="form-input"></div>
                <div><label class="form-label">Receipt Prefix</label><input name="receipt_prefix" value="{{ setting('receipt_prefix', 'RCP') }}" class="form-input"></div>
                <div><label class="form-label">Agreement Prefix</label><input name="agreement_prefix" value="{{ setting('agreement_prefix', 'AGR') }}" class="form-input"></div>
            </div>
            <div class="sm:col-span-3"><label class="form-label">Cancellation Policy</label><textarea name="cancellation_policy" rows="2" class="form-input">{{ setting('cancellation_policy') }}</textarea></div>
            <div class="sm:col-span-3"><label class="form-label">Rental Agreement Terms Template</label><textarea name="agreement_terms" rows="5" class="form-input">{{ setting('agreement_terms') }}</textarea></div>
            <label class="sm:col-span-3 flex items-center gap-2 text-sm"><input type="checkbox" name="email_notifications_enabled" value="1" @checked(setting('email_notifications_enabled', false))> Enable SMTP Email Notifications (requires valid MAIL_* credentials in .env)</label>
        </div>

        <div class="card p-6 grid sm:grid-cols-3 gap-4">
            <div class="sm:col-span-3">
                <h2 class="text-sm font-bold text-[#181D23]">Public Website Media &amp; Section Visibility</h2>
                <p class="text-[12px] text-[#667085] mt-0.5">Replace public website photographs (JPG, PNG, or WebP up to 4 MB) without modifying code.</p>
            </div>
            <div><label class="form-label">Hero Photograph</label><input type="file" name="site_hero_image" accept="image/*" class="form-input"></div>
            <div><label class="form-label">About Section Photograph</label><input type="file" name="site_about_image" accept="image/*" class="form-input"></div>
            <div><label class="form-label">Contact / Handover Photograph</label><input type="file" name="site_contact_image" accept="image/*" class="form-input"></div>
            <div><label class="form-label">Self-Drive Service Photo</label><input type="file" name="site_service_self_drive_image" accept="image/*" class="form-input"></div>
            <div><label class="form-label">Chauffeur Service Photo</label><input type="file" name="site_service_chauffeur_image" accept="image/*" class="form-input"></div>
            <div><label class="form-label">Airport Transfer Photo</label><input type="file" name="site_service_airport_image" accept="image/*" class="form-input"></div>
            <div class="sm:col-span-3 flex flex-wrap gap-6 pt-2 border-t border-[#E5E7EB] text-[13px]">
                <label class="flex items-center gap-2"><input type="checkbox" name="site_show_stats" value="1" @checked(setting('site_show_stats', true))> Show Company Statistics</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="site_show_destinations" value="1" @checked(setting('site_show_destinations', true))> Show Explore Sri Lanka</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="site_show_reviews" value="1" @checked(setting('site_show_reviews', true))> Show Customer Reviews</label>
            </div>
        </div>

        <button class="btn-accent px-8 py-2.5">Save All Settings</button>
    </form>

    <div class="card p-5 space-y-3">
        <h2 class="text-sm font-bold text-[#181D23]">Configurable Payment Methods</h2>
        <form method="POST" action="{{ route('admin.payment-methods.store') }}" class="grid sm:grid-cols-4 gap-2">
            @csrf
            <input name="name" placeholder="Method Name" required class="form-input">
            <input name="code" placeholder="code_slug" required class="form-input">
            <input name="instructions" placeholder="Instructions" class="form-input">
            <button class="btn-secondary text-xs">+ Add Method</button>
        </form>
        <div class="divide-y divide-[#E5E7EB] text-xs">
            @foreach($paymentMethods as $pm)
                <div class="py-2 flex justify-between items-center">
                    <span><strong>{{ $pm->name }}</strong> ({{ $pm->code }}) — {{ $pm->instructions }}</span>
                    <form method="POST" action="{{ route('admin.payment-methods.toggle', $pm) }}">@csrf<button class="font-semibold underline {{ $pm->is_active ? 'text-[#059669]' : 'text-[#DC2626]' }}">{{ $pm->is_active ? 'Enabled' : 'Disabled' }}</button></form>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
