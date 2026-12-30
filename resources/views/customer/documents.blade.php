@extends('layouts.app')
@section('title', 'My Documents')
@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
    <h1 class="text-2xl font-extrabold text-[#181D23]">My Verification Documents</h1>
    <div class="card p-6">
        <p class="text-xs text-[#475467] mb-4">Documents are stored in encrypted private storage accessible only to authorized verification staff.</p>
        <form method="POST" action="{{ route('customer.documents.upload') }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-3 items-end">
            @csrf
            <div>
                <label class="form-label">Document Type</label>
                <select name="type" required class="form-input">
                    <option value="nic_front">NIC Front</option>
                    <option value="nic_back">NIC Back</option>
                    <option value="passport">Passport Bio Page</option>
                    <option value="driving_licence_front">Driving Licence Front</option>
                    <option value="driving_licence_back">Driving Licence Back</option>
                    <option value="proof_of_address">Proof of Address</option>
                </select>
            </div>
            <div>
                <label class="form-label">File (JPG, PNG, PDF • Max 5MB)</label>
                <input type="file" name="file" required accept=".jpg,.jpeg,.png,.pdf" class="form-input">
            </div>
            <button type="submit" class="btn-accent">Upload Securely</button>
        </form>
    </div>
    <div class="card overflow-x-auto">
        <table class="w-full divide-y divide-[#E5E7EB]">
            <thead class="bg-slate-50"><tr><th class="th">Type</th><th class="th">File</th><th class="th">Uploaded</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-[#E5E7EB]">
                @forelse($documents as $doc)
                    <tr>
                        <td class="td font-semibold capitalize">{{ str_replace('_', ' ', $doc->type) }}</td>
                        <td class="td text-xs">{{ $doc->original_name }}</td>
                        <td class="td text-xs">{{ $doc->created_at->format('d M Y H:i') }}</td>
                        <td class="td"><x-status-badge :status="$doc->status" /></td>
                        <td class="td text-right"><a href="{{ route('customer.documents.download', $doc) }}" class="text-xs font-semibold text-[#181D23] hover:underline">Download</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="td text-center py-6 text-[#667085]">No documents uploaded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
