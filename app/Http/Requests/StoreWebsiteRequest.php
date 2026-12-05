<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
            'documents.*.uploaded' => 'A document could not be uploaded. Check that it is under your PHP server upload limit (currently ' . ini_get('upload_max_filesize') . ').',
            'price_lists.*.mimes' => 'Price lists must be PDF, TXT, DOCX, CSV, MD, or JSON files.',
            'price_lists.*.max' => 'Each price list file must not exceed 10 MB.',
            'price_lists.*.uploaded' => 'A price list file could not be uploaded. Check that it is under your PHP server upload limit (currently ' . ini_get('upload_max_filesize') . ').',
            'photos.*.mimes' => 'Business photos must be JPG, JPEG, PNG, or WEBP images.',
            'photos.*.max' => 'Each business photo must not exceed 5 MB.',
            'photos.*.uploaded' => 'A photo could not be uploaded. Check that it is under your PHP server upload limit (currently ' . ini_get('upload_max_filesize') . ').',
        ];
    }
}
