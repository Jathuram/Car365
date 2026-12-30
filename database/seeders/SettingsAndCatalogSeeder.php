<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Branch;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\VehicleCategory;
use Illuminate\Database\Seeder;

class SettingsAndCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['general', 'company_name', 'CeylonDrive Car Rentals', 'string'],
            ['general', 'company_tagline', 'Trusted Self-Drive & Chauffeur Car Rentals Across Sri Lanka', 'string'],
            ['general', 'company_address', 'No. 45, Galle Road, Colombo 03, Sri Lanka', 'string'],
            ['general', 'company_phone', '+94 11 234 5678', 'string'],
            ['general', 'company_email', 'reservations@ceylondrive.lk', 'string'],
            ['general', 'whatsapp_number', '94771234567', 'string'],
            ['general', 'currency', 'LKR', 'string'],
            ['general', 'timezone', 'Asia/Colombo', 'string'],
            ['general', 'company_reg_no', 'PV-00248912', 'string'],
            ['pricing', 'tax_rate', '0', 'decimal'],
            ['pricing', 'tax_label', 'VAT', 'string'],
            ['pricing', 'weekend_surcharge_percent', '10', 'decimal'],
            ['pricing', 'long_term_discount_percent', '5', 'decimal'],
            ['pricing', 'monthly_discount_percent', '15', 'decimal'],
            ['pricing', 'default_driver_daily_rate', '3500', 'decimal'],
            ['pricing', 'late_return_grace_minutes', '60', 'integer'],
            ['policies', 'cancellation_free_hours', '48', 'integer'],
            ['policies', 'cancellation_policy', 'Free cancellation up to 48 hours before scheduled pickup. Cancellations within 48 hours may incur a 1-day rental charge.', 'text'],
            ['policies', 'min_driver_age', '21', 'integer'],
            ['policies', 'advance_payment_percent', '25', 'integer'],
            ['numbering', 'invoice_prefix', 'INV', 'string'],
            ['numbering', 'receipt_prefix', 'RCP', 'string'],
            ['numbering', 'booking_prefix', 'BK', 'string'],
            ['numbering', 'agreement_prefix', 'AGR', 'string'],
            ['notifications', 'email_notifications_enabled', '0', 'boolean'],
            ['notifications', 'reminder_hours_before_pickup', '24', 'integer'],
            ['notifications', 'reminder_days_before_expiry', '30', 'integer'],
            ['branding', 'primary_color', '#181D23', 'string'],
            ['branding', 'accent_color', '#343D48', 'string'],
        ];

        foreach ($settings as [$group, $key, $value, $type]) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['group' => $group, 'value' => $value, 'type' => $type]
            );
        }
        Setting::flushCache();

        $branches = [
            [
                'code' => 'CMB-HQ',
                'name' => 'Colombo Head Office',
                'address' => 'No. 45, Galle Road, Colombo 03',
                'city' => 'Colombo',
                'phone' => '+94 11 234 5678',
                'email' => 'colombo@ceylondrive.lk',
                'manager_name' => 'Nimal Perera',
                'opening_hours' => '07:30 - 20:30',
            ],
            [
                'code' => 'KDY-01',
                'name' => 'Kandy City Branch',
                'address' => 'No. 112, Peradeniya Road, Kandy',
                'city' => 'Kandy',
                'phone' => '+94 81 222 3456',
                'email' => 'kandy@ceylondrive.lk',
                'manager_name' => 'Saman Wijesinghe',
                'opening_hours' => '08:00 - 19:00',
            ],
            [
                'code' => 'BIA-01',
                'name' => 'Negombo Airport Desk',
                'address' => 'Arrival Terminal & No. 18, Airport Road, Katunayake',
                'city' => 'Negombo',
                'phone' => '+94 31 225 7890',
                'email' => 'airport@ceylondrive.lk',
                'manager_name' => 'Dilani Fernando',
                'opening_hours' => '00:00 - 23:59 (24/7)',
            ],
        ];
        foreach ($branches as $b) {
            Branch::firstOrCreate(['code' => $b['code']], $b + ['is_active' => true]);
        }

        $categories = [
            ['slug' => 'economy', 'name' => 'Economy', 'description' => 'Fuel-efficient compact cars ideal for city travel.', 'default_daily_rate' => 6500, 'default_deposit' => 25000, 'sort_order' => 1],
            ['slug' => 'sedan', 'name' => 'Sedan', 'description' => 'Comfortable sedans for business and family trips.', 'default_daily_rate' => 10500, 'default_deposit' => 40000, 'sort_order' => 2],
            ['slug' => 'suv', 'name' => 'SUV & 4x4', 'description' => 'Spacious SUVs for hill country and long journeys.', 'default_daily_rate' => 18500, 'default_deposit' => 60000, 'sort_order' => 3],
            ['slug' => 'van', 'name' => 'Van & MPV', 'description' => 'Multi-seat vans for group tours and airport transfers.', 'default_daily_rate' => 16000, 'default_deposit' => 50000, 'sort_order' => 4],
            ['slug' => 'luxury', 'name' => 'Luxury', 'description' => 'Executive vehicles for weddings, VIPs, and corporate travel.', 'default_daily_rate' => 32000, 'default_deposit' => 100000, 'sort_order' => 5],
            ['slug' => 'hybrid', 'name' => 'Hybrid', 'description' => 'Eco-friendly hybrid vehicles with exceptional mileage.', 'default_daily_rate' => 9500, 'default_deposit' => 35000, 'sort_order' => 6],
        ];
        foreach ($categories as $c) {
            VehicleCategory::firstOrCreate(['slug' => $c['slug']], $c + ['is_active' => true]);
        }

        $paymentMethods = [
            ['code' => 'cash', 'name' => 'Cash', 'instructions' => 'Pay in LKR at our rental counter.', 'requires_reference' => false, 'sort_order' => 1],
            ['code' => 'bank_transfer', 'name' => 'Bank Transfer', 'instructions' => 'Transfer to CeylonDrive Pvt Ltd, Commercial Bank, Acc: 8001234567.', 'requires_reference' => true, 'sort_order' => 2],
            ['code' => 'card', 'name' => 'Credit / Debit Card (POS)', 'instructions' => 'Pay at POS terminal. Only store authorization reference, never raw card numbers.', 'requires_reference' => true, 'sort_order' => 3],
            ['code' => 'online_transfer', 'name' => 'Online Payment / QR', 'instructions' => 'LankaQR or online banking slip reference.', 'requires_reference' => true, 'sort_order' => 4],
        ];
        foreach ($paymentMethods as $pm) {
            PaymentMethod::firstOrCreate(['code' => $pm['code']], $pm + ['is_active' => true]);
        }

        $addons = [
            ['code' => 'GPS', 'name' => 'GPS Navigation Unit', 'description' => 'Turn-by-turn Sri Lanka road map device.', 'pricing_type' => 'per_day', 'price' => 500],
            ['code' => 'BABY_SEAT', 'name' => 'Child Safety Seat', 'description' => 'ISOFIX infant/toddler safety seat.', 'pricing_type' => 'per_day', 'price' => 750],
            ['code' => 'WIFI', 'name' => 'Pocket Wi-Fi Hotspot', 'description' => 'Unlimited 4G router for travel.', 'pricing_type' => 'per_day', 'price' => 600],
            ['code' => 'FULL_INS', 'name' => 'Extra Collision Waiver', 'description' => 'Reduced excess coverage for peace of mind.', 'pricing_type' => 'per_day', 'price' => 1500],
            ['code' => 'AIRPORT_MEET', 'name' => 'Airport Meet & Greet', 'description' => 'Dedicated arrival hall welcome & handover.', 'pricing_type' => 'per_booking', 'price' => 2500],
        ];
        foreach ($addons as $a) {
            Addon::firstOrCreate(['code' => $a['code']], $a + ['is_active' => true]);
        }

        $expenseCategories = [
            ['code' => 'FUEL', 'name' => 'Fuel', 'description' => 'Petrol, diesel, and charging expenses'],
            ['code' => 'MAINT', 'name' => 'Maintenance & Repairs', 'description' => 'Servicing, spare parts, workshop labor'],
            ['code' => 'INS', 'name' => 'Insurance & Licences', 'description' => 'Vehicle insurance premiums & revenue licences'],
            ['code' => 'DRIVER', 'name' => 'Driver Payments', 'description' => 'Driver salaries, daily allowances & trip batta'],
            ['code' => 'CLEAN', 'name' => 'Vehicle Cleaning', 'description' => 'Car wash, detailing, sanitization'],
            ['code' => 'OFFICE', 'name' => 'Office & Utilities', 'description' => 'Rent, electricity, internet, stationery'],
            ['code' => 'LEASE', 'name' => 'Vehicle Leasing', 'description' => 'Monthly partner/lease payouts'],
            ['code' => 'TOLLS', 'name' => 'Parking & Tolls', 'description' => 'Highway tolls and parking fees'],
            ['code' => 'OTHER', 'name' => 'Other Operating Expenses', 'description' => 'Miscellaneous operational costs'],
        ];
        foreach ($expenseCategories as $ec) {
            ExpenseCategory::firstOrCreate(['code' => $ec['code']], $ec + ['is_active' => true]);
        }

        $suppliers = [
            ['name' => 'AutoCare Motors Colombo', 'contact_person' => 'Roshan Silva', 'phone' => '+94 11 267 8901', 'email' => 'service@autocare.lk', 'address' => 'Nawala Road, Rajagiriya', 'category' => 'workshop'],
            ['name' => 'Lanka Genuine Parts', 'contact_person' => 'Priyantha Kumara', 'phone' => '+94 11 244 5566', 'email' => 'sales@lankaparts.lk', 'address' => 'Panchikawatte, Colombo 10', 'category' => 'parts'],
            ['name' => 'Ceylinco General Insurance', 'contact_person' => 'Anoma Jayasinghe', 'phone' => '+94 11 248 5757', 'email' => 'fleet@ceylinco.lk', 'address' => 'Colombo 02', 'category' => 'insurance'],
            ['name' => 'Sparkle Auto Spa', 'contact_person' => 'Kamal Bandara', 'phone' => '+94 77 889 9001', 'email' => 'hello@sparkleauto.lk', 'address' => 'Kandy Road, Kelaniya', 'category' => 'cleaning'],
        ];
        foreach ($suppliers as $s) {
            Supplier::firstOrCreate(['name' => $s['name']], $s + ['is_active' => true]);
        }
    }
}
