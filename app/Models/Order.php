<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    public const STATUSES = [
        'Pending',
        'Confirmed',
        'Processing',
        'Dispatched',
        'Delivered',
        'Completed',
        'Cancelled',
    ];

    /** @var list<string> */
    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'shop_name',
        'mobile',
        'email',
        'address',
        'city',
        'state',
        'pincode',
        'order_notes',
        'admin_notes',
        'price_authorized',
        'total_items',
        'total_quantity',
        'subtotal',
        'discount_amount',
        'gst_percent',
        'gst_amount',
        'other_charges',
        'total_amount',
        'status',
        'pdf_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_authorized' => 'boolean',
            'total_items' => 'integer',
            'total_quantity' => 'integer',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'gst_percent' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'other_charges' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get Bootstrap/AdminLTE badge class for the order status.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'Pending' => 'badge-warning',
            'Confirmed' => 'badge-info',
            'Processing' => 'badge-primary',
            'Dispatched' => 'badge-purple',
            'Delivered', 'Completed' => 'badge-success',
            'Cancelled' => 'badge-danger',
            default => 'badge-secondary',
        };
    }
}
