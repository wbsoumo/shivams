<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reel extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'title',
        'caption',
        'video_type',
        'video_url',
        'video_file',
        'thumbnail',
        'product_id',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderByDesc('id');
    }

    /**
     * Resolve thumbnail URL.
     */
    public function getThumbnailUrlAttribute(): string
    {
        if (! empty($this->thumbnail)) {
            if (str_starts_with($this->thumbnail, 'http://') || str_starts_with($this->thumbnail, 'https://')) {
                return $this->thumbnail;
            }

            return asset(ltrim($this->thumbnail, '/'));
        }

        return asset('uploads/placeholders/reel-default.svg');
    }

    /**
     * Resolve playable video source or embed URL.
     */
    public function getPlayableSourceAttribute(): ?string
    {
        if ($this->video_type === 'upload' && ! empty($this->video_file)) {
            $path = ltrim($this->video_file, '/');
            $full = public_path($path);
            $ver = file_exists($full) ? filemtime($full) : '2';

            return asset($path).'?v='.$ver;
        }

        if ($this->video_type === 'youtube' && ! empty($this->video_url)) {
            if (preg_match('/(?:youtube\.com\/(?:watch\?v=|shorts\/|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/', $this->video_url, $matches)) {
                return 'https://www.youtube.com/embed/'.$matches[1].'?autoplay=1&rel=0';
            }
        }

        if ($this->video_type === 'instagram' && ! empty($this->video_url)) {
            if (preg_match('/instagram\.com\/(?:reel|p)\/([A-Za-z0-9_-]+)/', $this->video_url, $matches)) {
                return 'https://www.instagram.com/reel/'.$matches[1].'/embed';
            }
        }

        return $this->video_url;
    }
}
