<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Non-destructively upgrade legacy SVG placeholder vehicle paths and any
     * hardcoded localhost/127.0.0.1 URLs to real committed WebP fleet photos.
     * Existing custom uploaded vehicle photos are preserved untouched.
     */
    public function up(): void
    {
        $regMap = [
            'CAA-4821' => 'images/site/vehicles/toyota-aqua-hybrid.webp',
            'CAB-9104' => 'images/site/vehicles/suzuki-wagon-r-fz.webp',
            'CAD-3318' => 'images/site/vehicles/toyota-corolla-axio.webp',
            'CBE-7740' => 'images/site/vehicles/honda-civic-rs-turbo.webp',
            'CBF-5529' => 'images/site/vehicles/toyota-land-cruiser-prado.webp',
            'CBG-1208' => 'images/site/vehicles/toyota-chr-gt-turbo.webp',
            'CBH-8811' => 'images/site/vehicles/toyota-kdh-highroof.webp',
            'CBJ-4012' => 'images/site/vehicles/mercedes-benz-e200-amg.webp',
            'CBK-6690' => 'images/site/vehicles/perodua-axia-g.webp',
            'CBL-2190' => 'images/site/vehicles/nissan-x-trail-hybrid.webp',
            'CBM-7452' => 'images/site/vehicles/honda-vezel-rs-sensing.webp',
            'CBN-9903' => 'images/site/vehicles/mitsubishi-montero-sport.webp',
        ];

        $vehicles = DB::table('vehicles')->select('id', 'registration_number', 'name', 'primary_image')->get();

        foreach ($vehicles as $v) {
            $current = trim((string) ($v->primary_image ?? ''));
            $newPath = null;

            // 1. Strip hardcoded localhost / 127.0.0.1 prefix if present
            if (preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?/(.*)$#i', $current, $m)) {
                $stripped = ltrim($m[3], '/');
                $stripped = preg_replace('#^storage/#', '', $stripped);
                $current = $stripped;
                $newPath = $stripped;
            }

            // 2. Replace empty or legacy SVG illustration paths with genuine committed WebP photos
            $isLegacySvg = $current === ''
                || str_starts_with($current, 'images/vehicles/')
                || str_ends_with(strtolower($current), '.svg');

            if ($isLegacySvg) {
                $candidate = $regMap[$v->registration_number]
                    ?? ('images/site/vehicles/' . Str::slug($v->name) . '.webp');

                if (file_exists(public_path($candidate))) {
                    $newPath = $candidate;
                }
            }

            if ($newPath !== null && $newPath !== $v->primary_image) {
                DB::table('vehicles')
                    ->where('id', $v->id)
                    ->update(['primary_image' => $newPath, 'updated_at' => now()]);
            }
        }

        // Normalize any localhost/127.0.0.1 paths in vehicle_images
        if (DB::getSchemaBuilder()->hasTable('vehicle_images')) {
            $imgs = DB::table('vehicle_images')->select('id', 'path')->get();
            foreach ($imgs as $img) {
                $p = trim((string) ($img->path ?? ''));
                if (preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?/(.*)$#i', $p, $m)) {
                    $stripped = preg_replace('#^storage/#', '', ltrim($m[3], '/'));
                    DB::table('vehicle_images')
                        ->where('id', $img->id)
                        ->update(['path' => $stripped, 'updated_at' => now()]);
                }
            }
        }

        // Normalize any localhost/127.0.0.1 paths in settings (logo/favicon/site_media)
        if (DB::getSchemaBuilder()->hasTable('settings')) {
            $settings = DB::table('settings')->select('id', 'value')->get();
            foreach ($settings as $s) {
                $val = trim((string) ($s->value ?? ''));
                if (preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?/(.*)$#i', $val, $m)) {
                    $stripped = preg_replace('#^storage/#', '', ltrim($m[3], '/'));
                    DB::table('settings')
                        ->where('id', $s->id)
                        ->update(['value' => $stripped, 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: do not revert real photographs back to SVGs
    }
};
