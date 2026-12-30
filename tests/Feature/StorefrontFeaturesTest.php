<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Branch;
use App\Models\PromoCode;
use App\Models\Role;
use App\Models\TransferRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Database\Seeders\ExtendedStorefrontSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(ExtendedStorefrontSeeder::class);
    }

    public function test_driving_permit_application_workflow(): void
    {
        $this->get('/permits')->assertStatus(200)->assertSee('Sri Lanka Temporary Driving Permit');

        $this->post('/permits', [
            'full_name' => 'Alex Turner',
            'email' => 'alex@example.com',
            'phone' => '+44 7700 900111',
            'nationality' => 'United Kingdom',
            'passport_number' => 'UK998877',
            'home_licence_number' => 'DL-UK-4455',
            'licence_country' => 'United Kingdom',
            'arrival_date' => now()->addDays(5)->toDateString(),
            'delivery_method' => 'hotel_delivery',
            'delivery_address' => 'Galle Face Hotel, Colombo',
            'vehicle_classes' => ['car', 'suv'],
        ])->assertRedirect('/permits')->assertSessionHas('success');

        $this->assertDatabaseHas('permit_applications', [
            'passport_number' => 'UK998877',
            'total_fee' => 14000.00,
            'status' => 'pending',
        ]);
    }

    public function test_airport_transfer_booking_with_fixed_route_fare(): void
    {
        $route = TransferRoute::firstOrFail();
        $this->get('/transfers')->assertStatus(200)->assertSee($route->destination);

        $this->post('/transfers', [
            'transfer_route_id' => $route->id,
            'pickup_location' => $route->origin,
            'dropoff_location' => $route->destination,
            'pickup_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'flight_number' => 'UL504',
            'passengers' => 3,
            'luggage' => 3,
            'vehicle_class' => 'suv',
            'full_name' => 'Emma Watson',
            'email' => 'emma@example.com',
            'phone' => '+44 7700 900222',
        ])->assertRedirect('/transfers')->assertSessionHas('success');

        $this->assertDatabaseHas('transfer_bookings', [
            'flight_number' => 'UL504',
            'vehicle_class' => 'suv',
            'quoted_price' => $route->suv_price,
        ]);
    }

    public function test_blogs_and_partners_pages_work_end_to_end(): void
    {
        $post = BlogPost::firstOrFail();
        $this->get('/blogs')->assertStatus(200)->assertSee($post->title);
        $this->get('/blogs/' . $post->slug)->assertStatus(200)->assertSee($post->title);

        $this->get('/partners')->assertStatus(200)->assertSee('Partner With');
        $this->post('/partners', [
            'full_name' => 'Ruwan Silva',
            'email' => 'ruwan@example.com',
            'phone' => '+94 77 555 8899',
            'city' => 'Colombo',
            'vehicle_make_model' => 'Toyota Prius',
            'vehicle_year' => 2022,
            'vehicle_category' => 'Hybrid',
            'expected_monthly_rate' => 180000,
        ])->assertRedirect('/partners')->assertSessionHas('success');

        $this->assertDatabaseHas('partner_inquiries', [
            'email' => 'ruwan@example.com',
            'vehicle_make_model' => 'Toyota Prius',
        ]);
    }

    public function test_quote_api_calculates_location_surcharges_permit_fee_and_promo_code(): void
    {
        $branch = Branch::create(['name' => 'Colombo HQ', 'code' => 'CMB', 'city' => 'Colombo', 'address' => 'Colombo 03', 'phone' => '0112345678', 'is_active' => true]);
        $cat = VehicleCategory::create(['name' => 'Sedan', 'slug' => 'sedan', 'default_daily_rate' => 10000, 'default_deposit' => 30000, 'is_active' => true]);
        $vehicle = Vehicle::create([
            'branch_id' => $branch->id, 'category_id' => $cat->id, 'registration_number' => 'CAT-9001',
            'chassis_number' => 'JHM-VEZEL-9001',
            'name' => 'Honda Vezel', 'brand' => 'Honda', 'model' => 'Vezel', 'year' => 2024,
            'transmission' => 'automatic', 'fuel_type' => 'hybrid', 'seats' => 5, 'color' => 'White',
            'daily_rate' => 10000, 'security_deposit' => 30000, 'included_mileage_per_day' => 100,
            'extra_km_rate' => 100, 'late_return_hourly_rate' => 1000, 'status' => 'available',
        ]);

        // 2 weekday days (20,000) + BIA pickup (2,500) + Kandy dropoff (4,500) + Permit (12,500) = 39,500
        // WELCOME10 = 10% off 39,500 = 3,950 -> Net Total = 35,550
        $res = $this->postJson('/api/quote', [
            'vehicle_id' => $vehicle->id,
            'pickup_at' => '2027-05-03T09:00', // Monday
            'return_at' => '2027-05-05T09:00', // Wednesday
            'rental_type' => 'self_drive',
            'pickup_location_key' => 'bia_airport',
            'dropoff_location_key' => 'kandy_branch',
            'needs_permit' => true,
            'promo_code' => 'WELCOME10',
        ])->assertStatus(200);

        $res->assertJsonPath('available', true)
            ->assertJsonPath('quote.pickup_location_fee', 2500)
            ->assertJsonPath('quote.dropoff_location_fee', 4500)
            ->assertJsonPath('quote.permit_fee', 12500)
            ->assertJsonPath('quote.promo_valid', true)
            ->assertJsonPath('quote.promo_discount', 3950)
            ->assertJsonPath('quote.total_amount', 35550);
    }

    public function test_admin_can_access_web_services_and_customer_is_blocked(): void
    {
        $adminRole = Role::where('slug', 'super_admin')->firstOrFail();
        $customerRole = Role::where('slug', 'customer')->firstOrFail();

        $admin = User::create(['name' => 'Admin', 'email' => 'sa@car365.lk', 'password' => bcrypt('Secret123!'), 'role_id' => $adminRole->id, 'is_active' => true]);
        $cust = User::create(['name' => 'Cust', 'email' => 'c@car365.lk', 'password' => bcrypt('Secret123!'), 'role_id' => $customerRole->id, 'is_active' => true]);

        foreach (['/admin/permits', '/admin/transfers', '/admin/promo-codes', '/admin/blogs', '/admin/partners'] as $url) {
            $this->actingAs($admin)->get($url)->assertStatus(200);
            $this->actingAs($cust)->get($url)->assertStatus(403);
        }
    }

    public function test_services_page_sitemap_and_split_date_search_work(): void
    {
        $this->get('/services')->assertStatus(200)->assertSee('Complete Car Rental');
        $this->get('/sitemap.xml')->assertStatus(200)->assertHeader('Content-Type', 'application/xml');
        $this->get('/vehicles?pickup_date=2027-06-01&pickup_time=09:00&return_date=2027-06-04&return_time=09:00')
            ->assertStatus(200)
            ->assertSee('Available Vehicles for Your Dates');
    }
}
