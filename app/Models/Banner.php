<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Banner extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'price_group_id',
        'placement',
        'eyebrow',
        'title',
        'subtitle',
        'cta_text',
        'cta_link',
        'image',
        'highlights',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'highlights' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function priceGroup(): BelongsTo
    {
        return $this->belongsTo(PriceGroup::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeForHomepage(Builder $query): Builder
    {
        return $query->whereNull('price_group_id')
            ->where(function (Builder $sub): void {
                $sub->whereNull('placement')->orWhere('placement', 'homepage');
            });
    }

    public function scopeForExploreProducts(Builder $query): Builder
    {
        return $query->whereNull('price_group_id')
            ->where('placement', 'explore_products');
    }

    public function scopeForPriceGroup(Builder $query, int $priceGroupId): Builder
    {
        return $query->where('price_group_id', $priceGroupId);
    }

    public function getImageUrlAttribute(): string
    {
        if (! empty($this->image)) {
            if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
                return $this->image;
            }

            return asset(ltrim($this->image, '/'));
        }

        return asset('uploads/placeholders/hero-banner.svg');
    }
}
