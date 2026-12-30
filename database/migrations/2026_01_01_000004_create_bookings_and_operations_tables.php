<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 40)->unique();
            $table->text('description')->nullable();
            $table->string('pricing_type', 20)->default('per_day'); // per_day, per_booking
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number', 40)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('pickup_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('return_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('booking_source', 20)->default('counter'); // online, counter, phone
            $table->string('rental_type', 20)->default('self_drive'); // self_drive, chauffeur
            $table->dateTime('pickup_at')->index();
            $table->dateTime('return_at')->index();
            $table->dateTime('actual_return_at')->nullable();
            $table->unsignedInteger('duration_hours')->default(0);
            $table->unsignedInteger('duration_days')->default(1);
            $table->decimal('rental_amount', 12, 2)->default(0);
            $table->decimal('weekend_surcharge', 12, 2)->default(0);
            $table->decimal('seasonal_adjustment', 12, 2)->default(0);
            $table->decimal('long_term_discount', 12, 2)->default(0);
            $table->decimal('driver_charge', 12, 2)->default(0);
            $table->decimal('delivery_charge', 12, 2)->default(0);
            $table->decimal('collection_charge', 12, 2)->default(0);
            $table->decimal('addons_total', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->string('discount_reason')->nullable();
            $table->decimal('taxable_amount', 12, 2)->default(0);
            $table->decimal('tax_rate', 6, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('security_deposit', 12, 2)->default(0);
            $table->decimal('extra_charges_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance_amount', 12, 2)->default(0);
            $table->json('pricing_snapshot')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending, confirmed, ready_for_pickup, active, completed, cancelled, no_show
            $table->string('cancellation_reason')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('extension_requested_at')->nullable();
            $table->dateTime('requested_return_at')->nullable();
            $table->dateTime('cancellation_requested_at')->nullable();
            $table->string('pickup_location')->nullable();
            $table->string('dropoff_location')->nullable();
            $table->text('notes')->nullable();
            $table->text('special_requests')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['vehicle_id', 'status', 'pickup_at', 'return_at']);
            $table->index(['pickup_branch_id', 'status']);
        });

        Schema::create('booking_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('addon_id')->nullable()->constrained('addons')->nullOnDelete();
            $table->string('name', 120);
            $table->string('pricing_type', 20);
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('total_price', 12, 2);
            $table->timestamps();
        });

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('driver_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->restrictOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->dateTime('start_at')->index();
            $table->dateTime('end_at')->index();
            $table->dateTime('actual_start_at')->nullable();
            $table->dateTime('actual_end_at')->nullable();
            $table->unsignedInteger('start_mileage')->nullable();
            $table->unsignedInteger('end_mileage')->nullable();
            $table->decimal('allowance_amount', 12, 2)->default(0);
            $table->decimal('trip_expenses_total', 12, 2)->default(0);
            $table->string('status', 30)->default('assigned')->index(); // assigned, started, completed, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['driver_id', 'status', 'start_at', 'end_at']);
        });

        Schema::create('rental_agreements', function (Blueprint $table) {
            $table->id();
            $table->string('agreement_number', 40)->unique();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->longText('template_snapshot')->nullable();
            $table->longText('terms_text');
            $table->longText('customer_signature')->nullable();
            $table->longText('staff_signature')->nullable();
            $table->dateTime('signed_at')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pdf_path')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('vehicle_handovers', function (Blueprint $table) {
            $table->id();
            $table->string('handover_number', 40)->unique();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('handover_at');
            $table->unsignedInteger('starting_mileage');
            $table->string('fuel_level', 30); // empty, quarter, half, three_quarter, full
            $table->string('overall_condition', 30)->default('good'); // excellent, good, fair, poor
            $table->text('existing_damages_notes')->nullable();
            $table->json('accessories_checklist')->nullable();
            $table->json('photos')->nullable();
            $table->boolean('customer_acknowledged')->default(false);
            $table->boolean('documents_verified')->default(false);
            $table->boolean('payment_verified')->default(false);
            $table->longText('customer_signature')->nullable();
            $table->longText('staff_signature')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 40)->unique();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('returned_at');
            $table->unsignedInteger('ending_mileage');
            $table->string('fuel_level', 30);
            $table->string('overall_condition', 30)->default('good');
            $table->text('new_damages_notes')->nullable();
            $table->json('accessories_checklist')->nullable();
            $table->json('photos')->nullable();
            $table->unsignedInteger('km_driven')->default(0);
            $table->unsignedInteger('allowed_km')->default(0);
            $table->unsignedInteger('extra_km')->default(0);
            $table->decimal('extra_km_charge', 12, 2)->default(0);
            $table->decimal('late_hours', 8, 2)->default(0);
            $table->decimal('late_return_charge', 12, 2)->default(0);
            $table->decimal('fuel_charge', 12, 2)->default(0);
            $table->decimal('damage_charge', 12, 2)->default(0);
            $table->decimal('other_charges', 12, 2)->default(0);
            $table->decimal('total_additional_charges', 12, 2)->default(0);
            $table->decimal('deposit_held', 12, 2)->default(0);
            $table->decimal('deposit_deducted', 12, 2)->default(0);
            $table->decimal('deposit_refundable', 12, 2)->default(0);
            $table->string('next_vehicle_status', 30)->default('available'); // available, maintenance
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->string('stage', 30); // handover, return, routine
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('inspected_at');
            $table->string('exterior_status', 30)->default('good');
            $table->string('interior_status', 30)->default('good');
            $table->string('tires_status', 30)->default('good');
            $table->string('lights_status', 30)->default('good');
            $table->string('engine_status', 30)->default('good');
            $table->json('checklist')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_damages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('handover_id')->nullable()->constrained('vehicle_handovers')->nullOnDelete();
            $table->foreignId('return_id')->nullable()->constrained('vehicle_returns')->nullOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stage', 30)->default('existing'); // existing, new, maintenance
            $table->string('location', 100);
            $table->string('severity', 20)->default('minor'); // minor, moderate, major
            $table->text('description');
            $table->decimal('estimated_cost', 12, 2)->default(0);
            $table->string('photo_path')->nullable();
            $table->boolean('is_resolved')->default(false);
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_damages');
        Schema::dropIfExists('vehicle_inspections');
        Schema::dropIfExists('vehicle_returns');
        Schema::dropIfExists('vehicle_handovers');
        Schema::dropIfExists('rental_agreements');
        Schema::dropIfExists('driver_assignments');
        Schema::dropIfExists('booking_status_histories');
        Schema::dropIfExists('booking_addons');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('addons');
    }
};
