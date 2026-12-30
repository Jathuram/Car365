<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\MaintenanceRecord;
use App\Models\Payment;
use App\Models\Role;
use App\Models\SeasonalRate;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\AvailabilityService;
use App\Services\BackupService;
use App\Services\BookingService;
use App\Services\PricingService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsAndCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CarRentalSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $officer;
    protected User $accountant;
    protected User $driverUser;
    protected User $customerUser;
    protected Branch $branch;
    protected VehicleCategory $category;
    protected Vehicle $vehicle;
    protected Customer $customer;
    protected Driver $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(SettingsAndCatalogSeeder::class);

        $this->branch = Branch::first();
        $this->category = VehicleCategory::first();

        $roles = Role::pluck('id', 'slug');

        $this->admin = User::create([
            'role_id' => $roles['super_admin'], 'name' => 'Admin Test',
            'email' => 'admin@test.lk', 'password' => Hash::make('Secret123!'), 'is_active' => true,
        ]);
        $this->officer = User::create([
            'role_id' => $roles['rental_officer'], 'branch_id' => $this->branch->id, 'name' => 'Officer Test',
            'email' => 'officer@test.lk', 'password' => Hash::make('Secret123!'), 'is_active' => true,
        ]);
        $this->accountant = User::create([
            'role_id' => $roles['accountant'], 'branch_id' => $this->branch->id, 'name' => 'Accountant Test',
            'email' => 'accountant@test.lk', 'password' => Hash::make('Secret123!'), 'is_active' => true,
        ]);
        $this->driverUser = User::create([
            'role_id' => $roles['driver'], 'branch_id' => $this->branch->id, 'name' => 'Driver Test',
            'email' => 'driver@test.lk', 'password' => Hash::make('Secret123!'), 'is_active' => true,
        ]);
        $this->customerUser = User::create([
            'role_id' => $roles['customer'], 'name' => 'Customer Test',
            'email' => 'cust@test.lk', 'password' => Hash::make('Secret123!'), 'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'CUS-00001',
            'full_name' => 'Customer Test',
            'email' => 'cust@test.lk',
            'phone' => '+94771112233',
            'id_type' => 'nic',
            'id_number' => '901234567V',
            'driving_licence_no' => 'DL-123456',
            'licence_expiry' => now()->addYear(),
            'is_verified' => true,
        ]);

        $this->driver = Driver::create([
            'user_id' => $this->driverUser->id,
            'branch_id' => $this->branch->id,
            'driver_code' => 'DRV-00001',
            'full_name' => 'Driver Test',
            'phone' => '+94772223344',
            'licence_number' => 'B-999888',
            'licence_expiry' => now()->addYears(2),
            'daily_rate' => 3500,
            'allowance_per_day' => 1000,
            'status' => 'available',
        ]);

        $this->vehicle = Vehicle::create([
            'branch_id' => $this->branch->id,
            'category_id' => $this->category->id,
            'registration_number' => 'TEST-1001',
            'name' => 'Toyota Axio Test',
            'brand' => 'Toyota',
            'model' => 'Axio',
            'year' => 2022,
            'transmission' => 'automatic',
            'fuel_type' => 'hybrid',
            'seats' => 5,
            'color' => 'White',
            'chassis_number' => 'CHASSIS-TEST-001',
            'current_mileage' => 10000,
            'hourly_rate' => 2000,
            'daily_rate' => 10000,
            'weekly_rate' => 60000,
            'monthly_rate' => 220000,
            'security_deposit' => 40000,
            'included_mileage_per_day' => 100,
            'extra_km_rate' => 100,
            'late_return_hourly_rate' => 1500,
            'status' => 'available',
        ]);
    }

    public function test_public_pages_load_successfully(): void
    {
        foreach (['/', '/vehicles', '/about', '/contact', '/faq', '/terms', '/privacy', '/login', '/register'] as $url) {
            $this->get($url)->assertStatus(200);
        }
    }

    public function test_authentication_and_customer_registration(): void
    {
        $this->post('/register', [
            'name' => 'Nadeesha Perera',
            'email' => 'nadeesha@example.lk',
            'phone' => '+94779998877',
            'id_type' => 'nic',
            'id_number' => '951234567V',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertDatabaseHas('customers', ['email' => 'nadeesha@example.lk', 'id_number' => '951234567V']);
        $this->post('/logout')->assertRedirect(route('home'));

        $this->post('/login', ['email' => 'admin@test.lk', 'password' => 'Secret123!'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_role_permissions_enforce_backend_authorization(): void
    {
        $this->actingAs($this->customerUser)->get('/admin')->assertStatus(403);
        $this->actingAs($this->driverUser)->get('/admin')->assertStatus(403);
        $this->actingAs($this->officer)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($this->officer)->get('/admin/backups')->assertStatus(403);
        $this->actingAs($this->officer)->get('/admin/users')->assertStatus(403);
        $this->actingAs($this->accountant)->get('/admin/payments')->assertStatus(200);
        $this->actingAs($this->admin)->get('/admin/settings')->assertStatus(200);
        $this->actingAs($this->admin)->get('/admin/backups')->assertStatus(200);
    }

    public function test_admin_can_create_vehicle(): void
    {
        $this->actingAs($this->admin)->post('/admin/vehicles', [
            'branch_id' => $this->branch->id,
            'category_id' => $this->category->id,
            'registration_number' => 'NEW-2026',
            'name' => 'Honda Grace',
            'brand' => 'Honda',
            'model' => 'Grace',
            'year' => 2023,
            'transmission' => 'automatic',
            'fuel_type' => 'hybrid',
            'seats' => 5,
            'color' => 'Silver',
            'chassis_number' => 'CHASSIS-NEW-2026',
            'current_mileage' => 5000,
            'daily_rate' => 11000,
            'security_deposit' => 35000,
            'included_mileage_per_day' => 100,
            'extra_km_rate' => 90,
            'late_return_hourly_rate' => 1200,
            'ownership_type' => 'company',
            'status' => 'available',
        ])->assertRedirect();

        $this->assertDatabaseHas('vehicles', ['registration_number' => 'NEW-2026']);
    }

    public function test_pricing_engine_calculates_tiers_addons_seasonal_and_deposits(): void
    {
        $addon = Addon::where('code', 'GPS')->first();
        SeasonalRate::create([
            'name' => 'Test Peak',
            'vehicle_id' => $this->vehicle->id,
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'multiplier' => 1.20,
            'weekend_multiplier' => 1.0,
            'priority' => 50,
            'is_active' => true,
        ]);

        $pricing = app(PricingService::class);
        $start = now()->addDays(1)->setTime(9, 0);
        $end = now()->addDays(4)->setTime(9, 0); // 3 days

        $quote = $pricing->calculate($this->vehicle, $start, $end, 'chauffeur', $this->driver, [['id' => $addon->id, 'quantity' => 1]]);

        $this->assertEquals(3, $quote['duration_days']);
        $this->assertEquals(30000.0, $quote['rental_amount']);
        $this->assertEquals(6000.0, $quote['seasonal_adjustment']);
        $this->assertEquals(10500.0, $quote['driver_charge']); // 3 * 3500
        $this->assertEquals(1500.0, $quote['addons_total']); // 3 * 500
        $this->assertEquals(40000.0, $quote['security_deposit']);
        $this->assertEquals(48000.0, $quote['total_amount']); // deposit excluded from rental total!

        // Weekly tier
        $base = now()->startOfMinute();
        $weekly = $pricing->calculate($this->vehicle, $base->copy()->addDays(10), $base->copy()->addDays(17));
        $this->assertEquals('weekly', $weekly['rate_tier']);
        $this->assertEquals(60000.0, $weekly['rental_amount']);

        // Monthly tier
        $monthly = $pricing->calculate($this->vehicle, $base->copy()->addDays(10), $base->copy()->addDays(40));
        $this->assertEquals('monthly', $monthly['rate_tier']);
        $this->assertEquals(220000.0, $monthly['rental_amount']);
    }

    public function test_double_booking_and_driver_conflict_are_prevented(): void
    {
        $this->actingAs($this->admin);
        $service = app(BookingService::class);

        $pickup = Carbon::parse('2027-02-10 09:00:00');
        $return = Carbon::parse('2027-02-15 09:00:00');

        $service->createBooking([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'pickup_branch_id' => $this->branch->id,
            'return_branch_id' => $this->branch->id,
            'rental_type' => 'chauffeur',
            'driver_id' => $this->driver->id,
            'pickup_at' => $pickup,
            'return_at' => $return,
            'status' => 'confirmed',
        ]);

        // Overlapping booking on same vehicle MUST throw ValidationException
        $this->expectException(ValidationException::class);
        $service->createBooking([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'pickup_branch_id' => $this->branch->id,
            'return_branch_id' => $this->branch->id,
            'rental_type' => 'self_drive',
            'pickup_at' => Carbon::parse('2027-02-12 09:00:00'),
            'return_at' => Carbon::parse('2027-02-17 09:00:00'),
            'status' => 'confirmed',
        ]);
    }

    public function test_driver_conflict_is_prevented_on_second_vehicle(): void
    {
        $this->actingAs($this->admin);
        $v2 = $this->vehicle->replicate();
        $v2->registration_number = 'TEST-1002';
        $v2->chassis_number = 'CHASSIS-TEST-002';
        $v2->save();

        $avail = app(AvailabilityService::class);
        $service = app(BookingService::class);

        $service->createBooking([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'pickup_branch_id' => $this->branch->id,
            'return_branch_id' => $this->branch->id,
            'rental_type' => 'chauffeur',
            'driver_id' => $this->driver->id,
            'pickup_at' => Carbon::parse('2027-03-01 09:00:00'),
            'return_at' => Carbon::parse('2027-03-05 09:00:00'),
            'status' => 'confirmed',
        ]);

        $this->assertFalse($avail->isDriverAvailable($this->driver->id, '2027-03-02 09:00:00', '2027-03-04 09:00:00'));

        $this->expectException(ValidationException::class);
        $service->createBooking([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $v2->id,
            'pickup_branch_id' => $this->branch->id,
            'return_branch_id' => $this->branch->id,
            'rental_type' => 'chauffeur',
            'driver_id' => $this->driver->id,
            'pickup_at' => Carbon::parse('2027-03-02 09:00:00'),
            'return_at' => Carbon::parse('2027-03-04 09:00:00'),
            'status' => 'confirmed',
        ]);
    }

    public function test_maintenance_period_blocks_overlapping_bookings(): void
    {
        MaintenanceRecord::create([
            'reference_no' => 'MNT-TEST-001',
            'vehicle_id' => $this->vehicle->id,
            'branch_id' => $this->branch->id,
            'type' => 'scheduled',
            'title' => 'Engine Service',
            'start_at' => Carbon::parse('2027-04-10 08:00:00'),
            'end_at' => Carbon::parse('2027-04-13 18:00:00'),
            'status' => 'scheduled',
            'block_bookings' => true,
        ]);

        $avail = app(AvailabilityService::class);
        $this->assertFalse($avail->isVehicleAvailable($this->vehicle->id, '2027-04-11 09:00:00', '2027-04-14 09:00:00'));
        $this->assertTrue($avail->isVehicleAvailable($this->vehicle->id, '2027-04-15 09:00:00', '2027-04-18 09:00:00'));
    }

    public function test_complete_end_to_end_rental_workflow_with_payments_handover_return_and_refund(): void
    {
        $this->actingAs($this->admin);
        $bookingService = app(BookingService::class);

        // 1. Create & confirm exact 2-day booking returning 4 hours ago (3 chargeable late hours after 60m grace)
        $return = now()->subHours(4);
        $pickup = $return->copy()->subDays(2);
        $booking = $bookingService->createBooking([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'pickup_branch_id' => $this->branch->id,
            'return_branch_id' => $this->branch->id,
            'rental_type' => 'self_drive',
            'pickup_at' => $pickup,
            'return_at' => $return,
            'status' => 'confirmed',
        ]);

        // 2. Partial rental payment + separate security deposit
        $this->post('/admin/payments', [
            'booking_id' => $booking->id,
            'payment_type' => 'advance',
            'method_code' => 'cash',
            'amount' => 10000,
        ])->assertRedirect();

        $this->post('/admin/payments', [
            'booking_id' => $booking->id,
            'payment_type' => 'deposit',
            'method_code' => 'bank_transfer',
            'amount' => 40000,
            'reference_number' => 'DEP-REF-001',
        ])->assertRedirect();

        // Raw card number MUST be rejected
        $this->post('/admin/payments', [
            'booking_id' => $booking->id,
            'payment_type' => 'balance',
            'method_code' => 'card',
            'amount' => 5000,
            'reference_number' => '4111111111111111',
        ])->assertSessionHas('error');

        $booking->refresh();
        $this->assertEquals(10000.0, (float) $booking->paid_amount); // Deposit NOT counted in rental paid!
        $this->assertEquals(40000.0, (float) $booking->securityDeposit->collected_amount);

        // 3. Handover
        $this->post("/admin/bookings/{$booking->id}/handover", [
            'handover_at' => $pickup->toDateTimeString(),
            'starting_mileage' => 10000,
            'fuel_level' => 'full',
            'overall_condition' => 'good',
            'documents_verified' => 1,
            'payment_verified' => 1,
            'customer_acknowledged' => 1,
        ])->assertRedirect();

        $this->assertEquals('active', $booking->fresh()->status);
        $this->assertEquals('rented', $this->vehicle->fresh()->status);

        // 4. Return with 250 km driven (allowed 200 km -> 50 extra km * 100 = 5,000) + 3 late hrs (3 * 1500 = 4,500) + 1,000 fuel
        $this->post("/admin/bookings/{$booking->id}/return", [
            'returned_at' => now()->toDateTimeString(),
            'ending_mileage' => 10250,
            'fuel_level' => 'three_quarter',
            'overall_condition' => 'good',
            'fuel_charge' => 1000,
            'damage_charge' => 0,
            'other_charges' => 0,
            'next_vehicle_status' => 'available',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertEquals('completed', $booking->status);
        $this->assertEquals('available', $this->vehicle->fresh()->status);
        $this->assertEquals(50, $booking->vehicleReturn->extra_km);
        $this->assertEquals(5000.0, (float) $booking->vehicleReturn->extra_km_charge);
        $this->assertGreaterThan(0, (float) $booking->vehicleReturn->late_return_charge);
        $this->assertEquals(10250, $this->vehicle->fresh()->current_mileage);

        // 5. Generate agreement & PDF downloads succeed
        $this->post("/admin/bookings/{$booking->id}/agreements")->assertRedirect();
        $agreement = $booking->fresh()->latestAgreement;
        $this->get("/admin/agreements/{$agreement->id}/pdf")->assertStatus(200);
        $this->get("/admin/handovers/{$booking->handover->id}/pdf")->assertStatus(200);
        $this->get("/admin/returns/{$booking->vehicleReturn->id}/pdf")->assertStatus(200);

        $invoice = $booking->invoices()->latest()->first();
        $this->get("/admin/invoices/{$invoice->id}/pdf")->assertStatus(200);

        $payment = Payment::first();
        $this->get("/admin/payments/{$payment->id}/receipt")->assertStatus(200);

        // 6. Reports & exports
        $this->get('/admin/reports?report=revenue')->assertStatus(200);
        $this->get('/admin/reports?report=revenue&export=excel')->assertStatus(200);
        $this->get('/admin/reports?report=revenue&export=pdf')->assertStatus(200);
    }

    public function test_extension_and_cancellation_workflow(): void
    {
        $this->actingAs($this->admin);
        $booking = app(BookingService::class)->createBooking([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'pickup_branch_id' => $this->branch->id,
            'return_branch_id' => $this->branch->id,
            'rental_type' => 'self_drive',
            'pickup_at' => Carbon::parse('2027-06-01 09:00:00'),
            'return_at' => Carbon::parse('2027-06-03 09:00:00'),
            'status' => 'confirmed',
        ]);
        $oldTotal = (float) $booking->total_amount;

        // Extend by 2 more days
        $this->post("/admin/bookings/{$booking->id}/reschedule", [
            'pickup_at' => '2027-06-01T09:00',
            'return_at' => '2027-06-05T09:00',
        ])->assertRedirect();
        $this->assertGreaterThan($oldTotal, (float) $booking->fresh()->total_amount);

        // Cancel
        $this->post("/admin/bookings/{$booking->id}/status", ['status' => 'cancelled', 'note' => 'Trip postponed'])->assertRedirect();
        $this->assertEquals('cancelled', $booking->fresh()->status);
    }

    public function test_customer_document_upload_validation_and_private_access(): void
    {
        Storage::fake('local');
        $this->actingAs($this->customerUser);

        // Invalid extension rejected
        $badFile = UploadedFile::fake()->create('script.php', 10, 'application/x-php');
        $this->post('/customer/documents', ['type' => 'nic_front', 'file' => $badFile])->assertSessionHasErrors('file');

        // Valid PDF accepted
        $goodFile = UploadedFile::fake()->create('nic.pdf', 100, 'application/pdf');
        $this->post('/customer/documents', ['type' => 'nic_front', 'file' => $goodFile])->assertRedirect();
        $this->assertDatabaseHas('customer_documents', ['customer_id' => $this->customer->id, 'type' => 'nic_front']);
    }

    public function test_backup_service_writes_private_sql_dump(): void
    {
        Storage::fake('local');
        $this->actingAs($this->admin);
        $log = app(BackupService::class)->createBackup('Test backup');
        $this->assertEquals('completed', $log->status);
        $this->assertTrue(Storage::disk('local')->exists('backups/' . $log->filename));
    }

    public function test_branch_isolation_and_cross_customer_privacy(): void
    {
        $branchB = Branch::create([
            'name' => 'Branch B', 'code' => 'BR-B', 'address' => 'Galle',
            'city' => 'Galle', 'phone' => '+94911112222', 'is_active' => true,
        ]);
        $vehB = $this->vehicle->replicate();
        $vehB->branch_id = $branchB->id;
        $vehB->registration_number = 'BRB-9999';
        $vehB->chassis_number = 'CHASSIS-BRB-9999';
        $vehB->save();

        // Officer assigned to Branch A cannot access Branch B vehicle
        $this->actingAs($this->officer)->get("/admin/vehicles/{$vehB->id}")->assertStatus(403);

        // Customer B cannot view Customer A's booking or confirmation URL
        $roles = Role::pluck('id', 'slug');
        $custBUser = User::create([
            'role_id' => $roles['customer'], 'name' => 'Cust B',
            'email' => 'custb@test.lk', 'password' => Hash::make('Secret123!'), 'is_active' => true,
        ]);
        $custB = Customer::create([
            'user_id' => $custBUser->id, 'customer_code' => 'CUS-00002',
            'full_name' => 'Cust B', 'email' => 'custb@test.lk',
            'phone' => '+94770009999', 'id_type' => 'nic', 'id_number' => '881112223V',
        ]);

        $this->actingAs($this->admin);
        $booking = app(BookingService::class)->createBooking([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'pickup_branch_id' => $this->branch->id,
            'return_branch_id' => $this->branch->id,
            'rental_type' => 'self_drive',
            'pickup_at' => Carbon::parse('2027-07-01 09:00:00'),
            'return_at' => Carbon::parse('2027-07-03 09:00:00'),
            'status' => 'confirmed',
        ]);

        $this->actingAs($custBUser)->get("/customer/bookings/{$booking->id}")->assertStatus(403);
        $this->actingAs($custBUser)->get("/booking/confirmation/{$booking->booking_number}")->assertStatus(403);
        $this->actingAs($this->customerUser)->get("/customer/bookings/{$booking->id}")->assertStatus(200);
        $this->actingAs($this->customerUser)->get("/booking/confirmation/{$booking->booking_number}")->assertStatus(200);
    }

    public function test_customer_extension_request_and_admin_approval_plus_return_preview(): void
    {
        $this->actingAs($this->admin);
        $booking = app(BookingService::class)->createBooking([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'pickup_branch_id' => $this->branch->id,
            'return_branch_id' => $this->branch->id,
            'rental_type' => 'self_drive',
            'pickup_at' => Carbon::parse('2027-08-01 09:00:00'),
            'return_at' => Carbon::parse('2027-08-03 09:00:00'),
            'status' => 'confirmed',
        ]);
        $origTotal = (float) $booking->total_amount;

        // Customer requests extension
        $this->actingAs($this->customerUser)->post("/customer/bookings/{$booking->id}/extend", [
            'requested_return_at' => '2027-08-05T09:00',
        ])->assertRedirect();
        $this->assertNotNull($booking->fresh()->extension_requested_at);

        // Admin approves extension
        $this->actingAs($this->admin)->post("/admin/bookings/{$booking->id}/customer-request", [
            'type' => 'extension',
            'action' => 'approve',
        ])->assertRedirect();
        $this->assertNull($booking->fresh()->extension_requested_at);
        $this->assertGreaterThan($origTotal, (float) $booking->fresh()->total_amount);

        // Live return preview JSON
        $this->actingAs($this->admin)->postJson("/admin/bookings/{$booking->id}/return/preview", [
            'returned_at' => '2027-08-05T09:00',
            'ending_mileage' => 10500, // 4 days = 400km allowed -> 100 extra km * 100 = 10,000
            'fuel_charge' => 500,
        ])->assertOk()->assertJsonPath('charges.extra_km', 100)->assertJsonPath('charges.extra_km_charge', 10000);
    }

    public function test_driver_portal_trip_workflow_and_expense_logging(): void
    {
        $this->actingAs($this->admin);
        $booking = app(BookingService::class)->createBooking([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'pickup_branch_id' => $this->branch->id,
            'return_branch_id' => $this->branch->id,
            'rental_type' => 'chauffeur',
            'driver_id' => $this->driver->id,
            'pickup_at' => Carbon::parse('2027-09-01 09:00:00'),
            'return_at' => Carbon::parse('2027-09-03 09:00:00'),
            'status' => 'confirmed',
        ]);
        $assignment = $booking->driverAssignment;
        $catId = \App\Models\ExpenseCategory::first()->id;

        $this->actingAs($this->driverUser)->get('/driver/dashboard')->assertStatus(200);
        $this->actingAs($this->driverUser)->post("/driver/assignments/{$assignment->id}/status", [
            'status' => 'started', 'start_mileage' => 10000,
        ])->assertRedirect();
        $this->assertEquals('started', $assignment->fresh()->status);

        $this->actingAs($this->driverUser)->post("/driver/assignments/{$assignment->id}/expenses", [
            'category_id' => $catId, 'title' => 'Highway Toll', 'amount' => 750, 'expense_date' => today()->toDateString(),
        ])->assertRedirect();
        $this->assertEquals(750.0, (float) $assignment->fresh()->trip_expenses_total);

        $this->actingAs($this->driverUser)->post("/driver/assignments/{$assignment->id}/status", [
            'status' => 'completed', 'end_mileage' => 10180,
        ])->assertRedirect();
        $this->assertEquals('completed', $assignment->fresh()->status);
    }

    public function test_deposit_refund_and_payment_reversal_and_numbering_prefixes(): void
    {
        $this->actingAs($this->admin);
        // Update invoice prefix via settings
        $this->post('/admin/settings', ['booking_prefix' => 'CD', 'invoice_prefix' => 'CINV', 'receipt_prefix' => 'CRCP'])->assertRedirect();
        $this->assertStringStartsWith('CD-', \App\Services\NumberGenerator::next('BK', 'bookings', 'booking_number'));

        $booking = app(BookingService::class)->createBooking([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'pickup_branch_id' => $this->branch->id,
            'return_branch_id' => $this->branch->id,
            'rental_type' => 'self_drive',
            'pickup_at' => Carbon::parse('2027-10-01 09:00:00'),
            'return_at' => Carbon::parse('2027-10-03 09:00:00'),
            'status' => 'confirmed',
        ]);

        // Record deposit & request/process refund
        $this->post('/admin/payments', [
            'booking_id' => $booking->id, 'payment_type' => 'deposit', 'method_code' => 'cash', 'amount' => 40000,
        ])->assertRedirect();
        $deposit = $booking->fresh()->securityDeposit;
        $this->post('/admin/refunds', [
            'booking_id' => $booking->id, 'security_deposit_id' => $deposit->id,
            'type' => 'deposit_refund', 'amount' => 40000, 'method_code' => 'bank_transfer', 'reason' => 'Clean return',
        ])->assertRedirect();
        $refund = $booking->fresh()->refunds()->first();
        $this->post("/admin/refunds/{$refund->id}/process", ['action' => 'process'])->assertRedirect();
        $this->assertEquals('refunded', $deposit->fresh()->status);

        // Reverse a rental payment
        $this->post('/admin/payments', [
            'booking_id' => $booking->id, 'payment_type' => 'advance', 'method_code' => 'cash', 'amount' => 5000,
        ])->assertRedirect();
        $rentalPay = Payment::where('payment_type', 'advance')->first();
        $this->actingAs($this->accountant)->post("/admin/payments/{$rentalPay->id}/reverse", ['reversal_reason' => 'Duplicate entry'])->assertRedirect();
        $this->assertEquals('reversed', $rentalPay->fresh()->status);
        $this->assertEquals(0.0, (float) $booking->fresh()->paid_amount);
    }

    public function test_maintenance_schedule_completion_and_public_duplicate_check(): void
    {
        $this->actingAs($this->admin);
        $sched = \App\Models\MaintenanceSchedule::create([
            'vehicle_id' => $this->vehicle->id, 'title' => 'Oil Change', 'interval_type' => 'both',
            'interval_days' => 90, 'interval_km' => 5000, 'next_due_date' => today(), 'next_due_mileage' => 10000, 'is_active' => true,
        ]);
        $this->post("/admin/maintenance/schedules/{$sched->id}/complete")->assertRedirect();
        $this->assertEquals(15000, $sched->fresh()->next_due_mileage);

        $this->getJson('/admin/customers/check-duplicate?id_number=901234567V')
            ->assertOk()->assertJsonPath('duplicate', true);
    }
}
