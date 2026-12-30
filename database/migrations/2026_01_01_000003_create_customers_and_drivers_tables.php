<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('customer_code', 30)->unique();
            $table->string('full_name', 150);
            $table->string('email', 150)->index();
            $table->string('phone', 40)->index();
            $table->string('alternate_phone', 40)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality', 80)->default('Sri Lankan');
            $table->string('id_type', 20)->default('nic'); // nic, passport
            $table->string('id_number', 60)->unique();
            $table->string('driving_licence_no', 60)->nullable()->index();
            $table->date('licence_expiry')->nullable()->index();
            $table->text('address')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('emergency_contact_name', 120)->nullable();
            $table->string('emergency_contact_phone', 40)->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_restricted')->default(false);
            $table->string('restriction_reason')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('type', 50); // nic_front, nic_back, passport, driving_licence_front, driving_licence_back, proof_of_address, other
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('file_size')->default(0);
            $table->string('status', 30)->default('pending'); // pending, verified, rejected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('driver_code', 30)->unique();
            $table->string('full_name', 150);
            $table->string('phone', 40);
            $table->string('email', 150)->nullable();
            $table->string('nic_number', 60)->nullable();
            $table->string('licence_number', 60)->unique();
            $table->date('licence_expiry')->index();
            $table->decimal('daily_rate', 12, 2)->default(3500);
            $table->decimal('allowance_per_day', 12, 2)->default(1000);
            $table->string('status', 30)->default('available')->index(); // available, on_trip, off_duty, inactive
            $table->date('joining_date')->nullable();
            $table->string('emergency_contact', 120)->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('rating_avg', 3, 2)->default(5.00);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('customer_documents');
        Schema::dropIfExists('customers');
    }
};
