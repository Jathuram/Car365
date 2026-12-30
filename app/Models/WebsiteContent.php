<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteContent extends Model
{
    protected $fillable = [
        'section', 'key', 'value', 'draft_value',
        'media_asset_id', 'draft_media_asset_id', 'has_unpublished_changes',
    ];

    protected $casts = [
        'has_unpublished_changes' => 'boolean',
    ];

    public function media()
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function draftMedia()
    {
        return $this->belongsTo(MediaAsset::class, 'draft_media_asset_id');
    }
}
