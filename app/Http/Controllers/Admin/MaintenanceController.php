<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\Supplier;
use App\Models\Vehicle;
use App\Services\AuditService;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $query = MaintenanceRecord::with(['vehicle', 'branch', 'supplier']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        $records = $query->latest('start_at')->paginate(15)->withQueryString();
        $schedules = MaintenanceSchedule::with('vehicle')->where('is_active', true)->orderBy('next_due_date')->get();
        $vehicles = Vehicle::orderBy('name')->get();
        $branches = Branch::active()->get();
        $suppliers = Supplier::active()->orderBy('name')->get();

        return view('admin.maintenance.index', compact('records', 'schedules', 'vehicles', 'branches', 'suppliers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'type' => ['required', 'in:preventive,scheduled,repair,inspection,accident'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after_or_equal:start_at'],
            'mileage_at_service' => ['nullable', 'integer', 'min:0'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'parts_cost' => ['nullable', 'numeric', 'min:0'],
            'invoice_no' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'in:scheduled,in_progress,completed,cancelled'],
            'block_bookings' => ['nullable', 'boolean'],
        ]);

        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        $labor = (float) ($data['labor_cost'] ?? 0);
        $parts = (float) ($data['parts_cost'] ?? 0);

        $record = MaintenanceRecord::create([
            'reference_no' => NumberGenerator::next('MNT', 'maintenance_records', 'reference_no'),
            'vehicle_id' => $vehicle->id,
            'branch_id' => $vehicle->branch_id,
            'supplier_id' => $data['supplier_id'] ?? null,
            'type' => $data['type'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'],
            'mileage_at_service' => $data['mileage_at_service'] ?? $vehicle->current_mileage,
            'labor_cost' => $labor,
            'parts_cost' => $parts,
            'total_cost' => $labor + $parts,
            'invoice_no' => $data['invoice_no'] ?? null,
            'status' => $data['status'],
            'block_bookings' => $request->boolean('block_bookings', true),
            'created_by' => Auth::id(),
            'completed_at' => $data['status'] === 'completed' ? now() : null,
        ]);

        if ($data['status'] === 'in_progress') {
            $vehicle->update(['status' => 'maintenance']);
        }

        AuditService::log('create', 'maintenance', "Created maintenance {$record->reference_no} for {$vehicle->registration_number}", $record);
        return back()->with('success', "Maintenance record {$record->reference_no} saved.");
    }

    public function updateStatus(Request $request, MaintenanceRecord $record)
    {
        $data = $request->validate(['status' => ['required', 'in:scheduled,in_progress,completed,cancelled']]);
        $record->update([
            'status' => $data['status'],
            'completed_at' => $data['status'] === 'completed' ? now() : null,
        ]);

        if ($data['status'] === 'in_progress') {
            $record->vehicle->update(['status' => 'maintenance']);
        } elseif (in_array($data['status'], ['completed', 'cancelled'], true) && $record->vehicle->status === 'maintenance') {
            $record->vehicle->update(['status' => 'available']);
        }

        AuditService::log('status_change', 'maintenance', "Maintenance {$record->reference_no} -> {$data['status']}", $record);
        return back()->with('success', 'Maintenance status updated.');
    }

    public function storeSchedule(Request $request)
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'title' => ['required', 'string', 'max:150'],
            'interval_type' => ['required', 'in:date,mileage,both'],
            'interval_days' => ['nullable', 'integer', 'min:1'],
            'interval_km' => ['nullable', 'integer', 'min:100'],
            'next_due_date' => ['nullable', 'date'],
            'next_due_mileage' => ['nullable', 'integer', 'min:0'],
        ]);
        MaintenanceSchedule::create($data + ['is_active' => true]);
        return back()->with('success', 'Preventive maintenance schedule added.');
    }

    public function completeSchedule(MaintenanceSchedule $schedule)
    {
        $vehicle = $schedule->vehicle;
        $schedule->update([
            'last_completed_at' => today(),
            'last_completed_mileage' => $vehicle?->current_mileage ?? $schedule->last_completed_mileage,
            'next_due_date' => $schedule->interval_days ? today()->addDays($schedule->interval_days) : $schedule->next_due_date,
            'next_due_mileage' => ($schedule->interval_km && $vehicle) ? ($vehicle->current_mileage + $schedule->interval_km) : $schedule->next_due_mileage,
        ]);
        AuditService::log('update', 'maintenance', "Marked schedule '{$schedule->title}' completed for {$vehicle?->registration_number}", $schedule);
        return back()->with('success', 'Schedule completed and next due date/mileage updated.');
    }

    public function storeSupplier(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'category' => ['required', 'in:workshop,parts,insurance,fuel,cleaning,general'],
        ]);
        Supplier::create($data + ['is_active' => true]);
        return back()->with('success', 'Supplier saved.');
    }

    public function toggleSupplier(Supplier $supplier)
    {
        $supplier->update(['is_active' => !$supplier->is_active]);
        return back()->with('success', 'Supplier status updated.');
    }
}
