<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Website extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_VERIFYING = 'verifying';
    public const STATUS_READY = 'ready';
    public const STATUS_GENERATING = 'generating';
    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'user_id',
        'business_name',
        'slug',
        'city',
        'category',
        'tagline',
        'description',
        'address',
        'phone',
        'email',
        'instagram_url',
        'facebook_url',
        'linkedin_url',
        'official_website_url',
        'google_business_url',
        'status',
        'template',
        'is_demo',
        'published_at',
        'last_generated_at',
        'generation_version',
        'theme_config',
        'site_settings',
    ];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'published_at' => 'datetime',
            'last_generated_at' => 'datetime',
            'generation_version' => 'integer',
            'theme_config' => 'array',
            'site_settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Website $website) {
            if (empty($website->slug)) {
                $base = Str::slug($website->business_name.'-'.$website->city);
                $slug = $base ?: 'site-'.Str::random(6);
                $counter = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$counter;
                    $counter++;
                }
                $website->slug = $slug;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(WebsiteSource::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(BusinessFact::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(WebsiteSection::class)->orderBy('sort_order');
    }

    public function generationRuns(): HasMany
    {
        return $this->hasMany(GenerationRun::class)->latest();
    }

    public function webSearchResults(): HasMany
    {
        return $this->hasMany(WebSearchResult::class)->latest();
    }

    public function latestGenerationRun(): HasOne
    {
        return $this->hasOne(GenerationRun::class)->latestOfMany();
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function publicUrl(): string
    {
        return route('public.site', ['slug' => $this->slug]);
    }

    public function verifiedFactsCount(): int
    {
        return $this->facts()->where('verification_status', BusinessFact::STATUS_VERIFIED)->count();
    }

    public function attentionFactsCount(): int
    {
        return $this->facts()
            ->whereIn('verification_status', [
                BusinessFact::STATUS_UNVERIFIED,
                BusinessFact::STATUS_CONFLICTING,
                BusinessFact::STATUS_MISSING,
            ])
            ->count();
    }
}

