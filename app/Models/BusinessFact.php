<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessFact extends Model
{
    use HasFactory;

    public const STATUS_VERIFIED = 'verified';
    public const STATUS_UNVERIFIED = 'unverified';
    public const STATUS_CONFLICTING = 'conflicting';
    public const STATUS_MISSING = 'missing';

    protected $fillable = [
        'website_id',
        'website_source_id',
        'fact_key',
        'label',
        'value',
        'source_reference',
        'verification_status',
        'confidence',
        'conflict_details',
        'conflicting_options',
        'owner_note',
        'confirmed_at',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'integer',
            'conflicting_options' => 'array',
            'confirmed_at' => 'datetime',
            'extracted_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(WebsiteSource::class, 'website_source_id');
    }
}
