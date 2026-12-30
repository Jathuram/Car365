<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Driver;
use App\Services\AuditService;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DriverController extends Controller
{
    public function index(Request $request)
    {
        $query = Driver::with('branch')->withCount(['assignments', 'bookings']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(fn ($q) => $q->where('full_name', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->orWhere('licence_number', 'like', $term));
        }
        $drivers = $query->orderBy('full_name')->paginate(15)->withQueryString();
        $branches = Branch::active()->get();

        return view('admin.drivers.index', compact('drivers', 'branches'));
    }

    public function store(Request $request)
    {
        $data = $this->validateDriver($request);
        $data['driver_code'] = NumberGenerator::next('DRV', 'drivers', 'driver_code', false);
        $driver = Driver::create($data);
        AuditService::log('create', 'drivers', "Created driver {$driver->full_name}", $driver);
        return back()->with('success', 'Driver added successfully.');
    }

    public function show(Driver $driver)
    {
        $driver->load(['branch', 'assignments' => fn ($q) => $q->with(['booking.customer', 'vehicle'])->latest('start_at')->limit(20), 'expenses']);
        $totalTrips = $driver->assignments()->where('status', 'completed')->count();
        $totalAllowances = $driver->assignments()->where('status', 'completed')->sum('allowance_amount');
        return view('admin.drivers.show', compact('driver', 'totalTrips', 'totalAllowances'));
    }

    public function update(Request $request, Driver $driver)
    {
        $data = $this->validateDriver($request, $driver->id);
        $driver->update($data);
        AuditService::log('update', 'drivers', "Updated driver {$driver->full_name}", $driver);
        return back()->with('success', 'Driver updated successfully.');
    }

    protected function validateDriver(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'nic_number' => ['nullable', 'string', 'max:60'],
            'licence_number' => ['required', 'string', 'max:60', Rule::unique('drivers', 'licence_number')->ignore($ignoreId)],
            'licence_expiry' => ['required', 'date'],
            'daily_rate' => ['required', 'numeric', 'min:0'],
            'allowance_per_day' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:available,on_trip,off_duty,inactive'],
            'joining_date' => ['nullable', 'date'],
            'emergency_contact' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
