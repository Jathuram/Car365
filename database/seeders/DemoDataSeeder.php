<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Review;
use App\Models\Role;
use App\Models\SeasonalRate;
use App\Models\Supplier;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\VehicleHandover;
use App\Models\VehicleReturn;
use App\Services\AuditService;
use App\Services\BookingService;
use App\Services\NumberGenerator;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('email', 'admin@ceylondrive.lk')->exists()) {
            return;
        }

        $roles = Role::pluck('id', 'slug');
        $colombo = Branch::where('code', 'CMB-HQ')->first();
        $kandy = Branch::where('code', 'KDY-01')->first();
        $negombo = Branch::where('code', 'BIA-01')->first();

        // 1. Staff Users (default dev password documented cleanly in README)
        $admin = User::create([
            'role_id' => $roles['super_admin'],
            'branch_id' => null,
            'name' => 'Kavinda Jayawardena',
            'email' => 'admin@ceylondrive.lk',
            'phone' => '+94 77 100 0001',
            'password' => Hash::make('Admin@12345'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $manager = User::create([
            'role_id' => $roles['manager'],
            'branch_id' => $colombo->id,
            'name' => 'Nimal Perera',
            'email' => 'manager@ceylondrive.lk',
            'phone' => '+94 77 100 0002',
            'password' => Hash::make('Manager@12345'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $officer = User::create([
            'role_id' => $roles['rental_officer'],
            'branch_id' => $colombo->id,
            'name' => 'Tharushi Silva',
            'email' => 'officer@ceylondrive.lk',
            'phone' => '+94 77 100 0003',
            'password' => Hash::make('Officer@12345'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $accountant = User::create([
            'role_id' => $roles['accountant'],
            'branch_id' => $colombo->id,
            'name' => 'Chathura Fernando',
            'email' => 'accountant@ceylondrive.lk',
            'phone' => '+94 77 100 0004',
            'password' => Hash::make('Account@12345'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $driverUser = User::create([
            'role_id' => $roles['driver'],
            'branch_id' => $colombo->id,
            'name' => 'Ranjith Kumara',
            'email' => 'driver@ceylondrive.lk',
            'phone' => '+94 77 200 0001',
            'password' => Hash::make('Driver@12345'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $customerUser = User::create([
            'role_id' => $roles['customer'],
            'branch_id' => null,
            'name' => 'Shehan De Silva',
            'email' => 'customer@ceylondrive.lk',
            'phone' => '+94 77 300 0001',
            'password' => Hash::make('Customer@12345'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // 2. Generate crisp local SVG car images into public/images/vehicles
        $imgDir = public_path('images/vehicles');
        if (!is_dir($imgDir)) {
            mkdir($imgDir, 0755, true);
        }
        if (!file_exists(public_path('images/vehicle-placeholder.svg'))) {
            $this->generatePlaceholderSvg(public_path('images/vehicle-placeholder.svg'), 'CeylonDrive', '#14213D', '#FCA311', 'sedan');
        }

        // 3. Categories & Fleet (12 vehicles)
        $cats = VehicleCategory::pluck('id', 'slug');
        $vehicleData = [
            ['reg' => 'CAA-4821', 'name' => 'Toyota Aqua Hybrid', 'brand' => 'Toyota', 'model' => 'Aqua', 'year' => 2021, 'cat' => 'hybrid', 'branch' => $colombo, 'trans' => 'automatic', 'fuel' => 'hybrid', 'seats' => 5, 'color' => 'Pearl White', 'chassis' => 'NHP10-2481001', 'mileage' => 38400, 'daily' => 9500, 'weekly' => 58000, 'monthly' => 210000, 'hourly' => 1800, 'deposit' => 35000, 'status' => 'available', 'featured' => true, 'tint' => '#1E3A5F', 'shape' => 'hatch'],
            ['reg' => 'CAB-9104', 'name' => 'Suzuki Wagon R FZ', 'brand' => 'Suzuki', 'model' => 'Wagon R', 'year' => 2022, 'cat' => 'economy', 'branch' => $colombo, 'trans' => 'automatic', 'fuel' => 'hybrid', 'seats' => 4, 'color' => 'Silver Metallic', 'chassis' => 'MH55S-5091002', 'mileage' => 29100, 'daily' => 6500, 'weekly' => 40000, 'monthly' => 145000, 'hourly' => 1300, 'deposit' => 25000, 'status' => 'available', 'featured' => true, 'tint' => '#334155', 'shape' => 'hatch'],
            ['reg' => 'CAD-3318', 'name' => 'Toyota Corolla Axio', 'brand' => 'Toyota', 'model' => 'Axio', 'year' => 2020, 'cat' => 'sedan', 'branch' => $colombo, 'trans' => 'automatic', 'fuel' => 'hybrid', 'seats' => 5, 'color' => 'Graphite Grey', 'chassis' => 'NKE165-3318003', 'mileage' => 51200, 'daily' => 10500, 'weekly' => 65000, 'monthly' => 235000, 'hourly' => 2000, 'deposit' => 40000, 'status' => 'available', 'featured' => true, 'tint' => '#14213D', 'shape' => 'sedan'],
            ['reg' => 'CBE-7740', 'name' => 'Honda Civic RS Turbo', 'brand' => 'Honda', 'model' => 'Civic', 'year' => 2022, 'cat' => 'sedan', 'branch' => $negombo, 'trans' => 'automatic', 'fuel' => 'petrol', 'seats' => 5, 'color' => 'Rallye Red', 'chassis' => 'FC1-7740004', 'mileage' => 21400, 'daily' => 14500, 'weekly' => 90000, 'monthly' => 330000, 'hourly' => 2800, 'deposit' => 55000, 'status' => 'available', 'featured' => true, 'tint' => '#991B1B', 'shape' => 'sedan'],
            ['reg' => 'CBF-5529', 'name' => 'Toyota Land Cruiser Prado', 'brand' => 'Toyota', 'model' => 'Prado TX-L', 'year' => 2021, 'cat' => 'suv', 'branch' => $colombo, 'trans' => 'automatic', 'fuel' => 'diesel', 'seats' => 7, 'color' => 'Attitude Black', 'chassis' => 'GDJ150-5529005', 'mileage' => 44800, 'daily' => 28500, 'weekly' => 178000, 'monthly' => 660000, 'hourly' => 5200, 'deposit' => 90000, 'status' => 'available', 'featured' => true, 'tint' => '#0F172A', 'shape' => 'suv'],
            ['reg' => 'CBG-1208', 'name' => 'Toyota CHR GT Turbo', 'brand' => 'Toyota', 'model' => 'C-HR', 'year' => 2021, 'cat' => 'suv', 'branch' => $kandy, 'trans' => 'automatic', 'fuel' => 'petrol', 'seats' => 5, 'color' => 'Ocean Blue', 'chassis' => 'NGX50-1208006', 'mileage' => 31500, 'daily' => 15500, 'weekly' => 96000, 'monthly' => 350000, 'hourly' => 3000, 'deposit' => 50000, 'status' => 'available', 'featured' => true, 'tint' => '#0369A1', 'shape' => 'suv'],
            ['reg' => 'CBH-8811', 'name' => 'Toyota KDH Highroof', 'brand' => 'Toyota', 'model' => 'HiAce KDH', 'year' => 2020, 'cat' => 'van', 'branch' => $negombo, 'trans' => 'automatic', 'fuel' => 'diesel', 'seats' => 14, 'color' => 'Ice White', 'chassis' => 'KDH223-8811007', 'mileage' => 67900, 'daily' => 17500, 'weekly' => 108000, 'monthly' => 395000, 'hourly' => 3400, 'deposit' => 50000, 'status' => 'available', 'featured' => false, 'tint' => '#475569', 'shape' => 'van'],
            ['reg' => 'CBJ-4012', 'name' => 'Mercedes-Benz E200 AMG', 'brand' => 'Mercedes-Benz', 'model' => 'E200', 'year' => 2023, 'cat' => 'luxury', 'branch' => $colombo, 'trans' => 'automatic', 'fuel' => 'petrol', 'seats' => 5, 'color' => 'Obsidian Black', 'chassis' => 'WDD213-4012008', 'mileage' => 14200, 'daily' => 38000, 'weekly' => 240000, 'monthly' => 890000, 'hourly' => 7000, 'deposit' => 125000, 'status' => 'available', 'featured' => true, 'tint' => '#111827', 'shape' => 'sedan'],
            ['reg' => 'CBK-6690', 'name' => 'Perodua Axia G', 'brand' => 'Perodua', 'model' => 'Axia', 'year' => 2021, 'cat' => 'economy', 'branch' => $kandy, 'trans' => 'automatic', 'fuel' => 'petrol', 'seats' => 5, 'color' => 'Midnight Blue', 'chassis' => 'PM2B20-6690009', 'mileage' => 42300, 'daily' => 6200, 'weekly' => 38000, 'monthly' => 138000, 'hourly' => 1200, 'deposit' => 25000, 'status' => 'available', 'featured' => false, 'tint' => '#1E40AF', 'shape' => 'hatch'],
            ['reg' => 'CBL-2190', 'name' => 'Nissan X-Trail Hybrid', 'brand' => 'Nissan', 'model' => 'X-Trail', 'year' => 2020, 'cat' => 'suv', 'branch' => $kandy, 'trans' => 'automatic', 'fuel' => 'hybrid', 'seats' => 5, 'color' => 'Titanium Bronze', 'chassis' => 'HT32-2190010', 'mileage' => 53600, 'daily' => 18000, 'weekly' => 112000, 'monthly' => 410000, 'hourly' => 3500, 'deposit' => 60000, 'status' => 'available', 'featured' => false, 'tint' => '#78350F', 'shape' => 'suv'],
            ['reg' => 'CBM-7452', 'name' => 'Honda Vezel RS Sensing', 'brand' => 'Honda', 'model' => 'Vezel', 'year' => 2022, 'cat' => 'hybrid', 'branch' => $negombo, 'trans' => 'automatic', 'fuel' => 'hybrid', 'seats' => 5, 'color' => 'Platinum White', 'chassis' => 'RU3-7452011', 'mileage' => 26800, 'daily' => 13500, 'weekly' => 84000, 'monthly' => 305000, 'hourly' => 2600, 'deposit' => 45000, 'status' => 'available', 'featured' => true, 'tint' => '#0F766E', 'shape' => 'suv'],
            ['reg' => 'CBN-9903', 'name' => 'Mitsubishi Montero Sport', 'brand' => 'Mitsubishi', 'model' => 'Montero Sport', 'year' => 2021, 'cat' => 'suv', 'branch' => $colombo, 'trans' => 'automatic', 'fuel' => 'diesel', 'seats' => 7, 'color' => 'Deep Green', 'chassis' => 'KS1W-9903012', 'mileage' => 48100, 'daily' => 24000, 'weekly' => 150000, 'monthly' => 550000, 'hourly' => 4500, 'deposit' => 80000, 'status' => 'maintenance', 'featured' => false, 'tint' => '#14532D', 'shape' => 'suv'],
        ];

        $vehicles = [];
        foreach ($vehicleData as $i => $v) {
            $slugName = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $v['name']));
            $realWebp = 'images/site/vehicles/' . $slugName . '.webp';
            if (file_exists(public_path($realWebp))) {
                $primaryImagePath = $realWebp;
            } else {
                $svgSlug = $slugName . '-' . ($i + 1) . '.svg';
                $this->generatePlaceholderSvg(public_path('images/vehicles/' . $svgSlug), $v['name'], $v['tint'], '#FCA311', $v['shape'], $v['reg']);
                $primaryImagePath = 'images/vehicles/' . $svgSlug;
            }

            $veh = Vehicle::create([
                'branch_id' => $v['branch']->id,
                'category_id' => $cats[$v['cat']],
                'registration_number' => $v['reg'],
                'name' => $v['name'],
                'brand' => $v['brand'],
                'model' => $v['model'],
                'year' => $v['year'],
                'transmission' => $v['trans'],
                'fuel_type' => $v['fuel'],
                'seats' => $v['seats'],
                'color' => $v['color'],
                'chassis_number' => $v['chassis'],
                'engine_number' => 'ENG-' . str_pad((string) ($i + 101), 6, '0', STR_PAD_LEFT),
                'current_mileage' => $v['mileage'],
                'hourly_rate' => $v['hourly'],
                'daily_rate' => $v['daily'],
                'weekly_rate' => $v['weekly'],
                'monthly_rate' => $v['monthly'],
                'security_deposit' => $v['deposit'],
                'included_mileage_per_day' => 100,
                'extra_km_rate' => $v['cat'] === 'luxury' ? 180 : ($v['cat'] === 'suv' ? 120 : 80),
                'late_return_hourly_rate' => $v['cat'] === 'luxury' ? 3500 : 1200,
                'ownership_type' => $i % 4 === 0 ? 'partner' : 'company',
                'owner_name' => $i % 4 === 0 ? 'CeylonDrive Partner Fleet' : 'CeylonDrive Pvt Ltd',
                'insurance_provider' => 'Ceylinco General Insurance',
                'insurance_policy_no' => 'POL-2026-' . (1000 + $i),
                'insurance_expiry' => $i === 2 ? now()->addDays(12) : now()->addMonths(8 + ($i % 4)),
                'revenue_licence_no' => 'RL-WP-' . (5000 + $i),
                'revenue_licence_expiry' => $i === 5 ? now()->addDays(18) : now()->addMonths(7 + ($i % 5)),
                'service_due_date' => $i === 1 ? now()->addDays(10) : now()->addMonths(3),
                'service_due_mileage' => $v['mileage'] + ($i === 3 ? 250 : 4500),
                'status' => $v['status'],
                'is_featured' => $v['featured'],
                'primary_image' => null,
                'features' => 'Air Conditioning, Bluetooth Audio, Reverse Camera, Airbags, USB Charging, ABS Brakes',
            ]);
            // Store relative path directly accessible via asset(...)
            $veh->update(['primary_image' => $primaryImagePath]);
            $vehicles[] = $veh;

            MaintenanceSchedule::create([
                'vehicle_id' => $veh->id,
                'title' => 'Routine 5,000 km Service & Oil Change',
                'interval_type' => 'both',
                'interval_days' => 120,
                'interval_km' => 5000,
                'next_due_date' => $i === 1 ? now()->addDays(10) : now()->addDays(75),
                'next_due_mileage' => $veh->current_mileage + ($i === 3 ? 250 : 4500),
                'last_completed_at' => now()->subDays(45),
                'last_completed_mileage' => max(0, $veh->current_mileage - 500),
                'reminder_days_before' => 14,
                'reminder_km_before' => 500,
                'is_active' => true,
            ]);
        }

        // 4. Seasonal Rates
        SeasonalRate::create([
            'name' => 'December Peak Season',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
            'multiplier' => 1.15,
            'weekend_multiplier' => 1.05,
            'priority' => 20,
            'is_active' => true,
        ]);

        // 5. Drivers
        $driver1 = Driver::create([
            'user_id' => $driverUser->id,
            'branch_id' => $colombo->id,
            'driver_code' => 'DRV-00001',
            'full_name' => 'Ranjith Kumara',
            'phone' => '+94 77 200 0001',
            'email' => 'driver@ceylondrive.lk',
            'nic_number' => '841234567V',
            'licence_number' => 'B-4488123',
            'licence_expiry' => now()->addYears(3),
            'daily_rate' => 3500,
            'allowance_per_day' => 1200,
            'status' => 'available',
            'joining_date' => now()->subYears(2),
            'address' => 'Maharagama, Colombo',
            'rating_avg' => 4.9,
        ]);
        $driver2 = Driver::create([
            'branch_id' => $kandy->id,
            'driver_code' => 'DRV-00002',
            'full_name' => 'Anura Bandara',
            'phone' => '+94 77 200 0002',
            'email' => 'anura.driver@ceylondrive.lk',
            'nic_number' => '892345678V',
            'licence_number' => 'B-5599234',
            'licence_expiry' => now()->addDays(22), // Expiry alert
            'daily_rate' => 3500,
            'allowance_per_day' => 1200,
            'status' => 'available',
            'joining_date' => now()->subYear(),
            'address' => 'Katugastota, Kandy',
            'rating_avg' => 4.8,
        ]);
        Driver::create([
            'branch_id' => $negombo->id,
            'driver_code' => 'DRV-00003',
            'full_name' => 'Suresh Rajapaksa',
            'phone' => '+94 77 200 0003',
            'email' => 'suresh.driver@ceylondrive.lk',
            'nic_number' => '913456789V',
            'licence_number' => 'B-6611345',
            'licence_expiry' => now()->addYears(4),
            'daily_rate' => 4000,
            'allowance_per_day' => 1500,
            'status' => 'available',
            'joining_date' => now()->subMonths(18),
            'address' => 'Negombo Town',
            'rating_avg' => 5.0,
        ]);

        // 6. Customers
        $customers = [];
        $custRows = [
            [$customerUser->id, $colombo->id, 'Shehan De Silva', 'customer@ceylondrive.lk', '+94 77 300 0001', 'nic', '921234567V', 'DL-9212345', now()->addYears(2), 'Colombo 05', true, false],
            [null, $colombo->id, 'Amaya Wickramasinghe', 'amaya.w@gmail.com', '+94 71 456 7890', 'nic', '955678912V', 'DL-9556789', now()->addYears(3), 'Nugegoda', true, false],
            [null, $negombo->id, 'David Henderson', 'd.henderson@outlook.co.uk', '+44 7700 900123', 'passport', 'UK88412903', 'UK-IDP-4412', now()->addYears(1), 'United Kingdom', true, false],
            [null, $kandy->id, 'Ruwanthi Gunasekara', 'ruwanthi.g@gmail.com', '+94 76 789 0123', 'nic', '887654321V', 'DL-8876543', now()->addDays(20), 'Kandy', true, false],
            [null, $colombo->id, 'Fazil Mohamed', 'fazil.m@gmail.com', '+94 77 555 2233', 'nic', '904443322V', 'DL-9044433', now()->addYears(4), 'Dehiwala', true, false],
            [null, $negombo->id, 'Priya Ramanathan', 'priya.r@yahoo.com', '+94 77 888 1122', 'nic', '936667788V', 'DL-9366677', now()->addYears(2), 'Negombo', false, false],
            [null, $colombo->id, 'Kasun Rajapakse', 'kasun.r@gmail.com', '+94 70 222 3344', 'nic', '911122334V', 'DL-9111223', now()->addYears(3), 'Moratuwa', true, true],
        ];
        foreach ($custRows as $idx => $c) {
            $customers[] = Customer::create([
                'user_id' => $c[0],
                'branch_id' => $c[1],
                'customer_code' => 'CUS-' . str_pad((string) ($idx + 1), 5, '0', STR_PAD_LEFT),
                'full_name' => $c[2],
                'email' => $c[3],
                'phone' => $c[4],
                'id_type' => $c[5],
                'id_number' => $c[6],
                'driving_licence_no' => $c[7],
                'licence_expiry' => $c[8],
                'city' => $c[9],
                'address' => $c[9] . ', Sri Lanka',
                'is_verified' => $c[10],
                'is_restricted' => $c[11],
                'restriction_reason' => $c[11] ? 'Previous unresolved late fee dispute.' : null,
            ]);
        }

        // 7. Maintenance record for vehicle 12 (Montero Sport)
        $workshop = Supplier::where('category', 'workshop')->first();
        MaintenanceRecord::create([
            'reference_no' => 'MNT-' . now()->format('Y') . '-00001',
            'vehicle_id' => $vehicles[11]->id,
            'branch_id' => $colombo->id,
            'supplier_id' => $workshop?->id,
            'type' => 'repair',
            'title' => 'Suspension & Brake Pad Replacement',
            'description' => 'Front brake pads worn; rear shock absorber check.',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(2),
            'mileage_at_service' => $vehicles[11]->current_mileage,
            'labor_cost' => 18500,
            'parts_cost' => 42000,
            'total_cost' => 60500,
            'invoice_no' => 'WS-8841',
            'status' => 'in_progress',
            'block_bookings' => true,
            'created_by' => $manager->id,
        ]);

        // 8. Realistic Bookings via BookingService
        auth()->login($admin);
        $bookingService = app(BookingService::class);
        $cash = PaymentMethod::where('code', 'cash')->first();
        $bank = PaymentMethod::where('code', 'bank_transfer')->first();
        $card = PaymentMethod::where('code', 'card')->first();
        $gps = Addon::where('code', 'GPS')->first();
        $wifi = Addon::where('code', 'WIFI')->first();

        // Completed booking #1 (past month)
        $b1 = $bookingService->createBooking([
            'customer_id' => $customers[0]->id,
            'vehicle_id' => $vehicles[0]->id,
            'pickup_branch_id' => $colombo->id,
            'return_branch_id' => $colombo->id,
            'rental_type' => 'self_drive',
            'pickup_at' => now()->subDays(22)->setTime(9, 0),
            'return_at' => now()->subDays(18)->setTime(9, 0),
            'addons' => $gps ? [['id' => $gps->id, 'quantity' => 1]] : [],
            'booking_source' => 'online',
            'status' => 'confirmed',
        ]);
        VehicleHandover::create([
            'handover_number' => NumberGenerator::next('HND', 'vehicle_handovers', 'handover_number'),
            'booking_id' => $b1->id, 'vehicle_id' => $b1->vehicle_id, 'staff_id' => $officer->id,
            'handover_at' => $b1->pickup_at, 'starting_mileage' => 37800, 'fuel_level' => 'full',
            'overall_condition' => 'excellent', 'customer_acknowledged' => true,
            'documents_verified' => true, 'payment_verified' => true,
            'accessories_checklist' => ['spare_wheel' => true, 'jack' => true, 'first_aid' => true, 'toolkit' => true],
        ]);
        VehicleReturn::create([
            'return_number' => NumberGenerator::next('RET', 'vehicle_returns', 'return_number'),
            'booking_id' => $b1->id, 'vehicle_id' => $b1->vehicle_id, 'staff_id' => $officer->id,
            'returned_at' => $b1->return_at, 'ending_mileage' => 38180, 'fuel_level' => 'full',
            'overall_condition' => 'excellent', 'km_driven' => 380, 'allowed_km' => 400, 'extra_km' => 0,
            'deposit_held' => $b1->security_deposit, 'deposit_deducted' => 0, 'deposit_refundable' => $b1->security_deposit,
            'next_vehicle_status' => 'available',
        ]);
        Payment::create([
            'receipt_number' => NumberGenerator::next('RCP', 'payments', 'receipt_number'),
            'booking_id' => $b1->id, 'invoice_id' => $b1->invoices()->first()?->id,
            'customer_id' => $b1->customer_id, 'branch_id' => $b1->pickup_branch_id,
            'payment_method_id' => $card?->id, 'method_code' => 'card',
            'payment_type' => 'rental', 'amount' => $b1->total_amount,
            'reference_number' => 'POS-881203', 'paid_at' => now()->subDays(22), 'status' => 'completed',
            'received_by' => $accountant->id,
        ]);
        $b1->update(['status' => 'completed', 'actual_return_at' => $b1->return_at]);
        $b1->recalculateFinancials();
        $b1->securityDeposit()->update(['collected_amount' => $b1->security_deposit, 'refunded_amount' => $b1->security_deposit, 'status' => 'refunded']);
        $bookingService->generateAgreement($b1);

        // Completed booking #2 (this month)
        $b2 = $bookingService->createBooking([
            'customer_id' => $customers[2]->id,
            'vehicle_id' => $vehicles[4]->id,
            'pickup_branch_id' => $negombo->id,
            'return_branch_id' => $colombo->id,
            'rental_type' => 'chauffeur',
            'driver_id' => $driver1->id,
            'pickup_at' => now()->subDays(10)->setTime(10, 0),
            'return_at' => now()->subDays(5)->setTime(18, 0),
            'addons' => $wifi ? [['id' => $wifi->id, 'quantity' => 1]] : [],
            'booking_source' => 'online',
            'status' => 'confirmed',
        ]);
        Payment::create([
            'receipt_number' => NumberGenerator::next('RCP', 'payments', 'receipt_number'),
            'booking_id' => $b2->id, 'invoice_id' => $b2->invoices()->first()?->id,
            'customer_id' => $b2->customer_id, 'branch_id' => $b2->pickup_branch_id,
            'payment_method_id' => $bank?->id, 'method_code' => 'bank_transfer',
            'payment_type' => 'rental', 'amount' => $b2->total_amount,
            'reference_number' => 'TRF-552198', 'paid_at' => now()->subDays(9), 'status' => 'completed',
            'received_by' => $accountant->id,
        ]);
        $b2->update(['status' => 'completed', 'actual_return_at' => $b2->return_at]);
        $b2->driverAssignment?->update(['status' => 'completed', 'actual_start_at' => $b2->pickup_at, 'actual_end_at' => $b2->return_at]);
        $b2->recalculateFinancials();
        $b2->securityDeposit()->update(['collected_amount' => $b2->security_deposit, 'refunded_amount' => $b2->security_deposit, 'status' => 'refunded']);

        // Active rental (currently out!)
        $b3 = $bookingService->createBooking([
            'customer_id' => $customers[1]->id,
            'vehicle_id' => $vehicles[2]->id,
            'pickup_branch_id' => $colombo->id,
            'return_branch_id' => $colombo->id,
            'rental_type' => 'self_drive',
            'pickup_at' => now()->subDays(2)->setTime(9, 0),
            'return_at' => now()->addDays(2)->setTime(9, 0),
            'booking_source' => 'counter',
            'status' => 'active',
        ]);
        $vehicles[2]->update(['status' => 'rented']);
        Payment::create([
            'receipt_number' => NumberGenerator::next('RCP', 'payments', 'receipt_number'),
            'booking_id' => $b3->id, 'invoice_id' => $b3->invoices()->first()?->id,
            'customer_id' => $b3->customer_id, 'branch_id' => $b3->pickup_branch_id,
            'payment_method_id' => $cash?->id, 'method_code' => 'cash',
            'payment_type' => 'advance', 'amount' => round($b3->total_amount * 0.5, 2),
            'paid_at' => now()->subDays(2), 'status' => 'completed', 'received_by' => $officer->id,
        ]);
        $b3->recalculateFinancials();
        $b3->securityDeposit()->update(['collected_amount' => $b3->security_deposit, 'status' => 'held']);
        $bookingService->generateAgreement($b3);
        VehicleHandover::create([
            'handover_number' => NumberGenerator::next('HND', 'vehicle_handovers', 'handover_number'),
            'booking_id' => $b3->id, 'vehicle_id' => $b3->vehicle_id, 'staff_id' => $officer->id,
            'handover_at' => $b3->pickup_at, 'starting_mileage' => 51200, 'fuel_level' => 'three_quarter',
            'overall_condition' => 'good', 'customer_acknowledged' => true,
            'documents_verified' => true, 'payment_verified' => true,
            'accessories_checklist' => ['spare_wheel' => true, 'jack' => true, 'first_aid' => true, 'toolkit' => true],
        ]);

        // Overdue rental!
        $b4 = $bookingService->createBooking([
            'customer_id' => $customers[4]->id,
            'vehicle_id' => $vehicles[8]->id,
            'pickup_branch_id' => $kandy->id,
            'return_branch_id' => $kandy->id,
            'rental_type' => 'self_drive',
            'pickup_at' => now()->subDays(5)->setTime(10, 0),
            'return_at' => now()->subHours(6),
            'booking_source' => 'counter',
            'status' => 'active',
        ]);
        $vehicles[8]->update(['status' => 'rented']);
        Payment::create([
            'receipt_number' => NumberGenerator::next('RCP', 'payments', 'receipt_number'),
            'booking_id' => $b4->id, 'invoice_id' => $b4->invoices()->first()?->id,
            'customer_id' => $b4->customer_id, 'branch_id' => $b4->pickup_branch_id,
            'payment_method_id' => $cash?->id, 'method_code' => 'cash',
            'payment_type' => 'advance', 'amount' => 15000,
            'paid_at' => now()->subDays(5), 'status' => 'completed', 'received_by' => $officer->id,
        ]);
        $b4->recalculateFinancials();
        $b4->securityDeposit()->update(['collected_amount' => $b4->security_deposit, 'status' => 'held']);

        // Confirmed upcoming (today pickup)
        $b5 = $bookingService->createBooking([
            'customer_id' => $customers[3]->id,
            'vehicle_id' => $vehicles[5]->id,
            'pickup_branch_id' => $kandy->id,
            'return_branch_id' => $kandy->id,
            'rental_type' => 'chauffeur',
            'driver_id' => $driver2->id,
            'pickup_at' => now()->addHours(2),
            'return_at' => now()->addDays(3)->setTime(17, 0),
            'booking_source' => 'phone',
            'status' => 'confirmed',
        ]);
        $vehicles[5]->update(['status' => 'reserved']);

        // Pending online booking
        $bookingService->createBooking([
            'customer_id' => $customers[5]->id,
            'vehicle_id' => $vehicles[7]->id,
            'pickup_branch_id' => $colombo->id,
            'return_branch_id' => $colombo->id,
            'rental_type' => 'self_drive',
            'pickup_at' => now()->addDays(4)->setTime(9, 0),
            'return_at' => now()->addDays(6)->setTime(9, 0),
            'booking_source' => 'online',
            'status' => 'pending',
            'special_requests' => 'Wedding convoy — please ensure full detailing.',
        ]);

        // 9. Expenses
        $expCats = ExpenseCategory::pluck('id', 'code');
        $expenses = [
            ['FUEL', $colombo->id, $vehicles[2]->id, 'Fuel Top-up before handover', 8500, now()->subDays(2), 'approved'],
            ['CLEAN', $colombo->id, $vehicles[0]->id, 'Full Interior & Exterior Detailing', 6500, now()->subDays(18), 'approved'],
            ['MAINT', $colombo->id, $vehicles[11]->id, 'Parts advance for brake replacement', 25000, now()->subDay(), 'approved'],
            ['OFFICE', $colombo->id, null, 'Electricity & Fibre Internet', 32000, now()->subDays(5), 'approved'],
            ['DRIVER', $negombo->id, null, 'Chauffeur Tour Allowance', 6000, now()->subDays(5), 'approved'],
            ['TOLLS', $kandy->id, $vehicles[5]->id, 'Southern Expressway Toll Top-up', 3500, now()->subDays(3), 'pending'],
        ];
        foreach ($expenses as $e) {
            Expense::create([
                'expense_number' => NumberGenerator::next('EXP', 'expenses', 'expense_number'),
                'category_id' => $expCats[$e[0]],
                'branch_id' => $e[1],
                'vehicle_id' => $e[2],
                'title' => $e[3],
                'amount' => $e[4],
                'expense_date' => $e[5],
                'payment_method' => 'cash',
                'status' => $e[6],
                'recorded_by' => $accountant->id,
                'approved_by' => $e[6] === 'approved' ? $manager->id : null,
                'approved_at' => $e[6] === 'approved' ? now()->subDay() : null,
            ]);
        }

        // 10. Reviews & Support Tickets
        Review::create([
            'booking_id' => $b1->id, 'customer_id' => $customers[0]->id, 'vehicle_id' => $vehicles[0]->id,
            'rating' => 5, 'comment' => 'Spotless Toyota Aqua, super smooth pickup and fast deposit refund!', 'is_approved' => true, 'is_featured' => true,
        ]);
        Review::create([
            'booking_id' => $b2->id, 'customer_id' => $customers[2]->id, 'vehicle_id' => $vehicles[4]->id,
            'rating' => 5, 'comment' => 'Ranjith was an exceptional chauffeur throughout our hill country tour.', 'is_approved' => true, 'is_featured' => true,
        ]);

        SupportTicket::create([
            'ticket_number' => NumberGenerator::next('TKT', 'support_tickets', 'ticket_number'),
            'customer_id' => $customers[0]->id,
            'booking_id' => $b1->id,
            'contact_name' => $customers[0]->full_name,
            'contact_email' => $customers[0]->email,
            'subject' => 'Corporate Monthly Lease Inquiry',
            'message' => 'Hello, we need 3 hybrid sedans for our Colombo branch on a 6-month contract. Please share rates.',
            'priority' => 'normal',
            'status' => 'open',
        ]);

        AuditService::log('seed', 'system', 'Initialized CeylonDrive demonstration dataset.');
        auth()->logout();
    }

    protected function generatePlaceholderSvg(string $path, string $title, string $bg, string $accent, string $shape = 'sedan', string $plate = ''): void
    {
        $carPath = match ($shape) {
            'suv' => '<path d="M120 265 L145 205 L220 155 L465 155 L525 205 L560 220 L565 265 Z" fill="#F8FAFC" opacity="0.95"/><path d="M232 168 L340 168 L340 205 L165 205 Z" fill="' . $bg . '" opacity="0.72"/><path d="M352 168 L455 168 L502 205 L352 205 Z" fill="' . $bg . '" opacity="0.72"/>',
            'van' => '<path d="M115 265 L125 170 L180 142 L525 142 L550 185 L555 265 Z" fill="#F8FAFC" opacity="0.95"/><rect x="190" y="158" width="95" height="44" rx="6" fill="' . $bg . '" opacity="0.72"/><rect x="298" y="158" width="110" height="44" rx="6" fill="' . $bg . '" opacity="0.72"/><rect x="420" y="158" width="102" height="44" rx="6" fill="' . $bg . '" opacity="0.72"/>',
            'hatch' => '<path d="M135 265 L162 212 L245 165 L435 165 L505 208 L545 225 L545 265 Z" fill="#F8FAFC" opacity="0.95"/><path d="M256 177 L342 177 L342 210 L185 210 Z" fill="' . $bg . '" opacity="0.72"/><path d="M354 177 L428 177 L482 210 L354 210 Z" fill="' . $bg . '" opacity="0.72"/>',
            default => '<path d="M110 265 L145 218 L242 168 L420 168 L502 215 L568 228 L568 265 Z" fill="#F8FAFC" opacity="0.95"/><path d="M250 180 L335 180 L335 214 L182 214 Z" fill="' . $bg . '" opacity="0.72"/><path d="M348 180 L414 180 L472 214 L348 214 Z" fill="' . $bg . '" opacity="0.72"/>',
        };

        $plateSvg = $plate
            ? '<rect x="520" y="28" width="128" height="34" rx="6" fill="' . $accent . '"/><text x="584" y="51" font-family="Arial, sans-serif" font-size="16" font-weight="bold" fill="#14213D" text-anchor="middle">' . htmlspecialchars($plate) . '</text>'
            : '';

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 680 380" width="680" height="380">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$bg}"/>
      <stop offset="100%" stop-color="#0B132B"/>
    </linearGradient>
  </defs>
  <rect width="680" height="380" fill="url(#g)"/>
  <circle cx="620" cy="340" r="180" fill="{$accent}" opacity="0.12"/>
  <circle cx="60" cy="40" r="120" fill="#FFFFFF" opacity="0.06"/>
  <ellipse cx="340" cy="292" rx="220" ry="18" fill="#000000" opacity="0.35"/>
  {$carPath}
  <circle cx="205" cy="272" r="36" fill="#1E293B" stroke="#E2E8F0" stroke-width="5"/>
  <circle cx="205" cy="272" r="16" fill="{$accent}"/>
  <circle cx="475" cy="272" r="36" fill="#1E293B" stroke="#E2E8F0" stroke-width="5"/>
  <circle cx="475" cy="272" r="16" fill="{$accent}"/>
  <rect x="30" y="26" width="12" height="36" rx="4" fill="{$accent}"/>
  <text x="54" y="51" font-family="Arial, sans-serif" font-size="22" font-weight="700" fill="#FFFFFF">{$title}</text>
  {$plateSvg}
  <text x="340" y="346" font-family="Arial, sans-serif" font-size="13" letter-spacing="2" fill="#CBD5E1" text-anchor="middle">CEYLONDRIVE FLEET • VERIFIED &amp; INSURED</text>
</svg>
SVG;
        file_put_contents($path, $svg);
    }
}
