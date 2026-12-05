<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebSearchResult extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'website_id',
        'query',
        'title',
        'url',
        'snippet',
        'extracted_info',
        'confirmation_status',
        'is_ambiguous',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'extracted_info' => 'array',
            'is_ambiguous' => 'boolean',
            'confirmed_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }
}

