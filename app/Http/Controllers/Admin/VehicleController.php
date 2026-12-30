<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\VehicleDocument;
use App\Models\VehicleImage;
use App\Models\VehicleTransfer;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $query = Vehicle::with(['branch', 'category'])->forBranch(Auth::user());

        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('registration_number', 'like', $term)
                ->orWhere('brand', 'like', $term)
                ->orWhere('model', 'like', $term));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $vehicles = $query->latest()->paginate(15)->withQueryString();
        $branches = Branch::active()->get();
        $categories = VehicleCategory::active()->get();

        return view('admin.vehicles.index', compact('vehicles', 'branches', 'categories'));
    }

    public function create()
    {
        $branches = Branch::active()->get();
        $categories = VehicleCategory::active()->get();
        return view('admin.vehicles.form', ['vehicle' => new Vehicle(), 'branches' => $branches, 'categories' => $categories]);
    }

    public function store(Request $request)
    {
        $data = $this->validateVehicle($request);
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('primary_image_file')) {
            $data['primary_image'] = $request->file('primary_image_file')->store('vehicles', 'public');
        }

        $vehicle = Vehicle::create($data);

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $idx => $file) {
                $path = $file->store('vehicles', 'public');
                VehicleImage::create([
                    'vehicle_id' => $vehicle->id,
                    'path' => $path,
                    'is_primary' => $idx === 0 && !$vehicle->primary_image,
                    'sort_order' => $idx,
                ]);
            }
        }

        AuditService::log('create', 'vehicles', "Added vehicle {$vehicle->name} ({$vehicle->registration_number})", $vehicle);

        return redirect()->route('admin.vehicles.show', $vehicle)->with('success', 'Vehicle created successfully.');
    }

    public function show(Vehicle $vehicle)
    {
        abort_unless(Auth::user()->canAccessBranch($vehicle->branch_id), 403, 'You do not have access to this branch vehicle.');
        $vehicle->load([
            'branch', 'category', 'images', 'documents', 'transfers.fromBranch', 'transfers.toBranch',
            'bookings' => fn ($q) => $q->with('customer')->latest()->limit(10),
            'maintenanceRecords' => fn ($q) => $q->with('supplier')->latest()->limit(10),
            'damages' => fn ($q) => $q->latest()->limit(10),
            'expenses' => fn ($q) => $q->with('category')->latest()->limit(10),
        ]);
        $upcomingCalendar = $vehicle->bookings()
            ->with('customer')
            ->whereIn('status', \App\Models\Booking::BLOCKING_STATUSES)
            ->where('return_at', '>=', now())
            ->orderBy('pickup_at')->limit(10)->get();
        $branches = Branch::active()->get();
        $totalRevenue = $vehicle->bookings()->whereNotIn('status', ['cancelled', 'no_show'])->sum('paid_amount');
        $totalExpenses = $vehicle->expenses()->where('status', 'approved')->sum('amount')
            + $vehicle->maintenanceRecords()->where('status', 'completed')->sum('total_cost');

        return view('admin.vehicles.show', compact('vehicle', 'branches', 'totalRevenue', 'totalExpenses', 'upcomingCalendar'));
    }

    public function edit(Vehicle $vehicle)
    {
        abort_unless(Auth::user()->canAccessBranch($vehicle->branch_id), 403, 'You do not have access to this branch vehicle.');
        $branches = Branch::active()->get();
        $categories = VehicleCategory::active()->get();
        return view('admin.vehicles.form', compact('vehicle', 'branches', 'categories'));
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        abort_unless(Auth::user()->canAccessBranch($vehicle->branch_id), 403, 'You do not have access to this branch vehicle.');
        $data = $this->validateVehicle($request, $vehicle->id);
        $data['is_featured'] = $request->boolean('is_featured');
        $oldStatus = $vehicle->status;

        if ($request->hasFile('primary_image_file')) {
            $data['primary_image'] = $request->file('primary_image_file')->store('vehicles', 'public');
        }

        $vehicle->update($data);

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $idx => $file) {
                VehicleImage::create([
                    'vehicle_id' => $vehicle->id,
                    'path' => $file->store('vehicles', 'public'),
                    'sort_order' => $vehicle->images()->count() + $idx,
                ]);
            }
        }

        $action = $oldStatus !== $vehicle->status ? 'status_change' : 'update';
        AuditService::log($action, 'vehicles', "Updated vehicle {$vehicle->registration_number}", $vehicle, ['status' => $oldStatus], ['status' => $vehicle->status]);

        return redirect()->route('admin.vehicles.show', $vehicle)->with('success', 'Vehicle updated successfully.');
    }

    public function destroy(Vehicle $vehicle)
    {
        if ($vehicle->bookings()->whereIn('status', ['confirmed', 'ready_for_pickup', 'active'])->exists()) {
            return back()->with('error', 'Cannot delete a vehicle with active or confirmed bookings. Mark it inactive/retired instead.');
        }
        $reg = $vehicle->registration_number;
        $vehicle->delete();
        AuditService::log('delete', 'vehicles', "Archived vehicle {$reg}", $vehicle);
        return redirect()->route('admin.vehicles.index')->with('success', 'Vehicle removed from active fleet.');
    }

    public function uploadDocument(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate([
            'type' => ['required', 'in:insurance,revenue_licence,emission_test,registration,lease_agreement,other'],
            'title' => ['required', 'string', 'max:150'],
            'document_number' => ['nullable', 'string', 'max:80'],
            'expiry_date' => ['nullable', 'date'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $data['file'];
        $path = $file->store('vehicle-documents/' . $vehicle->id, 'local');

        VehicleDocument::create([
            'vehicle_id' => $vehicle->id,
            'type' => $data['type'],
            'title' => $data['title'],
            'document_number' => $data['document_number'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'uploaded_by' => Auth::id(),
        ]);

        return back()->with('success', 'Vehicle document uploaded securely.');
    }

    public function downloadDocument(VehicleDocument $document)
    {
        abort_unless(Auth::user()->canAccessBranch($document->vehicle?->branch_id), 403);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);
        return Storage::disk('local')->download($document->file_path, $document->original_name ?? basename($document->file_path));
    }

    public function setPrimaryImage(Vehicle $vehicle, VehicleImage $image)
    {
        abort_unless((int) $image->vehicle_id === (int) $vehicle->id, 404);
        $vehicle->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);
        $vehicle->update(['primary_image' => $image->path]);
        return back()->with('success', 'Primary vehicle image updated.');
    }

    public function deleteImage(Vehicle $vehicle, VehicleImage $image)
    {
        abort_unless((int) $image->vehicle_id === (int) $vehicle->id, 404);
        if (Storage::disk('public')->exists($image->path)) {
            Storage::disk('public')->delete($image->path);
        }
        $wasPrimary = $image->is_primary;
        $image->delete();
        if ($wasPrimary) {
            $next = $vehicle->images()->first();
            $vehicle->update(['primary_image' => $next?->path]);
        }
        return back()->with('success', 'Gallery image removed.');
    }

    public function resolveDamage(Vehicle $vehicle, \App\Models\VehicleDamage $damage)
    {
        abort_unless((int) $damage->vehicle_id === (int) $vehicle->id, 404);
        $damage->update(['is_resolved' => true, 'resolved_at' => now()]);
        AuditService::log('update', 'vehicles', "Marked damage #{$damage->id} resolved on {$vehicle->registration_number}", $damage);
        return back()->with('success', 'Damage marked as resolved.');
    }

    public function transfer(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate([
            'to_branch_id' => ['required', 'exists:branches,id', 'different:' . $vehicle->branch_id],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $fromBranchId = $vehicle->branch_id;
        VehicleTransfer::create([
            'vehicle_id' => $vehicle->id,
            'from_branch_id' => $fromBranchId,
            'to_branch_id' => $data['to_branch_id'],
            'transfer_date' => now(),
            'reason' => $data['reason'] ?? 'Fleet rebalancing',
            'status' => 'completed',
            'transferred_by' => Auth::id(),
            'received_by' => Auth::id(),
            'notes' => $data['notes'] ?? null,
        ]);

        $vehicle->update(['branch_id' => $data['to_branch_id']]);
        AuditService::log('transfer', 'vehicles', "Transferred {$vehicle->registration_number} to branch #{$data['to_branch_id']}", $vehicle);

        return back()->with('success', 'Vehicle transferred to the new branch.');
    }

    protected function validateVehicle(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'category_id' => ['required', 'exists:vehicle_categories,id'],
            'registration_number' => ['required', 'string', 'max:40', Rule::unique('vehicles', 'registration_number')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:150'],
            'brand' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['required', 'integer', 'min:1990', 'max:' . (date('Y') + 1)],
            'transmission' => ['required', 'in:automatic,manual'],
            'fuel_type' => ['required', 'in:petrol,diesel,hybrid,electric'],
            'seats' => ['required', 'integer', 'min:2', 'max:60'],
            'color' => ['required', 'string', 'max:50'],
            'chassis_number' => ['required', 'string', 'max:80', Rule::unique('vehicles', 'chassis_number')->ignore($ignoreId)],
            'engine_number' => ['nullable', 'string', 'max:80'],
            'current_mileage' => ['required', 'integer', 'min:0'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'daily_rate' => ['required', 'numeric', 'min:0'],
            'weekly_rate' => ['nullable', 'numeric', 'min:0'],
            'monthly_rate' => ['nullable', 'numeric', 'min:0'],
            'security_deposit' => ['required', 'numeric', 'min:0'],
            'included_mileage_per_day' => ['required', 'integer', 'min:0'],
            'extra_km_rate' => ['required', 'numeric', 'min:0'],
            'late_return_hourly_rate' => ['required', 'numeric', 'min:0'],
            'ownership_type' => ['required', 'in:company,leased,partner'],
            'owner_name' => ['nullable', 'string', 'max:120'],
            'insurance_provider' => ['nullable', 'string', 'max:120'],
            'insurance_policy_no' => ['nullable', 'string', 'max:80'],
            'insurance_expiry' => ['nullable', 'date'],
            'revenue_licence_no' => ['nullable', 'string', 'max:80'],
            'revenue_licence_expiry' => ['nullable', 'date'],
            'service_due_date' => ['nullable', 'date'],
            'service_due_mileage' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(Vehicle::STATUSES)],
            'features' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'primary_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'gallery.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
    }
}
