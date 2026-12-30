<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaAsset extends Model
{
    protected $fillable = [
        'title', 'alt_text', 'category', 'disk', 'file_path', 'thumbnail_path',
        'mime_type', 'file_size', 'width', 'height', 'focal_x', 'focal_y',
        'sort_order', 'is_active', 'uploaded_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'focal_x' => 'integer',
        'focal_y' => 'integer',
        'sort_order' => 'integer',
    ];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        if ($this->disk === 'public_root') {
            return asset(ltrim($this->file_path, '/'));
        }
        return asset('storage/' . ltrim($this->file_path, '/'));
    }

    public function getThumbnailUrlAttribute(): string
    {
        $path = $this->thumbnail_path ?: $this->file_path;
        if ($this->disk === 'public_root') {
            return asset(ltrim($path, '/'));
        }
        return asset('storage/' . ltrim($path, '/'));
    }

    public function getFocalStyleAttribute(): string
    {
        return "object-position: {$this->focal_x}% {$this->focal_y}%;";
    }

    public function getFormattedSizeAttribute(): string
    {
        $kb = round($this->file_size / 1024, 1);
        return $kb >= 1024 ? round($kb / 1024, 2) . ' MB' : $kb . ' KB';
    }
}
