<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->decimal('default_daily_rate', 12, 2)->default(0);
            $table->decimal('default_deposit', 12, 2)->default(0);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('vehicle_categories')->restrictOnDelete();
            $table->string('registration_number', 40)->unique();
            $table->string('name', 150);
            $table->string('brand', 80);
            $table->string('model', 80);
            $table->unsignedSmallInteger('year');
            $table->string('transmission', 30)->default('automatic'); // automatic, manual
            $table->string('fuel_type', 30)->default('petrol'); // petrol, diesel, hybrid, electric
            $table->unsignedTinyInteger('seats')->default(5);
            $table->string('color', 50);
            $table->string('chassis_number', 80)->unique();
            $table->string('engine_number', 80)->nullable();
            $table->unsignedInteger('current_mileage')->default(0);
            $table->decimal('hourly_rate', 12, 2)->default(0);
            $table->decimal('daily_rate', 12, 2);
            $table->decimal('weekly_rate', 12, 2)->default(0);
            $table->decimal('monthly_rate', 12, 2)->default(0);
            $table->decimal('security_deposit', 12, 2)->default(0);
            $table->unsignedInteger('included_mileage_per_day')->default(100);
            $table->decimal('extra_km_rate', 12, 2)->default(80);
            $table->decimal('late_return_hourly_rate', 12, 2)->default(1000);
            $table->string('ownership_type', 40)->default('company'); // company, leased, partner
            $table->string('owner_name', 120)->nullable();
            $table->string('insurance_provider', 120)->nullable();
            $table->string('insurance_policy_no', 80)->nullable();
            $table->date('insurance_expiry')->nullable()->index();
            $table->string('revenue_licence_no', 80)->nullable();
            $table->date('revenue_licence_expiry')->nullable()->index();
            $table->date('service_due_date')->nullable()->index();
            $table->unsignedInteger('service_due_mileage')->nullable();
            $table->string('status', 30)->default('available')->index(); // available, reserved, rented, maintenance, inactive, retired
            $table->boolean('is_featured')->default(false);
            $table->string('primary_image')->nullable();
            $table->text('features')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['branch_id', 'status']);
            $table->index(['category_id', 'status']);
        });

        Schema::create('vehicle_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('path');
            $table->string('caption')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('vehicle_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('type', 60); // insurance, revenue_licence, emission_test, registration, lease_agreement, other
            $table->string('title', 150);
            $table->string('document_number', 80)->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vehicle_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('from_branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('to_branch_id')->constrained('branches')->restrictOnDelete();
            $table->dateTime('transfer_date');
            $table->string('reason')->nullable();
            $table->string('status', 30)->default('completed'); // pending, completed, cancelled
            $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('rate_type', 20); // hourly, daily, weekly, monthly
            $table->decimal('rate', 12, 2);
            $table->unsignedInteger('min_duration')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['vehicle_id', 'rate_type', 'min_duration']);
        });

        Schema::create('seasonal_rates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('category_id')->nullable()->constrained('vehicle_categories')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('multiplier', 6, 3)->default(1.000);
            $table->decimal('flat_override', 12, 2)->nullable();
            $table->decimal('weekend_multiplier', 6, 3)->default(1.000);
            $table->integer('priority')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['start_date', 'end_date', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seasonal_rates');
        Schema::dropIfExists('vehicle_rates');
        Schema::dropIfExists('vehicle_transfers');
        Schema::dropIfExists('vehicle_documents');
        Schema::dropIfExists('vehicle_images');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('vehicle_categories');
    }
};
