<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Models\WebsiteContent;
use App\Models\WebsiteItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class WebsiteContentService
{
    public const CACHE_KEY_CONTENTS = 'car365_cms_contents_v1';
    public const CACHE_KEY_ITEMS = 'car365_cms_items_v1';

    public static function isPreviewMode(): bool
    {
        return request()->boolean('cms_preview')
            && Auth::check()
            && Auth::user()->hasPermission('settings.manage');
    }

    public static function allContents(): Collection
    {
        if (self::isPreviewMode()) {
            return WebsiteContent::with(['media', 'draftMedia'])->get()->keyBy('key');
        }
        return Cache::remember(self::CACHE_KEY_CONTENTS, 3600, function () {
            return WebsiteContent::with(['media'])->get()->keyBy('key');
        });
    }

    public static function text(string $key, ?string $default = null): ?string
    {
        $row = self::allContents()->get($key);
        if (!$row) {
            return $default;
        }
        if (self::isPreviewMode() && $row->has_unpublished_changes && $row->draft_value !== null) {
            return $row->draft_value;
        }
        return ($row->value !== null && $row->value !== '') ? $row->value : $default;
    }

    public static function bool(string $key, bool $default = true): bool
    {
        $val = self::text($key);
        if ($val === null) {
            return $default;
        }
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Resolve media asset (url, alt, focal style) with preview support & safe fallback.
     */
    public static function media(string $key, string $fallbackRelativePath, string $fallbackAlt = ''): array
    {
        $row = self::allContents()->get($key);
        $asset = null;
        if ($row) {
            if (self::isPreviewMode() && $row->has_unpublished_changes && $row->draftMedia && $row->draftMedia->is_active) {
                $asset = $row->draftMedia;
            } elseif ($row->media && $row->media->is_active) {
                $asset = $row->media;
            }
        }

        if ($asset) {
            return [
                'url' => $asset->url,
                'alt' => $asset->alt_text ?: ($asset->title ?: $fallbackAlt),
                'focal_style' => $asset->focal_style,
                'asset' => $asset,
            ];
        }

        return [
            'url' => site_media($key, $fallbackRelativePath),
            'alt' => $fallbackAlt,
            'focal_style' => 'object-position: 50% 50%;',
            'asset' => null,
        ];
    }

    public static function items(string $type): Collection
    {
        $grouped = Cache::remember(self::CACHE_KEY_ITEMS, 3600, function () {
            return WebsiteItem::with(['media', 'mobileMedia'])
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy('type');
        });

        return $grouped->get($type, collect());
    }

    public static function saveContent(string $section, string $key, ?string $value, ?int $mediaAssetId = null, bool $publish = true): WebsiteContent
    {
        $row = WebsiteContent::firstOrNew(['key' => $key]);
        $row->section = $section;

        if ($publish) {
            $row->value = $value;
            $row->draft_value = $value;
            if ($mediaAssetId !== null) {
                $row->media_asset_id = $mediaAssetId ?: null;
                $row->draft_media_asset_id = $mediaAssetId ?: null;
            }
            $row->has_unpublished_changes = false;
        } else {
            $row->draft_value = $value;
            if ($mediaAssetId !== null) {
                $row->draft_media_asset_id = $mediaAssetId ?: null;
            }
            $row->has_unpublished_changes = true;
        }

        $row->save();
        if ($publish) {
            self::clearCache();
        }

        return $row;
    }

    public static function publishAllDrafts(?string $section = null): int
    {
        $query = WebsiteContent::where('has_unpublished_changes', true);
        if ($section) {
            $query->where('section', $section);
        }
        $rows = $query->get();
        foreach ($rows as $r) {
            if ($r->draft_value !== null) {
                $r->value = $r->draft_value;
            }
            if ($r->draft_media_asset_id !== null) {
                $r->media_asset_id = $r->draft_media_asset_id;
            }
            $r->has_unpublished_changes = false;
            $r->save();
        }
        self::clearCache();
        return $rows->count();
    }

    public static function hasPendingDrafts(): bool
    {
        return WebsiteContent::where('has_unpublished_changes', true)->exists();
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY_CONTENTS);
        Cache::forget(self::CACHE_KEY_ITEMS);
        Cache::forget('app_settings_all');
    }
}
