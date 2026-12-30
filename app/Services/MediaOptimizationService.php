<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Models\WebsiteContent;
use App\Models\WebsiteItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaOptimizationService
{
    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Validate actual image binary, optimize/compress to WebP, generate thumbnail, and save MediaAsset.
     */
    public function uploadAndOptimize(
        UploadedFile $file,
        string $category = 'general',
        ?string $title = null,
        ?string $altText = null,
        int $focalX = 50,
        int $focalY = 50,
        int $maxWidth = 1600
    ): MediaAsset {
        $realPath = $file->getRealPath();
        $imgInfo = $realPath ? @getimagesize($realPath) : false;
        if (!$imgInfo || !in_array($imgInfo['mime'] ?? '', self::ALLOWED_MIMES, true)) {
            throw new \InvalidArgumentException('Uploaded file must be a genuine JPG, JPEG, PNG, or WebP photograph.');
        }

        $origMime = $imgInfo['mime'];
        $source = match ($origMime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (!$source) {
            throw new \InvalidArgumentException('Unable to decode uploaded photograph. Please upload a valid image.');
        }

        // Handle transparent PNG/WebP cleanly
        imagepalettetotruecolor($source);
        imagealphablending($source, true);
        imagesavealpha($source, true);

        $origW = imagesx($source);
        $origH = imagesy($source);

        // Compress & resize main image proportionally if wider than $maxWidth
        $mainImg = $source;
        $mainW = $origW;
        $mainH = $origH;
        if ($origW > $maxWidth) {
            $mainW = $maxWidth;
            $mainH = max(1, (int) round($origH * ($maxWidth / $origW)));
            $resized = imagecreatetruecolor($mainW, $mainH);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
            imagecopyresampled($resized, $source, 0, 0, 0, 0, $mainW, $mainH, $origW, $origH);
            $mainImg = $resized;
        }

        $slug = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $unique = $slug . '-' . Str::lower(Str::random(8)) . '.webp';
        $mainRel = "website-media/{$category}/{$unique}";
        $thumbRel = "website-media/thumbs/{$unique}";

        Storage::disk('public')->makeDirectory("website-media/{$category}");
        Storage::disk('public')->makeDirectory('website-media/thumbs');

        // Encode main WebP
        ob_start();
        imagewebp($mainImg, null, 82);
        $mainBytes = ob_get_clean();
        Storage::disk('public')->put($mainRel, $mainBytes);

        // Generate 480px WebP thumbnail
        $thumbW = min(480, $mainW);
        $thumbH = max(1, (int) round($mainH * ($thumbW / $mainW)));
        $thumbImg = imagecreatetruecolor($thumbW, $thumbH);
        imagealphablending($thumbImg, false);
        imagesavealpha($thumbImg, true);
        imagefill($thumbImg, 0, 0, imagecolorallocatealpha($thumbImg, 0, 0, 0, 127));
        imagecopyresampled($thumbImg, $mainImg, 0, 0, 0, 0, $thumbW, $thumbH, $mainW, $mainH);
        ob_start();
        imagewebp($thumbImg, null, 78);
        $thumbBytes = ob_get_clean();
        Storage::disk('public')->put($thumbRel, $thumbBytes);

        imagedestroy($thumbImg);
        if ($mainImg !== $source) {
            imagedestroy($mainImg);
        }
        imagedestroy($source);

        $cleanTitle = $title ?: Str::headline(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));

        return MediaAsset::create([
            'title' => Str::limit($cleanTitle, 155, ''),
            'alt_text' => $altText ?: $cleanTitle,
            'category' => $category,
            'disk' => 'public',
            'file_path' => $mainRel,
            'thumbnail_path' => $thumbRel,
            'mime_type' => 'image/webp',
            'file_size' => strlen($mainBytes),
            'width' => $mainW,
            'height' => $mainH,
            'focal_x' => max(0, min(100, $focalX)),
            'focal_y' => max(0, min(100, $focalY)),
            'sort_order' => ((int) MediaAsset::max('sort_order')) + 1,
            'is_active' => true,
            'uploaded_by' => Auth::id(),
        ]);
    }

    /**
     * Replace an existing MediaAsset's image file in place without breaking references.
     */
    public function replaceAssetFile(MediaAsset $asset, UploadedFile $file, int $maxWidth = 1600): MediaAsset
    {
        $realPath = $file->getRealPath();
        $imgInfo = $realPath ? @getimagesize($realPath) : false;
        if (!$imgInfo || !in_array($imgInfo['mime'] ?? '', self::ALLOWED_MIMES, true)) {
            throw new \InvalidArgumentException('Uploaded file must be a genuine JPG, JPEG, PNG, or WebP photograph.');
        }

        $origMime = $imgInfo['mime'];
        $source = match ($origMime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (!$source) {
            throw new \InvalidArgumentException('Unable to decode uploaded photograph. Please upload a valid image.');
        }

        imagepalettetotruecolor($source);
        imagealphablending($source, true);
        imagesavealpha($source, true);

        $origW = imagesx($source);
        $origH = imagesy($source);

        $mainImg = $source;
        $mainW = $origW;
        $mainH = $origH;
        if ($origW > $maxWidth) {
            $mainW = $maxWidth;
            $mainH = max(1, (int) round($origH * ($maxWidth / $origW)));
            $resized = imagecreatetruecolor($mainW, $mainH);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
            imagecopyresampled($resized, $source, 0, 0, 0, 0, $mainW, $mainH, $origW, $origH);
            $mainImg = $resized;
        }

        $category = $asset->category ?: 'general';
        $slug = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $unique = $slug . '-' . Str::lower(Str::random(8)) . '.webp';
        $mainRel = "website-media/{$category}/{$unique}";
        $thumbRel = "website-media/thumbs/{$unique}";

        Storage::disk('public')->makeDirectory("website-media/{$category}");
        Storage::disk('public')->makeDirectory('website-media/thumbs');

        ob_start();
        imagewebp($mainImg, null, 82);
        $mainBytes = ob_get_clean();
        Storage::disk('public')->put($mainRel, $mainBytes);

        $thumbW = min(480, $mainW);
        $thumbH = max(1, (int) round($mainH * ($thumbW / $mainW)));
        $thumbImg = imagecreatetruecolor($thumbW, $thumbH);
        imagealphablending($thumbImg, false);
        imagesavealpha($thumbImg, true);
        imagefill($thumbImg, 0, 0, imagecolorallocatealpha($thumbImg, 0, 0, 0, 127));
        imagecopyresampled($thumbImg, $mainImg, 0, 0, 0, 0, $thumbW, $thumbH, $mainW, $mainH);
        ob_start();
        imagewebp($thumbImg, null, 78);
        $thumbBytes = ob_get_clean();
        Storage::disk('public')->put($thumbRel, $thumbBytes);

        imagedestroy($thumbImg);
        if ($mainImg !== $source) {
            imagedestroy($mainImg);
        }
        imagedestroy($source);

        // Delete old uploaded files on public disk if replacing an uploaded asset
        if ($asset->disk === 'public') {
            if ($asset->file_path) {
                Storage::disk('public')->delete($asset->file_path);
            }
            if ($asset->thumbnail_path) {
                Storage::disk('public')->delete($asset->thumbnail_path);
            }
        }

        $asset->update([
            'disk' => 'public',
            'file_path' => $mainRel,
            'thumbnail_path' => $thumbRel,
            'mime_type' => 'image/webp',
            'file_size' => strlen($mainBytes),
            'width' => $mainW,
            'height' => $mainH,
        ]);

        return $asset->fresh();
    }

    /**
     * Return human-readable list of website sections referencing this media asset.
     */
    public function usageReferences(MediaAsset $asset): array
    {
        $refs = [];
        $contents = WebsiteContent::where('media_asset_id', $asset->id)
            ->orWhere('draft_media_asset_id', $asset->id)
            ->get(['section', 'key']);
        foreach ($contents as $c) {
            $refs[] = ucfirst($c->section) . ' (' . $c->key . ')';
        }
        $items = WebsiteItem::where('media_asset_id', $asset->id)
            ->orWhere('mobile_media_asset_id', $asset->id)
            ->get(['type', 'title']);
        foreach ($items as $it) {
            $refs[] = Str::headline($it->type) . ': ' . $it->title;
        }
        if ($asset->file_path) {
            $vehicleCount = \App\Models\Vehicle::where('primary_image', $asset->file_path)->count();
            if ($vehicleCount > 0) {
                $refs[] = "Fleet Vehicle ({$vehicleCount})";
            }
            if (\App\Models\Setting::getValue('company_logo') === $asset->file_path) {
                $refs[] = 'Website Logo';
            }
            if (\App\Models\Setting::getValue('company_favicon') === $asset->file_path) {
                $refs[] = 'Website Favicon';
            }
        }
        return array_values(array_unique($refs));
    }

    /**
     * Delete an unused MediaAsset safely (blocks deletion if referenced anywhere).
     */
    public function deleteIfUnused(MediaAsset $asset): array
    {
        $refs = $this->usageReferences($asset);
        if (count($refs) > 0) {
            return [
                'deleted' => false,
                'message' => 'Cannot delete "' . $asset->title . '" because it is currently used by: ' . implode(', ', $refs),
            ];
        }

        if ($asset->disk === 'public') {
            if ($asset->file_path) {
                Storage::disk('public')->delete($asset->file_path);
            }
            if ($asset->thumbnail_path) {
                Storage::disk('public')->delete($asset->thumbnail_path);
            }
        }
        $asset->delete();

        return ['deleted' => true, 'message' => 'Photograph removed from media library.'];
    }
}
