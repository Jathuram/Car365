<?php

namespace Database\Seeders;

use App\Models\MediaAsset;
use App\Models\WebsiteContent;
use App\Models\WebsiteItem;
use App\Services\WebsiteContentService;
use Illuminate\Database\Seeder;

class WebsiteCmsSeeder extends Seeder
{
    public function run(): void
    {
        $existingPhotos = [
            ['key' => 'hero_desktop', 'title' => 'Executive Sedan Hero', 'alt' => 'Executive sedan from Car365 rental fleet', 'category' => 'hero', 'path' => 'images/site/hero/hero-car.webp'],
            ['key' => 'about_photo', 'title' => 'Car365 Fleet Sedan', 'alt' => 'Maintained fleet sedan operated by Car365', 'category' => 'about', 'path' => 'images/site/about/about-fleet.webp'],
            ['key' => 'svc_self_drive', 'title' => 'Modern Car Interior Cockpit', 'alt' => 'Self-drive car interior and steering wheel', 'category' => 'services', 'path' => 'images/site/services/self-drive.webp'],
            ['key' => 'svc_chauffeur', 'title' => 'Executive Chauffeur Sedan', 'alt' => 'Luxury black sedan for chauffeur-driven rentals', 'category' => 'services', 'path' => 'images/site/services/chauffeur.webp'],
            ['key' => 'svc_airport', 'title' => 'Bandaranaike International Airport', 'alt' => 'Bandaranaike International Airport transfer service', 'category' => 'services', 'path' => 'images/site/services/airport-transfer.webp'],
            ['key' => 'contact_photo', 'title' => 'Smart Vehicle Key Handover', 'alt' => 'Car key handover and customer desk at Car365', 'category' => 'contact', 'path' => 'images/site/contact/handover.webp'],
            ['key' => 'dest_colombo', 'title' => 'Colombo Skyline & Lotus Tower', 'alt' => 'Colombo city skyline, Sri Lanka', 'category' => 'destinations', 'path' => 'images/site/destinations/colombo.webp'],
            ['key' => 'dest_ella', 'title' => 'Ella Mountain Viewpoint', 'alt' => 'Ella highland mountains, Sri Lanka', 'category' => 'destinations', 'path' => 'images/site/destinations/ella.webp'],
            ['key' => 'dest_kandy', 'title' => 'Kandy Cultural Capital', 'alt' => 'Kandy Temple of the Tooth, Sri Lanka', 'category' => 'destinations', 'path' => 'images/site/destinations/kandy.webp'],
            ['key' => 'dest_galle', 'title' => 'Galle Dutch Fort Coast', 'alt' => 'Galle heritage coast, Sri Lanka', 'category' => 'destinations', 'path' => 'images/site/destinations/galle.webp'],
            ['key' => 'dest_nuwara', 'title' => 'Nuwara Eliya Tea Plantations', 'alt' => 'Nuwara Eliya tea estate hills, Sri Lanka', 'category' => 'destinations', 'path' => 'images/site/destinations/nuwara-eliya.webp'],
            ['key' => 'dest_sigiriya', 'title' => 'Sigiriya Lion Rock', 'alt' => 'Sigiriya rock fortress, Sri Lanka', 'category' => 'destinations', 'path' => 'images/site/destinations/sigiriya.webp'],
            ['key' => 'veh_aqua', 'title' => 'Toyota Aqua Hybrid', 'alt' => 'Toyota Aqua Hybrid rental car', 'category' => 'vehicles', 'path' => 'images/site/vehicles/toyota-aqua-hybrid.webp'],
            ['key' => 'veh_wagonr', 'title' => 'Suzuki Wagon R FZ', 'alt' => 'Suzuki Wagon R FZ economy hybrid car', 'category' => 'vehicles', 'path' => 'images/site/vehicles/suzuki-wagon-r-fz.webp'],
            ['key' => 'veh_axio', 'title' => 'Toyota Corolla Axio', 'alt' => 'Toyota Corolla Axio sedan', 'category' => 'vehicles', 'path' => 'images/site/vehicles/toyota-corolla-axio.webp'],
            ['key' => 'veh_civic', 'title' => 'Honda Civic RS Turbo', 'alt' => 'Honda Civic RS Turbo sedan', 'category' => 'vehicles', 'path' => 'images/site/vehicles/honda-civic-rs-turbo.webp'],
            ['key' => 'veh_prado', 'title' => 'Toyota Land Cruiser Prado', 'alt' => 'Toyota Land Cruiser Prado 4x4 SUV', 'category' => 'vehicles', 'path' => 'images/site/vehicles/toyota-land-cruiser-prado.webp'],
            ['key' => 'veh_chr', 'title' => 'Toyota CHR GT Turbo', 'alt' => 'Toyota C-HR GT Turbo crossover SUV', 'category' => 'vehicles', 'path' => 'images/site/vehicles/toyota-chr-gt-turbo.webp'],
            ['key' => 'veh_kdh', 'title' => 'Toyota KDH Highroof', 'alt' => 'Toyota HiAce KDH Highroof 14-seat van', 'category' => 'vehicles', 'path' => 'images/site/vehicles/toyota-kdh-highroof.webp'],
            ['key' => 'veh_e200', 'title' => 'Mercedes-Benz E200 AMG', 'alt' => 'Mercedes-Benz E200 AMG luxury sedan', 'category' => 'vehicles', 'path' => 'images/site/vehicles/mercedes-benz-e200-amg.webp'],
            ['key' => 'veh_axia', 'title' => 'Perodua Axia G', 'alt' => 'Perodua Axia G compact hatchback', 'category' => 'vehicles', 'path' => 'images/site/vehicles/perodua-axia-g.webp'],
            ['key' => 'veh_xtrail', 'title' => 'Nissan X-Trail Hybrid', 'alt' => 'Nissan X-Trail Hybrid SUV', 'category' => 'vehicles', 'path' => 'images/site/vehicles/nissan-x-trail-hybrid.webp'],
            ['key' => 'veh_vezel', 'title' => 'Honda Vezel RS Sensing', 'alt' => 'Honda Vezel RS Sensing hybrid crossover', 'category' => 'vehicles', 'path' => 'images/site/vehicles/honda-vezel-rs-sensing.webp'],
            ['key' => 'veh_montero', 'title' => 'Mitsubishi Montero Sport', 'alt' => 'Mitsubishi Montero Sport 7-seat SUV', 'category' => 'vehicles', 'path' => 'images/site/vehicles/mitsubishi-montero-sport.webp'],
        ];

        $assetIds = [];
        foreach ($existingPhotos as $idx => $p) {
            $full = public_path($p['path']);
            $size = file_exists($full) ? filesize($full) : 0;
            $dim = file_exists($full) ? @getimagesize($full) : false;

            $asset = MediaAsset::firstOrCreate(
                ['file_path' => $p['path']],
                [
                    'title' => $p['title'],
                    'alt_text' => $p['alt'],
                    'category' => $p['category'],
                    'disk' => 'public_root',
                    'thumbnail_path' => $p['path'],
                    'mime_type' => 'image/webp',
                    'file_size' => $size,
                    'width' => $dim[0] ?? 1200,
                    'height' => $dim[1] ?? 800,
                    'focal_x' => 50,
                    'focal_y' => 50,
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                ]
            );
            $assetIds[$p['key']] = $asset->id;
        }

        // Seed default text & image content slots
        $contents = [
            ['hero', 'hero_eyebrow', 'Car365 • Sri Lanka Fleet Operations', null],
            ['hero', 'hero_heading', "Your Journey.\nYour Car.\nYour Freedom.", null],
            ['hero', 'hero_description', 'Reserve maintained economy cars, hybrids, sedans, SUVs, and vans across Colombo, Kandy, and Bandaranaike International Airport with transparent LKR rates and real-time calendar availability.', null],
            ['hero', 'hero_primary_cta_text', 'Explore Our Fleet', null],
            ['hero', 'hero_primary_cta_url', '/vehicles', null],
            ['hero', 'hero_secondary_cta_text', 'Book Now', null],
            ['hero', 'hero_secondary_cta_url', '#rental-search', null],
            ['hero', 'hero_badge_title', 'Inspected Fleet • Real-Time Date Locking', null],
            ['hero', 'hero_badge_subtitle', 'Self-drive cars, chauffeurs, driving permits & airport transfers', null],
            ['hero', 'hero_desktop_image', null, $assetIds['hero_desktop'] ?? null],
            ['hero', 'hero_mobile_image', null, $assetIds['hero_desktop'] ?? null],

            ['about', 'about_heading', 'Dependable Fleet Management Built Around Clarity', null],
            ['about', 'about_intro', 'Car365 operates a maintained fleet across Colombo, Kandy, and Negombo Airport (BIA) for business travellers, families, and visitors exploring Sri Lanka. Every booking is backed by live availability checks, documented handover inspections, itemized rental agreements, and separately managed refundable security deposits.', null],
            ['about', 'about_secondary_text', 'Whether you need a daily self-drive hybrid, a chauffeur-driven SUV for the hill country, or a fixed-fare airport transfer, our local branch desks ensure punctual handover and clear billing.', null],
            ['about', 'about_cta_text', 'Learn More', null],
            ['about', 'about_image', null, $assetIds['about_photo'] ?? null],

            ['contact', 'contact_heading', 'Have a Question or Custom Itinerary?', null],
            ['contact', 'contact_subtitle', 'Send an inquiry directly to our reservations team.', null],
            ['contact', 'contact_image', null, $assetIds['contact_photo'] ?? null],

            ['social', 'social_facebook', '', null],
            ['social', 'social_instagram', '', null],
            ['social', 'social_linkedin', '', null],
            ['social', 'social_youtube', '', null],

            ['visibility', 'show_featured_vehicles', '1', null],
            ['visibility', 'show_categories', '1', null],
            ['visibility', 'show_about', '1', null],
            ['visibility', 'show_stats', '1', null],
            ['visibility', 'show_services', '1', null],
            ['visibility', 'show_why_choose', '1', null],
            ['visibility', 'show_how_it_works', '1', null],
            ['visibility', 'show_destinations', '1', null],
            ['visibility', 'show_reviews', '1', null],
            ['visibility', 'show_contact', '1', null],

            ['settings', 'seo_meta_description', 'Car365 offers inspected self-drive cars, chauffeur-driven vehicles, Sri Lanka driving permits, and fixed-fare airport transfers across Colombo, Kandy, and BIA Airport.', null],
        ];

        foreach ($contents as [$section, $key, $val, $mediaId]) {
            WebsiteContent::firstOrCreate(
                ['key' => $key],
                [
                    'section' => $section,
                    'value' => $val,
                    'draft_value' => $val,
                    'media_asset_id' => $mediaId,
                    'draft_media_asset_id' => $mediaId,
                    'has_unpublished_changes' => false,
                ]
            );
        }

        // Seed Hero Banner item (supports multiple ordered banners!)
        if (WebsiteItem::where('type', 'hero_banner')->count() === 0) {
            WebsiteItem::create([
                'type' => 'hero_banner',
                'title' => "Your Journey.\nYour Car.\nYour Freedom.",
                'subtitle' => 'Car365 • Sri Lanka Fleet Operations',
                'description' => 'Reserve maintained economy cars, hybrids, sedans, SUVs, and vans across Colombo, Kandy, and Bandaranaike International Airport with transparent LKR rates and real-time calendar availability.',
                'cta_text' => 'Explore Our Fleet',
                'cta_url' => '/vehicles',
                'secondary_cta_text' => 'Book Now',
                'secondary_cta_url' => '#rental-search',
                'media_asset_id' => $assetIds['hero_desktop'] ?? null,
                'mobile_media_asset_id' => $assetIds['hero_desktop'] ?? null,
                'sort_order' => 1,
                'is_active' => true,
            ]);
        }

        // Seed Services
        if (WebsiteItem::where('type', 'service')->count() === 0) {
            $services = [
                ['Self-Drive Rentals', 'Featured', 'Pick up an inspected hatchback, hybrid, sedan, or SUV with flexible daily, weekly, and monthly rates.', 'Browse Self-Drive', '/vehicles?rental_type=self_drive', $assetIds['svc_self_drive'] ?? null],
                ['Chauffeur-Driven Rentals', 'Featured', 'Travel comfortably with experienced local drivers for business meetings, airport arrivals, and multi-day tours.', 'Book With Driver', '/vehicles?rental_type=chauffeur', $assetIds['svc_chauffeur'] ?? null],
                ['Airport Transfers', 'Featured', 'Fixed-fare private transfers between Bandaranaike International Airport (BIA) and major destinations islandwide.', 'View Transfer Fares', '/transfers', $assetIds['svc_airport'] ?? null],
                ['Driving Permits', 'Standard', 'Online Sri Lanka temporary driving permit processing for international visitors with BIA Airport or hotel delivery.', 'Apply for Permit', '/permits', null],
                ['Long-Term & Corporate Rentals', 'Standard', 'Discounted 14-day and 30-day monthly rates with scheduled servicing included for business and extended stays.', 'Request Corporate Quote', '/contact', null],
                ['Vehicle Delivery & Collection', 'Standard', 'Optional doorstep delivery and collection at BIA Airport, Colombo hotels, Kandy, Galle, Sigiriya, and Ella.', 'Check Delivery Zones', '/vehicles', null],
            ];
            foreach ($services as $i => [$t, $tag, $desc, $cta, $url, $mid]) {
                WebsiteItem::create([
                    'type' => 'service',
                    'title' => $t,
                    'tag' => $tag,
                    'description' => $desc,
                    'cta_text' => $cta,
                    'cta_url' => $url,
                    'media_asset_id' => $mid,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ]);
            }
        }

        // Seed Travel Destinations
        if (WebsiteItem::where('type', 'destination')->count() === 0) {
            $destinations = [
                ['Colombo', 'Commercial Capital & Coast', 'Expressway access & business hubs', '/transfers', $assetIds['dest_colombo'] ?? null],
                ['Ella', 'Highland Tea Country', 'Scenic mountain passes & viewpoints', '/transfers', $assetIds['dest_ella'] ?? null],
                ['Kandy', 'Cultural Hill Capital', 'Temple of the Tooth & lakeside drives', '/transfers', $assetIds['dest_kandy'] ?? null],
                ['Galle', 'Southern Heritage Coast', 'Dutch Fort & southern expressway', '/transfers', $assetIds['dest_galle'] ?? null],
                ['Nuwara Eliya', 'Cool Climate Estates', 'Tea plantations & hill roads', '/transfers', $assetIds['dest_nuwara'] ?? null],
                ['Sigiriya', 'Cultural Triangle', 'Ancient rock fortress & wildlife parks', '/transfers', $assetIds['dest_sigiriya'] ?? null],
            ];
            foreach ($destinations as $i => [$name, $tag, $desc, $url, $mid]) {
                WebsiteItem::create([
                    'type' => 'destination',
                    'title' => $name,
                    'tag' => $tag,
                    'description' => $desc,
                    'cta_url' => $url,
                    'media_asset_id' => $mid,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ]);
            }
        }

        WebsiteContentService::clearCache();
    }
}
