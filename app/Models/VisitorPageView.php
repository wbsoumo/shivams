<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitorPageView extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'visitor_id',
        'session_id',
        'user_id',
        'product_id',
        'category_id',
        'path',
        'page_title',
        'route_name',
        'page_type',
        'referrer',
        'referrer_source',
        'device_type',
        'browser',
        'os',
        'ip_address',
        'country_code',
        'state_name',
        'city_name',
        'latitude',
        'longitude',
        'duration_seconds',
        'is_verified',
        'viewed_at',
        'last_active_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'duration_seconds' => 'integer',
            'is_verified' => 'boolean',
            'viewed_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
