<?php

namespace App\Http\Controllers;

use App\Models\DriverAssignment;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DriverPortalController extends Controller
{
    protected function driver()
    {
        $driver = Auth::user()->driver;
        abort_unless($driver, 403, 'No driver profile linked to this account.');
        return $driver;
    }

    public function dashboard()
    {
        $driver = $this->driver();
        $assignments = $driver->assignments()->with(['booking.customer', 'vehicle', 'booking.pickupBranch'])->latest('start_at')->paginate(12);
        $upcomingCount = $driver->assignments()->where('status', 'assigned')->count();
        $activeCount = $driver->assignments()->where('status', 'started')->count();
        $completedCount = $driver->assignments()->where('status', 'completed')->count();
        $categories = ExpenseCategory::active()->get();

        return view('driver.dashboard', compact('driver', 'assignments', 'upcomingCount', 'activeCount', 'completedCount', 'categories'));
    }

    public function updateTrip(Request $request, DriverAssignment $assignment)
    {
        $driver = $this->driver();
        abort_unless((int) $assignment->driver_id === (int) $driver->id, 403);

        $data = $request->validate([
            'status' => ['required', 'in:started,completed'],
            'start_mileage' => ['nullable', 'integer', 'min:0'],
            'end_mileage' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['status'] === 'started') {
            $assignment->update([
                'status' => 'started',
                'actual_start_at' => $assignment->actual_start_at ?: now(),
                'start_mileage' => $data['start_mileage'] ?? $assignment->vehicle->current_mileage,
                'notes' => $data['notes'] ?? $assignment->notes,
            ]);
            $driver->update(['status' => 'on_trip']);
        } else {
            $assignment->update([
                'status' => 'completed',
                'actual_end_at' => now(),
                'end_mileage' => $data['end_mileage'] ?? $assignment->end_mileage,
                'notes' => $data['notes'] ?? $assignment->notes,
            ]);
            $driver->update(['status' => 'available']);
        }

        return back()->with('success', 'Trip status updated successfully.');
    }

    public function addExpense(Request $request, DriverAssignment $assignment)
    {
        $driver = $this->driver();
        abort_unless((int) $assignment->driver_id === (int) $driver->id, 403);

        $data = $request->validate([
            'category_id' => ['required', 'exists:expense_categories,id'],
            'title' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Expense::create([
            'expense_number' => NumberGenerator::next('EXP', 'expenses', 'expense_number'),
            'category_id' => $data['category_id'],
            'branch_id' => $assignment->booking->pickup_branch_id,
            'vehicle_id' => $assignment->vehicle_id,
            'driver_id' => $driver->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? "Trip {$assignment->booking->booking_number}",
            'amount' => $data['amount'],
            'expense_date' => $data['expense_date'],
            'payment_method' => 'cash',
            'status' => 'pending',
            'recorded_by' => Auth::id(),
        ]);

        $assignment->increment('trip_expenses_total', (float) $data['amount']);

        return back()->with('success', 'Trip expense recorded for approval.');
    }
}
