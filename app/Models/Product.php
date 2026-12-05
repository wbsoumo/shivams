<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'category_id',
        'price_group_id',
        'sku',
        'model_number',
        'name',
        'slug',
        'short_description',
        'description',
        'price',
        'mrp',
        'stock',
        'min_order_qty',
        'unit',
        'warranty',
        'image',
        'gallery',
        'specifications',
        'is_new_launch',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'mrp' => 'decimal:2',
            'stock' => 'integer',
            'min_order_qty' => 'integer',
            'gallery' => 'array',
            'specifications' => 'array',
            'is_new_launch' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Category to which this product belongs.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Master price group controlling Price ON/OFF visibility.
     */
    public function priceGroup(): BelongsTo
    {
        return $this->belongsTo(PriceGroup::class);
    }

    /**
     * Check whether this product's price group is currently set to ON.
     */
    public function isGroupPriceVisible(): bool
    {
        $group = $this->priceGroup ?? $this->category?->priceGroup;

        return $group ? (bool) $group->price_visible : false;
    }

    /**
     * Audit log records for this product.
     */
    public function updateLogs(): HasMany
    {
        return $this->hasMany(ProductUpdateLog::class)->latest();
    }

    /**
     * Reels tagged with this product.
     */
    public function reels(): HasMany
    {
        return $this->hasMany(Reel::class);
    }

    /**
     * Scope only active products visible to customers.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Order products using custom saved arrangement first, then featured/new/id fallback.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByRaw('CASE WHEN sort_order = 0 THEN 2147483647 ELSE sort_order END ASC')
            ->orderByDesc('is_featured')
            ->orderByDesc('is_new_launch')
            ->orderBy('id');
    }

    /**
     * Wholesale price (WP) stored in price column.
     */
    public function getWholesalePriceAttribute(): float
    {
        return (float) $this->price;
    }

    /**
     * Retail price (RP) stored in mrp column (nullable if unset).
     */
    public function getRetailPriceAttribute(): ?float
    {
        return $this->mrp !== null ? (float) $this->mrp : null;
    }

    /**
     * Retail price (RP) for billing/display, falling back to WP if RP is unset.
     */
    public function getEffectiveRetailPriceAttribute(): float
    {
        return ($this->mrp !== null && (float) $this->mrp > 0)
            ? (float) $this->mrp
            : (float) $this->price;
    }

    /**
     * Display model number (falls back to SKU code when dedicated model number is unset).
     */
    public function getDisplayModelNumberAttribute(): string
    {
        return trim((string) ($this->model_number ?: $this->sku));
    }

    /**
     * Resolve primary image URL.
     */
    public function getImageUrlAttribute(): string
    {
        if (! empty($this->image)) {
            if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
                return $this->image;
            }

            return asset(ltrim($this->image, '/'));
        }

        return asset('uploads/placeholders/product-default.svg');
    }

    /**
     * Resolve all gallery image URLs (primary image + additional gallery images).
     *
     * @return list<string>
     */
    public function getGalleryUrlsAttribute(): array
    {
        $urls = [$this->image_url];
        $extra = is_array($this->gallery) ? $this->gallery : [];

        foreach ($extra as $path) {
            if (! is_string($path) || trim($path) === '') {
                continue;
            }
            $url = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
                ? $path
                : asset(ltrim($path, '/'));

            if (! in_array($url, $urls, true)) {
                $urls[] = $url;
            }
        }

        return $urls;
    }
}
