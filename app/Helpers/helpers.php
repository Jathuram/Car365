<?php

use App\Models\Setting;

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::getValue($key, $default);
    }
}

if (!function_exists('currency_code')) {
    function currency_code(): string
    {
        return (string) setting('currency', config('app.currency', 'LKR'));
    }
}

if (!function_exists('money')) {
    function money(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $formatted = number_format((float) ($amount ?? 0), 2);
        return $withSymbol ? currency_code() . ' ' . $formatted : $formatted;
    }
}

if (!function_exists('status_badge_class')) {
    function status_badge_class(string $status): string
    {
        // Strict enterprise semantic palette: soft green, soft blue, soft red, neutral grey (no yellow/amber/orange)
        return match (strtolower($status)) {
            'available', 'completed', 'paid', 'verified', 'approved', 'processed', 'resolved', 'active_ok'
                => 'bg-[#ECFDF5] text-[#059669] border border-[#059669]/20',
            'confirmed', 'reserved', 'ready_for_pickup', 'on_trip', 'in_progress', 'active', 'partially_paid', 'partially_refunded', 'held'
                => 'bg-[#EFF6FF] text-[#2563EB] border border-[#2563EB]/20',
            'overdue', 'rejected', 'reversed', 'forfeited', 'poor', 'restricted'
                => 'bg-[#FEF2F2] text-[#DC2626] border border-[#DC2626]/20',
            'cancelled', 'no_show', 'void'
                => 'bg-[#F3F4F6] text-[#475467] border border-[#E5E7EB]',
            'pending', 'pending_reversal', 'scheduled', 'open', 'unpaid', 'maintenance', 'off_duty', 'fair', 'inactive', 'retired'
                => 'bg-[#F3F4F6] text-[#343D48] border border-[#E5E7EB]',
            default
                => 'bg-[#F3F4F6] text-[#475467] border border-[#E5E7EB]',
        };
    }
}

if (!function_exists('company_name')) {
    function company_name(): string
    {
        return (string) setting('company_name', config('app.name', 'Car365'));
    }
}

if (!function_exists('site_media')) {
    function site_media(string $settingKey, string $fallbackRelativePath): string
    {
        $custom = setting($settingKey);
        if (is_string($custom) && trim($custom) !== '') {
            if (str_starts_with($custom, 'http://') || str_starts_with($custom, 'https://')) {
                return $custom;
            }
            if (str_starts_with($custom, 'images/')) {
                return asset($custom);
            }
            return asset('storage/' . ltrim($custom, '/'));
        }
        return asset($fallbackRelativePath);
    }
}

if (!function_exists('cms_text')) {
    function cms_text(string $key, ?string $default = null): ?string
    {
        return \App\Services\WebsiteContentService::text($key, $default);
    }
}

if (!function_exists('cms_bool')) {
    function cms_bool(string $key, bool $default = true): bool
    {
        return \App\Services\WebsiteContentService::bool($key, $default);
    }
}

if (!function_exists('cms_media')) {
    function cms_media(string $key, string $fallbackRelativePath, string $fallbackAlt = ''): array
    {
        return \App\Services\WebsiteContentService::media($key, $fallbackRelativePath, $fallbackAlt);
    }
}

if (!function_exists('cms_items')) {
    function cms_items(string $type): \Illuminate\Support\Collection
    {
        return \App\Services\WebsiteContentService::items($type);
    }
}

if (!function_exists('cms_logo_url')) {
    function cms_logo_url(): string
    {
        $logo = setting('company_logo');
        if (is_string($logo) && trim($logo) !== '') {
            if (str_starts_with($logo, 'http://') || str_starts_with($logo, 'https://')) {
                return $logo;
            }
            if (str_starts_with($logo, 'images/')) {
                return asset($logo);
            }
            return asset('storage/' . ltrim($logo, '/'));
        }
        return asset('images/car365-logo.png');
    }
}

if (!function_exists('cms_favicon_url')) {
    function cms_favicon_url(): string
    {
        $fav = setting('company_favicon');
        if (is_string($fav) && trim($fav) !== '') {
            if (str_starts_with($fav, 'http://') || str_starts_with($fav, 'https://')) {
                return $fav;
            }
            if (str_starts_with($fav, 'images/')) {
                return asset($fav);
            }
            return asset('storage/' . ltrim($fav, '/'));
        }
        return asset('favicon.svg?v=car365v2');
    }
}
