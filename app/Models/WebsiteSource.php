<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class WebsiteSource extends Model
{
    use HasFactory;

    public const TYPE_PDF = 'pdf';
    public const TYPE_DOCX = 'docx';
    public const TYPE_TXT = 'txt';
    public const TYPE_PRICE_LIST = 'price_list';
    public const TYPE_PHOTO = 'photo';
    public const TYPE_INSTAGRAM = 'instagram';
    public const TYPE_FACEBOOK = 'facebook';
    public const TYPE_LINKEDIN = 'linkedin';
    public const TYPE_OFFICIAL_WEBSITE = 'official_website';
    public const TYPE_GOOGLE_BUSINESS = 'google_business';
    public const TYPE_WEB_SEARCH = 'web_search';

    public const STATUS_PENDING = 'pending';
    public const STATUS_EXTRACTED = 'extracted';
    public const STATUS_INACCESSIBLE = 'inaccessible';
    public const STATUS_FAILED = 'failed';
    public const STATUS_URL_PENDING = 'url_pending';

    protected $fillable = [
        'website_id',
        'uploaded_by',
        'type',
        'label',
        'original_filename',
        'url',
        'file_path',
        'storage_disk',
        'mime_type',
        'file_size',
        'content_hash',
        'extracted_text',
        'extraction_status',
        'extraction_notes',
        'error_message',
        'metadata',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'extracted_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function facts(): HasMany
    {
        return $this->hasMany(BusinessFact::class);
    }

    public function isImage(): bool
    {
        return $this->type === self::TYPE_PHOTO
            || str_starts_with((string) $this->mime_type, 'image/');
    }

    public function publicFileUrl(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        if (($this->storage_disk ?? 'public') === 'local') {
            return $this->website
                ? route('public.site.media', ['slug' => $this->website->slug, 'source' => $this->id])
                : null;
        }

        return Storage::disk($this->storage_disk ?? 'public')->url($this->file_path);
    }

    public function ownerDownloadUrl(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        return route('websites.sources.download', [
            'website' => $this->website_id,
            'source' => $this->id,
        ]);
    }
}
