<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WholesaleInquiry extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'name',
        'shop_name',
        'mobile',
        'email',
        'business_type',
        'city',
        'message',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
