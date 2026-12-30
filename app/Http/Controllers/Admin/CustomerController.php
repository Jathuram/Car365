<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerDocument;
use App\Services\AuditService;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::with('branch')->withCount('bookings');

        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(fn ($q) => $q->where('full_name', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->orWhere('id_number', 'like', $term)
                ->orWhere('driving_licence_no', 'like', $term)
                ->orWhere('customer_code', 'like', $term));
        }
        if ($request->filled('status')) {
            match ($request->status) {
                'verified' => $query->where('is_verified', true),
                'unverified' => $query->where('is_verified', false),
                'restricted' => $query->where('is_restricted', true),
                default => null,
            };
        }

        $customers = $query->withSum(['bookings as outstanding_sum' => fn ($q) => $q->whereNotIn('status', ['cancelled', 'no_show'])], 'balance_amount')->latest()->paginate(15)->withQueryString();
        return view('admin.customers.index', compact('customers'));
    }

    public function create()
    {
        $branches = Branch::active()->get();
        return view('admin.customers.form', ['customer' => new Customer(), 'branches' => $branches]);
    }

    public function store(Request $request)
    {
        $data = $this->validateCustomer($request);
        $data['id_number'] = strtoupper($data['id_number']);
        $data['customer_code'] = NumberGenerator::next('CUS', 'customers', 'customer_code', false);
        $data['is_verified'] = $request->boolean('is_verified');
        $data['is_restricted'] = $request->boolean('is_restricted');

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('customer-photos', 'local');
        }

        $customer = Customer::create($data);
        AuditService::log('create', 'customers', "Registered customer {$customer->full_name} ({$customer->customer_code})", $customer);

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer registered successfully.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['branch', 'documents.verifier', 'bookings' => fn ($q) => $q->with('vehicle')->latest(), 'payments' => fn ($q) => $q->latest('paid_at')->limit(15), 'invoices' => fn ($q) => $q->latest()->limit(15)]);
        $outstanding = $customer->outstanding_balance;
        return view('admin.customers.show', compact('customer', 'outstanding'));
    }

    public function edit(Customer $customer)
    {
        $branches = Branch::active()->get();
        return view('admin.customers.form', compact('customer', 'branches'));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $this->validateCustomer($request, $customer->id);
        $data['id_number'] = strtoupper($data['id_number']);
        $data['is_verified'] = $request->boolean('is_verified');
        $data['is_restricted'] = $request->boolean('is_restricted');

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('customer-photos', 'local');
        }

        $customer->update($data);
        AuditService::log('update', 'customers', "Updated customer {$customer->full_name}", $customer);

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer profile updated.');
    }

    public function toggleRestriction(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'is_restricted' => ['required', 'boolean'],
            'restriction_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $customer->update([
            'is_restricted' => $data['is_restricted'],
            'restriction_reason' => $data['is_restricted'] ? $data['restriction_reason'] : null,
        ]);
        AuditService::log('status_change', 'customers', ($data['is_restricted'] ? 'Restricted' : 'Unrestricted') . " customer {$customer->full_name}", $customer);
        return back()->with('success', 'Customer restriction status updated.');
    }

    public function uploadDocument(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'type' => ['required', 'in:nic_front,nic_back,passport,driving_licence_front,driving_licence_back,proof_of_address,other'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $file = $data['file'];
        $path = $file->store('customer-documents/' . $customer->id, 'local');

        CustomerDocument::create([
            'customer_id' => $customer->id,
            'type' => $data['type'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'status' => 'verified',
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Document uploaded and saved to private storage.');
    }

    public function verifyDocument(Request $request, CustomerDocument $document)
    {
        $data = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $document->update([
            'status' => $data['status'],
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'notes' => $data['notes'] ?? $document->notes,
        ]);
        if ($data['status'] === 'verified') {
            $document->customer->update(['is_verified' => true]);
        }
        AuditService::log('verify', 'customers', "Marked document {$document->type} as {$data['status']} for {$document->customer->full_name}", $document);
        return back()->with('success', 'Document status updated.');
    }

    public function downloadDocument(CustomerDocument $document)
    {
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);
        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function checkDuplicate(Request $request)
    {
        $q = $request->input('id_number');
        $email = $request->input('email');
        $existing = Customer::where(function ($query) use ($q, $email) {
            if ($q) $query->orWhere('id_number', strtoupper($q));
            if ($email) $query->orWhere('email', $email);
        })->first(['id', 'customer_code', 'full_name', 'id_number', 'email']);

        return response()->json(['duplicate' => (bool) $existing, 'customer' => $existing]);
    }

    protected function validateCustomer(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'alternate_phone' => ['nullable', 'string', 'max:40'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'id_type' => ['required', 'in:nic,passport'],
            'id_number' => ['required', 'string', 'max:60', Rule::unique('customers', 'id_number')->ignore($ignoreId)],
            'driving_licence_no' => ['nullable', 'string', 'max:60'],
            'licence_expiry' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:80'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'restriction_reason' => ['nullable', 'string', 'max:255'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);
    }
}
