<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

class StoreWebsiteRequest extends FormRequest
{
    public static function parseIniBytes(string|false|null $value): int
    {
        if (! is_string($value)) {
            return 0;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || (float) $trimmed <= 0) {
            return 0;
        }

        $unit = strtolower(substr($trimmed, -1));
        $number = (float) $trimmed;

        return match ($unit) {
            'g' => (int) round($number * 1024 * 1024 * 1024),
            'm' => (int) round($number * 1024 * 1024),
            'k' => (int) round($number * 1024),
            default => (int) round($number),
        };
    }

    public static function serverPostLimitBytes(): int
    {
        return self::parseIniBytes(ini_get('post_max_size'));
    }

    public static function serverFileUploadLimitBytes(): int
    {
        $uploadMax = self::parseIniBytes(ini_get('upload_max_filesize'));
        $postMax = self::serverPostLimitBytes();

        if ($uploadMax > 0 && $postMax > 0) {
            return min($uploadMax, $postMax);
        }

        return max($uploadMax, $postMax);
    }

    public static function effectiveMaxMb(int $appMaxMb): float
    {
        $serverLimitBytes = self::serverFileUploadLimitBytes();
        if ($serverLimitBytes <= 0) {
            return (float) $appMaxMb;
        }

        $serverMaxMb = round($serverLimitBytes / 1048576, 2);

        return (float) min($appMaxMb, $serverMaxMb);
    }

    protected function prepareForValidation(): void
    {
        $urlFields = [
            'instagram_url',
            'facebook_url',
            'linkedin_url',
            'official_website_url',
            'google_business_url',
        ];

        $normalized = [];
        foreach ($urlFields as $field) {
            $value = $this->input($field);
            if (! is_string($value)) {
                continue;
            }

            $trimmed = trim($value);
            if ($trimmed !== '' && ! preg_match('#^[a-z][a-z0-9+\-.]*://#i', $trimmed) && str_contains($trimmed, '.') && ! str_contains($trimmed, ' ')) {
                $normalized[$field] = 'https://' . $trimmed;
            } else {
                $normalized[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2500'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[+\d\s\-\(\)\.]{6,40}$/'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:255'],
            'facebook_url' => ['nullable', 'url:http,https', 'max:255'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:255'],
            'official_website_url' => ['nullable', 'url:http,https', 'max:255'],
            'google_business_url' => ['nullable', 'url:http,https', 'max:255'],
            'documents' => ['nullable', 'array', 'max:15'],
            'documents.*' => ['file', 'mimes:pdf,txt,docx,csv,md,json', 'max:10240'],
            'price_lists' => ['nullable', 'array', 'max:15'],
            'price_lists.*' => ['file', 'mimes:pdf,txt,docx,csv,md,json', 'max:10240'],
            'photos' => ['nullable', 'array', 'max:20'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'business_name.required' => 'Please enter your business name.',
            'city.required' => 'Please enter the city where your business operates.',
            'phone.regex' => 'Please enter a valid phone number (digits, spaces, +, -, or parentheses).',
            'instagram_url.url' => 'Instagram URL must be a valid http:// or https:// web address.',
            'facebook_url.url' => 'Facebook URL must be a valid http:// or https:// web address.',
            'linkedin_url.url' => 'LinkedIn URL must be a valid http:// or https:// web address.',
            'official_website_url.url' => 'Official website URL must be a valid http:// or https:// web address.',
            'google_business_url.url' => 'Google Business URL must be a valid http:// or https:// web address.',
            'documents.*.mimes' => 'Documents must be PDF, TXT, DOCX, CSV, MD, or JSON files.',
            'documents.*.max' => 'Each uploaded document must not exceed 10 MB.',
            'documents.*.uploaded' => $this->uploadErrorMessage('documents', 'A document'),
            'price_lists.*.mimes' => 'Price lists must be PDF, TXT, DOCX, CSV, MD, or JSON files.',
            'price_lists.*.max' => 'Each price list file must not exceed 10 MB.',
            'price_lists.*.uploaded' => $this->uploadErrorMessage('price_lists', 'A price list file'),
            'photos.*.mimes' => 'Business photos must be JPG, JPEG, PNG, or WEBP images.',
            'photos.*.max' => 'Each business photo must not exceed 5 MB.',
            'photos.*.uploaded' => $this->uploadErrorMessage('photos', 'A photo'),
        ];
    }

    protected function uploadErrorMessage(string $field, string $label): string
    {
        foreach (Arr::wrap($this->file($field)) as $file) {
            if (! $file instanceof UploadedFile || $file->isValid()) {
                continue;
            }

            return match ($file->getError()) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => $label . ' could not be uploaded because it exceeds the PHP server upload limit (currently ' . ini_get('upload_max_filesize') . ').',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => $label . ' could not be uploaded because PHP cannot write to its temp upload folder (' . sys_get_temp_dir() . '). Restart php artisan serve or configure upload_tmp_dir in php.ini.',
                UPLOAD_ERR_PARTIAL => $label . ' was only partially uploaded. Please try again.',
                default => $label . ' could not be uploaded (' . $file->getErrorMessage() . ').',
            };
        }

        return $label . ' could not be uploaded. Check that it is under your PHP server upload limit (currently ' . ini_get('upload_max_filesize') . ').';
    }
}
