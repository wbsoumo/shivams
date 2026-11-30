<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'batch_code',
        'uploaded_by',
        'reviewed_by',
        'filename',
        'file_type',
        'import_mode',
        'total_rows',
        'valid_rows',
        'error_rows',
        'new_products_count',
        'updates_count',
        'errors_json',
        'status',
        'reviewed_at',
        'rolled_back_at',
        'rolled_back_by',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'errors_json' => 'array',
            'reviewed_at' => 'datetime',
            'rolled_back_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function rollbackUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rolled_back_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductImportItem::class);
    }

    public function updateLogs(): HasMany
    {
        return $this->hasMany(ProductUpdateLog::class);
    }
}
