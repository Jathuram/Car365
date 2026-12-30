<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\MediaAsset;
use App\Models\Review;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\WebsiteItem;
use App\Services\WebsiteContentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\WebsiteCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $officer;
    protected User $customerUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(WebsiteCmsSeeder::class);

        $branch = Branch::create([
            'name' => 'Colombo Head Office',
            'code' => 'CMB-01',
            'city' => 'Colombo',
            'address' => 'No. 45, Galle Road, Colombo 03',
            'phone' => '+94 11 234 5678',
            'email' => 'colombo@car365.lk',
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'role_id' => Role::where('slug', 'super_admin')->first()->id,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        $this->officer = User::factory()->create([
            'role_id' => Role::where('slug', 'rental_officer')->first()->id,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        $this->customerUser = User::factory()->create([
            'role_id' => Role::where('slug', 'customer')->first()->id,
            'is_active' => true,
        ]);
    }

    protected function makeFakePhoto(string $name = 'car.jpg', int $width = 1800, int $height = 1000): UploadedFile
    {
        return UploadedFile::fake()->image($name, $width, $height);
    }

    public function test_authorization_enforced_across_all_9_website_management_pages(): void
    {
        $routes = [
            'admin.website.homepage',
            'admin.website.about',
            'admin.website.services',
            'admin.website.featured-vehicles',
            'admin.website.destinations',
            'admin.website.reviews',
            'admin.website.contact',
            'admin.website.media',
            'admin.website.settings',
        ];

        foreach ($routes as $r) {
            $this->actingAs($this->admin)->get(route($r))->assertStatus(200);
            $this->actingAs($this->officer)->get(route($r))->assertStatus(403);
            $this->actingAs($this->customerUser)->get(route($r))->assertStatus(403);
        }
    }

    public function test_multi_image_upload_optimizes_to_webp_generates_thumbnails_and_blocks_invalid_files(): void
    {
        Storage::fake('public');

        // Reject fake text file disguised as JPG
        $disguised = UploadedFile::fake()->createWithContent('malicious.jpg', '<?php echo "hack"; ?>');
        $this->actingAs($this->admin)
            ->post(route('admin.website.media.upload'), [
                'category' => 'hero',
                'files' => [$disguised],
            ])
            ->assertSessionHasErrors('files');

        // Upload multiple genuine photos
        $res = $this->actingAs($this->admin)
            ->post(route('admin.website.media.upload'), [
                'category' => 'hero',
                'alt_text' => 'Car365 Executive Sedan',
                'files' => [
                    $this->makeFakePhoto('wide-sedan.jpg', 2000, 1200),
                    $this->makeFakePhoto('suv-front.png', 1000, 600),
                ],
            ]);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $uploaded = MediaAsset::where('disk', 'public')->where('category', 'hero')->get();
        $this->assertCount(2, $uploaded);

        $wide = $uploaded->first(fn ($a) => str_contains($a->file_path, 'wide-sedan'));
        $this->assertNotNull($wide);
        $this->assertEquals('image/webp', $wide->mime_type);
        $this->assertLessThanOrEqual(1600, $wide->width);
        $this->assertStringEndsWith('.webp', $wide->file_path);
        $this->assertStringEndsWith('.webp', $wide->thumbnail_path);
        Storage::disk('public')->assertExists($wide->file_path);
        Storage::disk('public')->assertExists($wide->thumbnail_path);
    }

    public function test_media_update_focal_point_in_place_replacement_and_in_use_delete_protection(): void
    {
        Storage::fake('public');

        // Upload unused asset
        $this->actingAs($this->admin)->post(route('admin.website.media.upload'), [
            'category' => 'about',
            'files' => [$this->makeFakePhoto('unused-photo.jpg', 900, 600)],
        ])->assertRedirect();

        $unused = MediaAsset::where('disk', 'public')->latest('id')->firstOrFail();
        $oldPath = $unused->file_path;

        // Update metadata, focal position, and replace file in place
        $this->actingAs($this->admin)->put(route('admin.website.media.update', $unused), [
            'title' => 'Updated Fleet Shot',
            'alt_text' => 'Updated alt description',
            'category' => 'about',
            'focal_x' => 30,
            'focal_y' => 75,
            'sort_order' => 5,
            'is_active' => 1,
            'replace_file' => $this->makeFakePhoto('replacement.png', 1200, 800),
        ])->assertRedirect()->assertSessionHas('success');

        $unused->refresh();
        $this->assertEquals('Updated Fleet Shot', $unused->title);
        $this->assertEquals(30, $unused->focal_x);
        $this->assertEquals(75, $unused->focal_y);
        $this->assertEquals('object-position: 30% 75%;', $unused->focal_style);
        $this->assertNotEquals($oldPath, $unused->file_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($unused->file_path);

        // Attempt to delete an IN-USE seeded hero asset -> MUST BE BLOCKED
        $inUseHero = MediaAsset::where('file_path', 'images/site/hero/hero-car.webp')->firstOrFail();
        $this->actingAs($this->admin)
            ->delete(route('admin.website.media.destroy', $inUseHero))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('media_assets', ['id' => $inUseHero->id]);

        // Delete the UNUSED asset -> MUST SUCCEED and remove storage files
        $newPath = $unused->file_path;
        $newThumb = $unused->thumbnail_path;
        $this->actingAs($this->admin)
            ->delete(route('admin.website.media.destroy', $unused))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('media_assets', ['id' => $unused->id]);
        Storage::disk('public')->assertMissing($newPath);
        Storage::disk('public')->assertMissing($newThumb);
    }

    public function test_safe_draft_preview_and_live_publishing_updates_public_homepage_immediately(): void
    {
        Storage::fake('public');

        // 1. Save Draft with new headline & desktop/mobile hero uploads
        $this->actingAs($this->admin)->post(route('admin.website.homepage.save'), [
            'action' => 'draft',
            'hero_eyebrow' => 'Car365 Draft Eyebrow',
            'hero_heading' => 'Draft Exclusive Sri Lanka Fleet',
            'hero_description' => 'Draft description for preview verification.',
            'hero_primary_cta_text' => 'Explore Draft Fleet',
            'hero_primary_cta_url' => '/vehicles',
            'hero_secondary_cta_text' => 'Reserve Today',
            'hero_secondary_cta_url' => '#rental-search',
            'hero_desktop_upload' => $this->makeFakePhoto('draft-desktop-hero.jpg', 1600, 900),
            'hero_mobile_upload' => $this->makeFakePhoto('draft-mobile-hero.jpg', 900, 900),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertTrue(WebsiteContentService::hasPendingDrafts());

        // 2. Guest visiting live / or /?cms_preview=1 must NOT see draft content
        $this->post(route('logout'));
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee('Draft Exclusive Sri Lanka Fleet')
            ->assertSee('Your Journey.');

        $this->get(route('home', ['cms_preview' => 1]))
            ->assertStatus(200)
            ->assertDontSee('Draft Exclusive Sri Lanka Fleet')
            ->assertDontSee('CMS Draft Preview Mode');

        // 3. Authorized Admin visiting /?cms_preview=1 DOES see draft content + preview bar
        $this->actingAs($this->admin)
            ->get(route('home', ['cms_preview' => 1]))
            ->assertStatus(200)
            ->assertSee('CMS Draft Preview Mode')
            ->assertSee('Draft Exclusive Sri Lanka Fleet')
            ->assertSee('draft-desktop-hero')
            ->assertSee('draft-mobile-hero');

        // 4. Publish all drafts -> Guest immediately sees live updated headline & WebP images
        $this->actingAs($this->admin)
            ->post(route('admin.website.publish-all'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse(WebsiteContentService::hasPendingDrafts());

        $this->post(route('logout'));
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Draft Exclusive Sri Lanka Fleet')
            ->assertSee('draft-desktop-hero')
            ->assertSee('draft-mobile-hero');
    }

    public function test_services_destinations_featured_vehicles_reviews_contact_and_visibility_settings(): void
    {
        Storage::fake('public');

        // Create a service with uploaded photo and verify it appears on /services and /
        $this->actingAs($this->admin)->post(route('admin.website.items.store'), [
            'type' => 'service',
            'title' => 'Executive Wedding Hire',
            'tag' => 'Featured',
            'description' => 'Decorated luxury sedans with uniformed chauffeurs.',
            'cta_text' => 'Inquire Now',
            'cta_url' => '/contact',
            'sort_order' => 10,
            'is_active' => 1,
            'photo_upload' => $this->makeFakePhoto('wedding-car.jpg', 1200, 800),
        ])->assertRedirect()->assertSessionHas('success');

        $this->get(route('pages.services'))
            ->assertStatus(200)
            ->assertSee('Executive Wedding Hire')
            ->assertSee('wedding-car');

        // Add a travel destination and verify it appears on homepage
        $this->actingAs($this->admin)->post(route('admin.website.items.store'), [
            'type' => 'destination',
            'title' => 'Trincomalee Coast',
            'tag' => 'East Coast',
            'description' => 'Pristine beaches and Pigeon Island drives.',
            'cta_url' => '/transfers',
            'sort_order' => 10,
            'is_active' => 1,
            'photo_upload' => $this->makeFakePhoto('trinco-beach.jpg', 1200, 800),
        ])->assertRedirect()->assertSessionHas('success');

        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Trincomalee Coast')
            ->assertSee('trinco-beach');

        // Update Contact & Social Links and verify footer renders active social links
        $this->actingAs($this->admin)->post(route('admin.website.contact.save'), [
            'action' => 'publish',
            'contact_heading' => 'Talk to Car365 Dispatch',
            'contact_subtitle' => '24/7 fleet desk across Sri Lanka.',
            'company_address' => 'No. 45, Galle Road, Colombo 03',
            'company_phone' => '+94 11 999 8888',
            'company_email' => 'desk@car365.lk',
            'social_facebook' => 'https://facebook.com/car365lk',
            'social_instagram' => 'https://instagram.com/car365lk',
        ])->assertRedirect()->assertSessionHas('success');

        $this->get(route('pages.contact'))
            ->assertStatus(200)
            ->assertSee('Talk to Car365 Dispatch')
            ->assertSee('https://facebook.com/car365lk')
            ->assertSee('https://instagram.com/car365lk');

        // Featured Vehicles update with optimized photo
        $cat = VehicleCategory::create([
            'name' => 'Sedan', 'slug' => 'sedan', 'default_daily_rate' => 12000, 'default_deposit' => 25000, 'is_active' => true,
        ]);
        $branch = Branch::first();
        $vehicle = Vehicle::create([
            'branch_id' => $branch->id, 'category_id' => $cat->id,
            'registration_number' => 'CAR-9988', 'name' => 'Toyota Axio Executive',
            'brand' => 'Toyota', 'model' => 'Axio', 'year' => 2023,
            'transmission' => 'automatic', 'fuel_type' => 'hybrid', 'seats' => 5,
            'color' => 'White', 'chassis_number' => 'CH-AXIO-9988',
            'daily_rate' => 12000, 'weekly_rate' => 75000, 'monthly_rate' => 260000,
            'security_deposit' => 25000, 'status' => 'available', 'is_featured' => false,
        ]);

        $this->actingAs($this->admin)->post(route('admin.website.featured-vehicles.update', $vehicle), [
            'is_featured' => 1,
            'photo_upload' => $this->makeFakePhoto('axio-unit.jpg', 1200, 800),
        ])->assertRedirect()->assertSessionHas('success');

        $vehicle->refresh();
        $this->assertTrue($vehicle->is_featured);
        $this->assertStringContainsString('axio-unit', $vehicle->primary_image);

        // Website Settings: hide destinations & upload custom logo, then reset logo back to Car365 default
        $this->actingAs($this->admin)->post(route('admin.website.settings.save'), [
            'company_name' => 'Car365',
            'seo_meta_description' => 'Updated Car365 SEO Description',
            'show_featured_vehicles' => 1,
            'show_categories' => 1,
            'show_about' => 1,
            'show_stats' => 1,
            'show_services' => 1,
            'show_why_choose' => 1,
            'show_how_it_works' => 1,
            'show_destinations' => 0,
            'show_reviews' => 1,
            'show_contact' => 1,
            'logo_upload' => $this->makeFakePhoto('custom-brand-logo.png', 400, 120),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertStringContainsString('custom-brand-logo', (string) Setting::getValue('company_logo'));
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee('Trincomalee Coast')
            ->assertSee('Updated Car365 SEO Description');

        // Reset logo to default Car365 logo
        $this->actingAs($this->admin)->post(route('admin.website.settings.save'), [
            'company_name' => 'Car365',
            'reset_logo' => 1,
            'show_destinations' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertEquals('', (string) Setting::getValue('company_logo'));
        $this->assertStringContainsString('images/car365-logo.png', cms_logo_url());
    }
}
