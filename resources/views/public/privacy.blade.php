@extends('layouts.app')
@section('title', 'Privacy Policy')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="card p-8 space-y-4 text-sm text-[#343D48] leading-relaxed">
        <h1 class="text-2xl font-extrabold text-[#181D23]">Privacy Policy</h1>
        <p>{{ company_name() }} respects your privacy and safeguards personal data submitted during registration, verification, and reservations.</p>
        <p><strong>Sensitive Documents:</strong> Uploaded NIC, passport, and driving licence files are stored in encrypted private storage accessible exclusively to authorized staff for rental verification and are never publicly served.</p>
        <p><strong>Financial Security:</strong> We never store raw credit/debit card numbers or CVV codes on our servers. Only transaction authorization references are logged for audit compliance.</p>
        <p><strong>Data Retention &amp; Contact:</strong> For privacy inquiries, email {{ setting('company_email') }}.</p>
    </div>
</div>
@endsection
