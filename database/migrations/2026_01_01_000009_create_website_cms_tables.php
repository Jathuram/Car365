<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('alt_text', 240)->nullable();
            $table->string('category', 50)->default('general'); // hero, about, services, destinations, contact, branding, general
            $table->string('disk', 20)->default('public'); // public (storage) or public_root (public/images/...)
            $table->string('file_path', 255);
            $table->string('thumbnail_path', 255)->nullable();
            $table->string('mime_type', 60)->default('image/webp');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedInteger('width')->default(0);
            $table->unsignedInteger('height')->default(0);
            $table->unsignedTinyInteger('focal_x')->default(50);
            $table->unsignedTinyInteger('focal_y')->default(50);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['category', 'is_active', 'sort_order']);
        });

        Schema::create('website_contents', function (Blueprint $table) {
            $table->id();
            $table->string('section', 60);
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->text('draft_value')->nullable();
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->foreignId('draft_media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->boolean('has_unpublished_changes')->default(false);
            $table->timestamps();
            $table->index('section');
        });

        Schema::create('website_items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40); // hero_banner, service, destination
            $table->string('title', 180);
            $table->string('subtitle', 200)->nullable();
            $table->text('description')->nullable();
            $table->string('tag', 80)->nullable();
            $table->string('cta_text', 80)->nullable();
            $table->string('cta_url', 255)->nullable();
            $table->string('secondary_cta_text', 80)->nullable();
            $table->string('secondary_cta_url', 255)->nullable();
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->foreignId('mobile_media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['type', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_items');
        Schema::dropIfExists('website_contents');
        Schema::dropIfExists('media_assets');
    }
};
