<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permit_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 40)->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name', 150);
            $table->string('email', 150);
            $table->string('phone', 40);
            $table->string('nationality', 80);
            $table->string('passport_number', 60);
            $table->string('home_licence_number', 80);
            $table->string('licence_country', 80);
            $table->date('arrival_date');
            $table->string('delivery_method', 30)->default('airport_pickup'); // airport_pickup, hotel_delivery, branch_pickup
            $table->string('delivery_address', 255)->nullable();
            $table->json('vehicle_classes')->nullable();
            $table->decimal('permit_fee', 12, 2)->default(12500);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('total_fee', 12, 2)->default(12500);
            $table->string('passport_file_path')->nullable();
            $table->string('licence_file_path')->nullable();
            $table->string('status', 30)->default('pending'); // pending, verified, issued, delivered, rejected
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'arrival_date']);
        });

        Schema::create('transfer_routes', function (Blueprint $table) {
            $table->id();
            $table->string('origin', 120);
            $table->string('destination', 120);
            $table->unsignedInteger('distance_km')->default(0);
            $table->string('estimated_duration', 60)->default('1 hr');
            $table->decimal('sedan_price', 12, 2)->default(0);
            $table->decimal('suv_price', 12, 2)->default(0);
            $table->decimal('van_price', 12, 2)->default(0);
            $table->decimal('luxury_price', 12, 2)->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('transfer_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 40)->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('transfer_route_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pickup_location', 200);
            $table->string('dropoff_location', 200);
            $table->dateTime('pickup_at');
            $table->string('flight_number', 40)->nullable();
            $table->unsignedSmallInteger('passengers')->default(2);
            $table->unsignedSmallInteger('luggage')->default(2);
            $table->string('vehicle_class', 30)->default('sedan'); // sedan, suv, van, luxury
            $table->string('full_name', 150);
            $table->string('email', 150);
            $table->string('phone', 40);
            $table->decimal('quoted_price', 12, 2)->default(0);
            $table->string('status', 30)->default('pending'); // pending, confirmed, assigned, completed, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'pickup_at']);
        });

        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('description', 200)->nullable();
            $table->string('discount_type', 20)->default('percent'); // percent, fixed
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->decimal('min_order_amount', 12, 2)->default(0);
            $table->decimal('max_discount_amount', 12, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('category', 60)->default('Travel Guide');
            $table->string('excerpt', 400);
            $table->longText('content');
            $table->string('author_name', 120)->default('Car365 Editorial');
            $table->unsignedSmallInteger('read_time_minutes')->default(5);
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['is_published', 'published_at']);
        });

        Schema::create('partner_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 40)->unique();
            $table->string('full_name', 150);
            $table->string('email', 150);
            $table->string('phone', 40);
            $table->string('city', 80);
            $table->string('vehicle_make_model', 150);
            $table->unsignedSmallInteger('vehicle_year');
            $table->string('vehicle_category', 60);
            $table->string('registration_number', 40)->nullable();
            $table->decimal('expected_monthly_rate', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending'); // pending, reviewing, approved, rejected
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_inquiries');
        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('promo_codes');
        Schema::dropIfExists('transfer_bookings');
        Schema::dropIfExists('transfer_routes');
        Schema::dropIfExists('permit_applications');
    }
};
