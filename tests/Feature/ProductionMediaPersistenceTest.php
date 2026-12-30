<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\VehicleImage;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsAndCatalogSeeder;
use Database\Seeders\WebsiteCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionMediaPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_assigns_real_webp_photos_not_svg_illustrations(): void
    {
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SettingsAndCatalogSeeder::class,
            WebsiteCmsSeeder::class,
            DemoDataSeeder::class,
        ]);

        $vehicles = Vehicle::all();
        $this->assertCount(12, $vehicles);

        foreach ($vehicles as $v) {
            $this->assertStringStartsWith('images/site/vehicles/', (string) $v->primary_image);
            $this->assertStringEndsWith('.webp', (string) $v->primary_image);
            $this->assertFileExists(public_path($v->primary_image));
        }
    }

    public function test_non_destructive_migration_upgrades_legacy_svgs_and_localhost_urls_while_preserving_custom_uploads(): void
    {
        Storage::fake('public');

        $branch = Branch::create([
            'name' => 'Colombo HQ', 'code' => 'CMB-HQ', 'city' => 'Colombo',
            'address' => 'No. 45, Galle Rd', 'phone' => '+94 11 234 5678', 'is_active' => true,
        ]);
        $cat = VehicleCategory::create([
            'name' => 'Hybrid', 'slug' => 'hybrid', 'default_daily_rate' => 9500, 'default_deposit' => 35000, 'is_active' => true,
        ]);

        // 1. Legacy SVG seeded vehicle (like existing Railway DB)
        $svgVehicle = Vehicle::create([
            'branch_id' => $branch->id, 'category_id' => $cat->id,
            'registration_number' => 'CAA-4821', 'name' => 'Toyota Aqua Hybrid',
            'brand' => 'Toyota', 'model' => 'Aqua', 'year' => 2021,
            'transmission' => 'automatic', 'fuel_type' => 'hybrid', 'seats' => 5,
            'color' => 'White', 'chassis_number' => 'CH-AQUA-1',
            'daily_rate' => 9500, 'weekly_rate' => 58000, 'monthly_rate' => 210000,
            'security_deposit' => 35000, 'status' => 'available',
            'primary_image' => 'images/vehicles/toyota-aqua-hybrid-1.svg',
        ]);

        // 2. Hardcoded localhost URL vehicle
        $localhostVehicle = Vehicle::create([
            'branch_id' => $branch->id, 'category_id' => $cat->id,
            'registration_number' => 'CAB-9104', 'name' => 'Suzuki Wagon R FZ',
            'brand' => 'Suzuki', 'model' => 'Wagon R', 'year' => 2022,
            'transmission' => 'automatic', 'fuel_type' => 'hybrid', 'seats' => 4,
            'color' => 'Silver', 'chassis_number' => 'CH-WAGON-2',
            'daily_rate' => 6500, 'weekly_rate' => 40000, 'monthly_rate' => 145000,
            'security_deposit' => 25000, 'status' => 'available',
            'primary_image' => 'http://127.0.0.1:8010/images/vehicles/suzuki-wagon-r-fz-2.svg',
        ]);

        // 3. Custom admin-uploaded real photo (MUST be preserved untouched!)
        $customPath = UploadedFile::fake()->image('real-custom.jpg', 800, 600)->store('vehicles', 'public');
        $customVehicle = Vehicle::create([
            'branch_id' => $branch->id, 'category_id' => $cat->id,
            'registration_number' => 'CUS-9999', 'name' => 'Custom BMW 520d',
            'brand' => 'BMW', 'model' => '520d', 'year' => 2024,
            'transmission' => 'automatic', 'fuel_type' => 'diesel', 'seats' => 5,
            'color' => 'Black', 'chassis_number' => 'CH-BMW-3',
            'daily_rate' => 45000, 'weekly_rate' => 280000, 'monthly_rate' => 980000,
            'security_deposit' => 150000, 'status' => 'available',
            'primary_image' => $customPath,
        ]);

        $galleryImg = VehicleImage::create([
            'vehicle_id' => $customVehicle->id,
            'path' => 'http://127.0.0.1:8010/storage/' . $customPath,
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        // Execute the non-destructive migration's up() method
        $migration = require database_path('migrations/2026_01_01_000010_upgrade_default_vehicle_svgs_to_real_photos.php');
        $migration->up();

        $svgVehicle->refresh();
        $localhostVehicle->refresh();
        $customVehicle->refresh();
        $galleryImg->refresh();

        $this->assertEquals('images/site/vehicles/toyota-aqua-hybrid.webp', $svgVehicle->primary_image);
        $this->assertEquals('images/site/vehicles/suzuki-wagon-r-fz.webp', $localhostVehicle->primary_image);
        $this->assertEquals($customPath, $customVehicle->primary_image);
        $this->assertEquals($customPath, $galleryImg->path);
        $this->assertStringContainsString('/storage/' . $customPath, $customVehicle->image_url);
        $this->assertStringContainsString('/storage/' . $customPath, $galleryImg->url);
    }

    public function test_verify_media_command_passes_on_seeded_fleet(): void
    {
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SettingsAndCatalogSeeder::class,
            WebsiteCmsSeeder::class,
            DemoDataSeeder::class,
        ]);

        $this->artisan('car365:verify-media')
            ->expectsOutputToContain('Vehicles verified with real photos: 12/12')
            ->assertExitCode(0);
    }

    public function test_health_check_and_single_mpm_docker_configuration(): void
    {
        // Laravel /up health check endpoint must return HTTP 200
        $this->get('/up')->assertStatus(200);

        $dockerfile = file_get_contents(base_path('Dockerfile'));
        $startScript = file_get_contents(base_path('docker/start.sh'));

        $this->assertStringContainsString('a2dismod -f mpm_event mpm_worker', $dockerfile);
        $this->assertStringContainsString('a2enmod mpm_prefork', $dockerfile);
        $this->assertStringContainsString('apache2ctl configtest', $dockerfile);
        $this->assertStringContainsString('mpm_prefork_module', $dockerfile);

        $this->assertStringContainsString('PORT="${PORT:-8080}"', $startScript);
        $this->assertStringContainsString("find /etc/apache2/mods-enabled -maxdepth 1 -name 'mpm_*' ! -name 'mpm_prefork.*' -delete", $startScript);
        $this->assertStringContainsString('apache2ctl configtest', $startScript);
        $this->assertStringContainsString('storage/app/public/vehicles', $startScript);
        $this->assertStringContainsString('php artisan storage:link', $startScript);
    }
}
