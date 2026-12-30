<?php

namespace App\Console\Commands;

use App\Models\MediaAsset;
use App\Models\Vehicle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class VerifyMediaCommand extends Command
{
    protected $signature = 'car365:verify-media';
    protected $description = 'Verify vehicle images, CMS media assets, and public/storage symlink integrity';

    public function handle(): int
    {
        $issues = 0;

        // 1. Check storage symlink & writability
        $publicStorage = public_path('storage');
        $storagePublic = storage_path('app/public');
        $linkOk = is_link($publicStorage) || is_dir($publicStorage) || file_exists($publicStorage) || realpath($publicStorage) !== false;
        $writableOk = is_dir($storagePublic) && is_writable($storagePublic);

        $this->info('Storage symlink (public/storage): ' . ($linkOk ? 'OK' : 'MISSING'));
        $this->info('Storage writable (storage/app/public): ' . ($writableOk ? 'OK' : 'NOT WRITABLE'));
        if (!$linkOk || !$writableOk) {
            $issues++;
        }

        // 2. Check all vehicle images
        $vehicles = Vehicle::orderBy('id')->get();
        $okVehicles = 0;
        foreach ($vehicles as $v) {
            $p = (string) ($v->primary_image ?? '');
            if (preg_match('#^https?://(localhost|127\.0\.0\.1)#i', $p)) {
                $this->warn("Vehicle #{$v->id} ({$v->name}) still has localhost URL: {$p}");
                $issues++;
                continue;
            }
            if (str_ends_with(strtolower($p), '.svg')) {
                $this->warn("Vehicle #{$v->id} ({$v->name}) still uses SVG placeholder: {$p}");
                $issues++;
                continue;
            }
            $exists = str_starts_with($p, 'images/')
                ? file_exists(public_path($p))
                : ($p !== '' && Storage::disk('public')->exists(preg_replace('#^/?storage/#', '', $p)));

            if ($exists) {
                $okVehicles++;
            } else {
                $this->warn("Vehicle #{$v->id} ({$v->name}) image file missing: {$p}");
                $issues++;
            }
        }
        $this->info("Vehicles verified with real photos: {$okVehicles}/{$vehicles->count()}");

        // 3. Check CMS MediaAssets
        $assets = MediaAsset::all();
        $okAssets = 0;
        foreach ($assets as $a) {
            $exists = $a->disk === 'public_root'
                ? file_exists(public_path($a->file_path))
                : Storage::disk('public')->exists($a->file_path);
            if ($exists) {
                $okAssets++;
            } else {
                $this->warn("MediaAsset #{$a->id} ({$a->title}) missing: {$a->file_path}");
                $issues++;
            }
        }
        $this->info("CMS MediaAssets verified: {$okAssets}/{$assets->count()}");

        return $issues === 0 ? self::SUCCESS : self::FAILURE;
    }
}
