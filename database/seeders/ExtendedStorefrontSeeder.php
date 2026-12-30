<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\PromoCode;
use App\Models\TransferRoute;
use Illuminate\Database\Seeder;

class ExtendedStorefrontSeeder extends Seeder
{
    public function run(): void
    {
        $routes = [
            ['origin' => 'Bandaranaike Airport (BIA)', 'destination' => 'Colombo City', 'distance_km' => 35, 'estimated_duration' => '45 mins', 'sedan_price' => 8500, 'suv_price' => 13500, 'van_price' => 14500, 'luxury_price' => 24000, 'is_featured' => true],
            ['origin' => 'Bandaranaike Airport (BIA)', 'destination' => 'Negombo Beach', 'distance_km' => 12, 'estimated_duration' => '20 mins', 'sedan_price' => 4500, 'suv_price' => 7500, 'van_price' => 8000, 'luxury_price' => 14000, 'is_featured' => true],
            ['origin' => 'Bandaranaike Airport (BIA)', 'destination' => 'Kandy City', 'distance_km' => 105, 'estimated_duration' => '3 hrs', 'sedan_price' => 21000, 'suv_price' => 31000, 'van_price' => 33000, 'luxury_price' => 52000, 'is_featured' => true],
            ['origin' => 'Bandaranaike Airport (BIA)', 'destination' => 'Galle Fort', 'distance_km' => 155, 'estimated_duration' => '2 hrs 30 mins', 'sedan_price' => 26500, 'suv_price' => 38000, 'van_price' => 40000, 'luxury_price' => 62000, 'is_featured' => true],
            ['origin' => 'Bandaranaike Airport (BIA)', 'destination' => 'Sigiriya / Dambulla', 'distance_km' => 150, 'estimated_duration' => '3 hrs 30 mins', 'sedan_price' => 28000, 'suv_price' => 40000, 'van_price' => 42000, 'luxury_price' => 65000, 'is_featured' => false],
            ['origin' => 'Bandaranaike Airport (BIA)', 'destination' => 'Ella Town', 'distance_km' => 215, 'estimated_duration' => '5 hrs', 'sedan_price' => 39000, 'suv_price' => 54000, 'van_price' => 58000, 'luxury_price' => 85000, 'is_featured' => false],
            ['origin' => 'Colombo City', 'destination' => 'Galle / Mirissa', 'distance_km' => 130, 'estimated_duration' => '2 hrs', 'sedan_price' => 22500, 'suv_price' => 33000, 'van_price' => 35000, 'luxury_price' => 55000, 'is_featured' => false],
            ['origin' => 'Colombo City', 'destination' => 'Nuwara Eliya', 'distance_km' => 170, 'estimated_duration' => '4 hrs 30 mins', 'sedan_price' => 32000, 'suv_price' => 46000, 'van_price' => 48000, 'luxury_price' => 74000, 'is_featured' => false],
            ['origin' => 'Kandy City', 'destination' => 'Ella Town', 'distance_km' => 135, 'estimated_duration' => '4 hrs', 'sedan_price' => 26000, 'suv_price' => 37500, 'van_price' => 39500, 'luxury_price' => 60000, 'is_featured' => false],
        ];

        foreach ($routes as $r) {
            TransferRoute::firstOrCreate(
                ['origin' => $r['origin'], 'destination' => $r['destination']],
                $r + ['is_active' => true]
            );
        }

        $promos = [
            [
                'code' => 'WELCOME10',
                'description' => '10% off your online booking (up to LKR 10,000)',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'min_order_amount' => 10000,
                'max_discount_amount' => 10000,
                'is_active' => true,
            ],
            [
                'code' => 'LONGTRIP2500',
                'description' => 'Flat LKR 2,500 off bookings above LKR 25,000',
                'discount_type' => 'fixed',
                'discount_value' => 2500,
                'min_order_amount' => 25000,
                'max_discount_amount' => null,
                'is_active' => true,
            ],
        ];

        foreach ($promos as $p) {
            PromoCode::firstOrCreate(['code' => $p['code']], $p);
        }

        $posts = [
            [
                'title' => 'Complete Guide to Driving in Sri Lanka for First-Time Visitors',
                'slug' => 'complete-guide-to-driving-in-sri-lanka',
                'category' => 'Driving Guide',
                'excerpt' => 'Everything you need to know about road rules, left-hand traffic, expressway tolls, fuel stations, and temporary driving permits before you hit the road.',
                'content' => "Driving across Sri Lanka unlocks coastal roads, misty tea estates, and heritage towns at your own pace.\n\n### 1. Road Rules & Left-Hand Traffic\nSri Lanka follows left-hand driving. Urban speed limits are typically 50 km/h, open highways are 70 km/h, and controlled-access expressways (Southern & Katunayake Expressways) allow up to 100 km/h.\n\n### 2. Required Driving Permit\nForeign licence holders need a Sri Lanka Temporary Driving Permit (endorsed via DMT or AAC) in addition to their home licence or IDP. You can apply online through Car365 Permits before landing and pick it up right at Bandaranaike International Airport.\n\n### 3. Fuel & Expressway Tolls\nMost major fuel stations accept cash (LKR) and cards. Expressway tolls are paid in LKR cash at exit booths—keep small bills handy for smooth passage.",
                'author_name' => 'Car365 Editorial',
                'read_time_minutes' => 5,
                'published_at' => now()->subDays(12),
            ],
            [
                'title' => 'Airport to Kandy & Ella: The Ultimate 7-Day Scenic Road Trip',
                'slug' => 'airport-to-kandy-and-ella-scenic-road-trip',
                'category' => 'Itinerary',
                'excerpt' => 'Plan an unforgettable hill-country self-drive or chauffeur route from BIA Airport through Pinnawala, Kandy, Nuwara Eliya, and Ella.',
                'content' => "Starting right from our Negombo Airport Desk (BIA), a 7-day hill country loop covers Sri Lanka's coolest mountain passes and tea plantations.\n\n### Recommended Vehicle\nFor couples or small families, a Hybrid Hatchback (Toyota Aqua) or Compact SUV (Honda Vezel / Toyota C-HR) handles steep inclines smoothly while keeping fuel costs low. Larger groups of 5–7 travellers should opt for a Toyota Land Cruiser Prado or Toyota KDH Highroof.\n\n### Suggested Route\n- **Days 1–2**: BIA Airport → Kandy (Temple of the Tooth, Royal Botanical Gardens)\n- **Days 3–4**: Kandy → Nuwara Eliya via Ramboda Falls & tea estates\n- **Days 5–6**: Nuwara Eliya → Ella (Nine Arch Bridge, Little Adam's Peak)\n- **Day 7**: Scenic descent via Southern Expressway back to Colombo or BIA.",
                'author_name' => 'Car365 Travel Desk',
                'read_time_minutes' => 6,
                'published_at' => now()->subDays(8),
            ],
            [
                'title' => 'Self-Drive vs Chauffeur-Driven Rental: Which Should You Choose?',
                'slug' => 'self-drive-vs-chauffeur-driven-rental',
                'category' => 'Tips',
                'excerpt' => 'Compare privacy, flexibility, local route knowledge, and total cost when choosing between self-drive cars and experienced Car365 chauffeurs.',
                'content' => "Both self-drive and chauffeur rentals are popular across Sri Lanka—the best option depends on your travel style and itinerary length.\n\n### Choose Self-Drive When:\n- You enjoy independent stops, flexible morning departures, and maximum privacy.\n- You are staying mainly around Colombo, Galle, Bentota, or familiar expressway routes.\n- You already hold a valid Sri Lankan licence or apply for a temporary driving permit.\n\n### Choose a Chauffeur When:\n- You want to relax on multi-city hill country itineraries (Sigiriya → Kandy → Ella → Yala).\n- You prefer an experienced local driver who handles mountain traffic, parking, and local dining recommendations.\n- You are travelling for business meetings and need punctual door-to-door service.",
                'author_name' => 'Car365 Operations',
                'read_time_minutes' => 4,
                'published_at' => now()->subDays(5),
            ],
            [
                'title' => 'How to Get Your Sri Lanka Temporary Driving Permit Before Arrival',
                'slug' => 'sri-lanka-temporary-driving-permit-guide',
                'category' => 'Permits',
                'excerpt' => 'Skip queues in Colombo by submitting your passport and home driving licence online for airport or hotel delivery.',
                'content' => "International visitors planning to drive a rental car, SUV, or van in Sri Lanka must hold a valid local endorsement.\n\n### Documents Needed\n1. Clear scan or photo of your valid passport bio page.\n2. Front and back photos of your valid home-country driving licence (or International Driving Permit).\n3. Confirmed arrival date and delivery preference (BIA Airport Desk, hotel delivery, or Colombo branch).\n\n### Fast Processing with Car365\nSubmit your application via our Permits page at least 48 hours before arrival. Our team verifies your documents, arranges endorsement, and hands your permit over seamlessly with your vehicle keys.",
                'author_name' => 'Car365 Permits Team',
                'read_time_minutes' => 3,
                'published_at' => now()->subDays(2),
            ],
        ];

        foreach ($posts as $post) {
            BlogPost::firstOrCreate(['slug' => $post['slug']], $post + ['is_published' => true]);
        }
    }
}
