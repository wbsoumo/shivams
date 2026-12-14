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
        'is_hot',
        'is_active',
        'sort_order',
        'meta_title',
        'meta_description',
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
            'is_hot' => 'boolean',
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
     * Order products following the category sort order (matching categories dropdown),
     * placing uncategorized products last, then ordering products within each category.
     */
    public function scopeOrderedByCategory(Builder $query, bool $oldestFirstWithinCategory = false): Builder
    {
        $query->orderByRaw('CASE WHEN products.category_id IS NULL THEN 1 ELSE 0 END ASC')
            ->orderByRaw('COALESCE((SELECT c.sort_order FROM categories AS c WHERE c.id = products.category_id), 2147483647) ASC')
            ->orderByRaw('COALESCE(products.category_id, 2147483647) ASC');

        if ($oldestFirstWithinCategory) {
            return $query->orderBy('products.created_at')->orderBy('products.id');
        }

        return $query->orderByRaw('CASE WHEN products.sort_order = 0 THEN 2147483647 ELSE products.sort_order END ASC')
            ->orderByDesc('products.is_featured')
            ->orderByDesc('products.is_new_launch')
            ->orderBy('products.id');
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

    /**
     * Resolve top-right feature pill badge for product detail hero stage.
     *
     * @return array{icon: string, label: string}
     */
    public function getHighlightBadgeAttribute(): array
    {
        $text = strtolower(trim($this->name.' '.$this->short_description.' '.($this->category?->slug ?? '')));

        return match (true) {
            str_contains($text, 'memory') || str_contains($text, 'microsd') || str_contains($text, '100mb') || str_contains($text, 'uhs') => ['icon' => 'fas fa-bolt', 'label' => 'High Speed'],
            str_contains($text, 'gan') || str_contains($text, 'charger') || str_contains($text, 'pd') || str_contains($text, 'qc') => ['icon' => 'fas fa-bolt', 'label' => 'Fast Charge'],
            str_contains($text, 'cable') => ['icon' => 'fas fa-plug', 'label' => 'Heavy Duty'],
            str_contains($text, 'earbud') || str_contains($text, 'tws') || str_contains($text, 'neckband') || str_contains($text, 'dolby') => ['icon' => 'fas fa-headphones', 'label' => 'HD Sound'],
            str_contains($text, 'powerbank') => ['icon' => 'fas fa-battery-three-quarters', 'label' => 'Fast Backup'],
            str_contains($text, 'battery') => ['icon' => 'fas fa-car-battery', 'label' => 'True Rated'],
            str_contains($text, 'stand') => ['icon' => 'fas fa-sync-alt', 'label' => '360° Adjust'],
            str_contains($text, 'car') => ['icon' => 'fas fa-car', 'label' => 'Travel Ready'],
            default => ['icon' => 'fas fa-check-circle', 'label' => 'Top Quality'],
        };
    }

    /**
     * Extract 3 product-specific feature highlights (icon + label) from title, description, specs & category.
     *
     * @return list<array{icon: string, label: string}>
     */
    public function getFeatureHighlightsAttribute(): array
    {
        $text = trim($this->name.' '.$this->short_description.' '.$this->description);
        $lower = strtolower($text);
        $points = [];
        $seenLabels = [];

        $addPoint = function (string $icon, string $label) use (&$points, &$seenLabels): void {
            $norm = strtolower(trim($label));
            if ($norm === '' || isset($seenLabels[$norm]) || count($points) >= 3) {
                return;
            }
            $seenLabels[$norm] = true;
            $points[] = ['icon' => $icon, 'label' => $label];
        };

        // 1. Speed metrics (e.g. Up to 100MB/s, 480Mbps)
        if (preg_match('/(up to\s+)?(\d+(?:\.\d+)?\s*(?:MB\/s|Mbps|Gbps))/i', $text, $m)) {
            $unitFormatted = str_ireplace(['mb/s', 'mbps', 'gbps'], ['MB/s', 'Mbps', 'Gbps'], $m[2]);
            $label = ! empty($m[1]) ? 'Up to '.$unitFormatted : $unitFormatted.' Sync';
            $addPoint('fas fa-tachometer-alt', trim($label));
        }

        // 2. Class / UHS spec
        if (preg_match('/Class\s*10(?:\s*UHS-[I1-3]+)?/i', $text, $m)) {
            $addPoint('fas fa-layer-group', preg_replace('/\s+/', ' ', trim($m[0])));
        }

        // 3. Wattage / PD / GaN charging
        if (preg_match('/(\d+(?:\.\d+)?\s*W)\s*(GaN|PD|QC\s*3\.0|Slim PD|Braided)?/i', $text, $m)) {
            $suffix = ! empty($m[2]) ? ' '.trim($m[2]) : ' Fast Charge';
            $addPoint('fas fa-bolt', strtoupper(str_replace(' ', '', $m[1])).$suffix);
        } elseif (str_contains($lower, 'pps') || str_contains($lower, 'pd 3.0')) {
            $addPoint('fas fa-bolt', 'PPS + PD 3.0');
        }

        // 4. Standby / Playback hours
        if (preg_match('/(\d+)\s*Hours?\s*standby/i', $text, $m)) {
            $addPoint('fas fa-clock', $m[1].'Hr Standby');
        }
        if (preg_match('/(\d+)\s*Hours?\s*playback/i', $text, $m)) {
            $addPoint('fas fa-headphones', $m[1].'Hr Playback');
        }

        // 5. Bluetooth version
        if (preg_match('/Bluetooth\s*([\d.]+)/i', $text, $m)) {
            $addPoint('fab fa-bluetooth-b', 'Bluetooth '.$m[1]);
        }

        // 6. Key hardware & protection traits
        $keywordTraits = [
            ['waterproof & shockproof', 'fas fa-shield-alt', 'Waterproof & Shockproof'],
            ['waterproof', 'fas fa-tint', 'Waterproof Design'],
            ['dolby', 'fas fa-volume-up', 'Dolby Audio'],
            ['voice changer', 'fas fa-microphone-alt', 'Voice Changer'],
            ['vibration alert', 'fas fa-bell', 'Vibration Alert'],
            ['fingerprint', 'fas fa-fingerprint', 'Touch Control'],
            ['magnetic', 'fas fa-magnet', 'Magnetic Earbuds'],
            ['clear voice', 'fas fa-microphone', 'Clear Voice Calls'],
            ['bend tested', 'fas fa-sync-alt', '10K+ Bend Tested'],
            ['3-in-1', 'fas fa-plug', '3-in-1 Connectors'],
            ['dual output', 'fas fa-plug', 'Dual USB + Type-C'],
            ['dual-port', 'fas fa-plug', 'Dual Fast Ports'],
            ['type-c', 'fas fa-plug', 'Type-C Support'],
            ['bis certified', 'fas fa-certificate', 'BIS Certified'],
            ['surge protection', 'fas fa-shield-alt', 'IC Surge Shield'],
            ['overcharge', 'fas fa-shield-alt', 'Dual IC Safety'],
            ['led display', 'fas fa-tv', 'Digital LED'],
            ['3-device', 'fas fa-layer-group', '3-Device Charge'],
            ['360', 'fas fa-sync-alt', '360° Rotation'],
            ['suction cup', 'fas fa-grip-horizontal', 'Strong Suction'],
            ['anti-slip', 'fas fa-grip-horizontal', 'Anti-Slip Base'],
            ['carbon-steel', 'fas fa-gem', 'Metal Build'],
            ['aluminum alloy', 'fas fa-gem', 'Alloy Body'],
            ['li-polymer', 'fas fa-battery-three-quarters', 'A+ Li-Polymer'],
            ['lightweight', 'fas fa-feather-alt', 'Ultra Lightweight'],
            ['pocket case', 'fas fa-box-open', 'Compact Case'],
        ];

        foreach ($keywordTraits as [$needle, $icon, $label]) {
            if (str_contains($lower, $needle)) {
                $addPoint($icon, $label);
            }
        }

        // 7. Capacity (GB / TB / mAh)
        if (preg_match('/(\d+(?:\.\d+)?\s*(?:GB|TB))/i', $text, $m)) {
            $addPoint('fas fa-microchip', strtoupper(str_replace(' ', '', $m[1])).' Storage');
        } elseif (preg_match('/(\d+\s*mAh)/i', $text, $m)) {
            $addPoint('fas fa-battery-full', str_ireplace('mah', 'mAh', str_replace(' ', '', $m[1])).' Capacity');
        }

        // 8. Fill remaining slots with category-matched dataset defaults
        $catSlug = strtolower((string) ($this->category?->slug ?? ''));
        $categoryDefaults = match ($catSlug) {
            'memory-cards' => [
                ['fas fa-tachometer-alt', 'High Read Speed'],
                ['fas fa-layer-group', 'Class 10 UHS-I'],
                ['fas fa-shield-alt', 'Water & Shock Proof'],
            ],
            'earbuds-tws' => [
                ['fas fa-headphones', 'Deep Bass Sound'],
                ['fas fa-microphone', 'Clear Voice Calls'],
                ['fas fa-clock', 'Long Battery Case'],
            ],
            'neckbands' => [
                ['fas fa-volume-up', 'HD Stereo Sound'],
                ['fas fa-magnet', 'Magnetic Buds'],
                ['fas fa-clock', 'All-Day Backup'],
            ],
            'chargers' => [
                ['fas fa-bolt', 'Rapid Fast Charge'],
                ['fas fa-shield-alt', 'Smart IC Shield'],
                ['fas fa-certificate', 'BIS Approved'],
            ],
            'cables' => [
                ['fas fa-bolt', 'High-Speed Charge'],
                ['fas fa-sync-alt', 'Bend Resistant'],
                ['fas fa-plug', 'Tangle-Free Cord'],
            ],
            'powerbanks' => [
                ['fas fa-battery-full', 'True Rated Cell'],
                ['fas fa-bolt', 'Dual Fast Output'],
                ['fas fa-shield-alt', 'Multi-Layer Safe'],
            ],
            'batteries' => [
                ['fas fa-battery-three-quarters', 'A+ Grade Cell'],
                ['fas fa-shield-alt', 'Overcharge Safe'],
                ['fas fa-clock', 'Long Backup Life'],
            ],
            'mobile-stands' => [
                ['fas fa-sync-alt', 'Adjustable Angle'],
                ['fas fa-grip-horizontal', 'Anti-Slip Base'],
                ['fas fa-gem', 'Sturdy Metal Build'],
            ],
            'car-accessories' => [
                ['fas fa-car', 'Dashboard / Vent Fit'],
                ['fas fa-shield-alt', 'Shock Resistant'],
                ['fas fa-bolt', 'Fast Drive Ready'],
            ],
            default => [
                ['fas fa-check-circle', 'Tested Quality'],
                ['fas fa-box-open', 'Retail Box Pack'],
                ['fas fa-shipping-fast', 'Pan India Supply'],
            ],
        };

        foreach ($categoryDefaults as [$icon, $label]) {
            $addPoint($icon, $label);
        }

        return array_slice($points, 0, 3);
    }
}
