<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteItem extends Model
{
    protected $fillable = [
        'type', 'title', 'subtitle', 'description', 'tag',
        'cta_text', 'cta_url', 'secondary_cta_text', 'secondary_cta_url',
        'media_asset_id', 'mobile_media_asset_id', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function media()
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function mobileMedia()
    {
        return $this->belongsTo(MediaAsset::class, 'mobile_media_asset_id');
    }

    public function scopeActiveType($query, string $type)
    {
        return $query->where('type', $type)->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
