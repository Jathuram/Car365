<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\SeasonalRate;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PricingController extends Controller
{
    public function categories()
    {
        $categories = VehicleCategory::withCount('vehicles')->orderBy('sort_order')->get();
        $seasonalRates = SeasonalRate::with(['category', 'vehicle'])->orderByDesc('priority')->get();
        $addons = Addon::orderBy('name')->get();
        $vehicles = Vehicle::orderBy('name')->get();

        return view('admin.pricing.index', compact('categories', 'seasonalRates', 'addons', 'vehicles'));
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'default_daily_rate' => ['required', 'numeric', 'min:0'],
            'default_deposit' => ['required', 'numeric', 'min:0'],
        ]);
        $data['slug'] = Str::slug($data['name']) . '-' . rand(10, 99);
        VehicleCategory::create($data);
        return back()->with('success', 'Category added.');
    }

    public function storeSeasonalRate(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category_id' => ['nullable', 'exists:vehicle_categories,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'multiplier' => ['required', 'numeric', 'min:0.1', 'max:5'],
            'flat_override' => ['nullable', 'numeric', 'min:0'],
            'weekend_multiplier' => ['required', 'numeric', 'min:0.5', 'max:5'],
            'priority' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
        $rate = SeasonalRate::create($data);
        AuditService::log('create', 'pricing', "Created seasonal rate {$rate->name}", $rate);
        return back()->with('success', 'Seasonal rate rule saved.');
    }

    public function deleteSeasonalRate(SeasonalRate $seasonalRate)
    {
        $seasonalRate->delete();
        return back()->with('success', 'Seasonal rate removed.');
    }

    public function storeAddon(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:40', 'unique:addons,code'],
            'description' => ['nullable', 'string', 'max:500'],
            'pricing_type' => ['required', 'in:per_day,per_booking'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);
        Addon::create($data);
        return back()->with('success', 'Add-on service created.');
    }

    public function updateCategory(Request $request, VehicleCategory $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'default_daily_rate' => ['required', 'numeric', 'min:0'],
            'default_deposit' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $category->update($data);
        AuditService::log('update', 'pricing', "Updated category {$category->name}", $category);
        return back()->with('success', 'Category updated.');
    }

    public function toggleAddon(Addon $addon)
    {
        $addon->update(['is_active' => !$addon->is_active]);
        return back()->with('success', 'Add-on status updated.');
    }

    public function deleteAddon(Addon $addon)
    {
        $addon->delete();
        return back()->with('success', 'Add-on deleted.');
    }
}
