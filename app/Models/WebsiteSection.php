<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WebsiteSection extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'website_id',
        'section_type',
        'title',
        'content',
        'settings',
        'previous_content',
        'pending_ai_content',
        'source_fact_keys',
        'sort_order',
        'is_visible',
        'version',
        'last_generated_at',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'settings' => 'array',
            'previous_content' => 'array',
            'pending_ai_content' => 'array',
            'source_fact_keys' => 'array',
            'is_visible' => 'boolean',
            'version' => 'integer',
            'last_generated_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function hasPendingProposal(): bool
    {
        return is_array($this->pending_ai_content) && ! empty($this->pending_ai_content);
    }
}
