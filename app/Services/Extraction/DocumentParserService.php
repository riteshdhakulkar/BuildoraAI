<?php

namespace App\Services\Extraction;

use App\Models\WebsiteSource;
use App\Services\AI\GeminiService;
use DOMDocument;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Throwable;
use ZipArchive;

class DocumentParserService
{
    public const MAX_PARSE_BYTES = 26214400; // 25 MB safety cap

    public function __construct(
        protected GeminiService $gemini,
        protected ?SocialAndLinkCollectorService $linkCollector = null,
    ) {}

    public function extract(WebsiteSource $source): WebsiteSource
    {
        if ($source->file_path) {
            return $this->extractFromFile($source);
        }

        if ($source->url) {
            $collector = $this->linkCollector ?? app(SocialAndLinkCollectorService::class);

            return $collector->collect($source);
        }

        return $source;
    }

    protected function extractFromFile(WebsiteSource $source): WebsiteSource
    {
        $diskName = $source->storage_disk ?: 'public';
        $disk = Storage::disk($diskName);

        if (! $disk->exists($source->file_path)) {
            $source->update([
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'Uploaded file could not be found in private storage.',
                'error_message' => 'Missing file on storage disk.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $fullPath = $disk->path($source->file_path);
        $fileSize = @filesize($fullPath);

        if ($fileSize === false || $fileSize === 0) {
            $source->update([
                'extracted_text' => null,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'Uploaded file is empty (0 bytes).',
                'error_message' => 'Empty file cannot be parsed.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        if ($fileSize > self::MAX_PARSE_BYTES) {
            $source->update([
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'File exceeds safe 25 MB processing limit.',
                'error_message' => 'File size exceeds safe extraction limit.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $hash = hash_file('sha256', $fullPath) ?: null;

        // Prevent duplicate processing when the exact same content was already parsed for this website.
        if ($hash) {
            $duplicate = WebsiteSource::query()
                ->where('website_id', $source->website_id)
                ->where('id', '!=', $source->id)
                ->where('content_hash', $hash)
                ->where('extraction_status', WebsiteSource::STATUS_EXTRACTED)
                ->first();

            if ($duplicate) {
                $source->update([
                    'content_hash' => $hash,
                    'extracted_text' => $duplicate->extracted_text,
                    'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
                    'extraction_notes' => 'Duplicate file content detected; reused verified extraction from "'.($duplicate->original_filename ?? $duplicate->label).'".',
                    'metadata' => array_merge($duplicate->metadata ?? [], ['deduplicated_from_id' => $duplicate->id]),
                    'extracted_at' => now(),
                ]);

                return $source->fresh();
            }
        }

        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

        try {
            if ($extension === 'pdf') {
                return $this->parsePdf($source, $fullPath, $hash);
            }

            if ($extension === 'docx') {
                return $this->parseDocx($source, $fullPath, $hash);
            }

            if ($extension === 'csv') {
                return $this->parseCsv($source, $fullPath, $hash);
            }

            if ($extension === 'json') {
                return $this->parseJsonFile($source, $fullPath, $hash);
            }

            if (in_array($extension, ['txt', 'md'], true)) {
                return $this->parsePlainText($source, $fullPath, $hash, $extension);
            }

            if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return $this->parseImage($source, $fullPath, $hash, $extension);
            }

            $source->update([
                'content_hash' => $hash,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => "Unsupported file format (.{$extension}). Supported: PDF, TXT, DOCX, CSV, MD, JSON, JPG, JPEG, PNG, WEBP.",
                'error_message' => "Unsupported file extension: .{$extension}",
                'extracted_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Document extraction failed', [
                'source_id' => $source->id,
                'extension' => $extension,
                'message' => $e->getMessage(),
            ]);

            $source->update([
                'content_hash' => $hash,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'File could not be parsed cleanly. It may be corrupted or encrypted.',
                'error_message' => $e->getMessage(),
                'extracted_at' => now(),
            ]);
        }

        return $source->fresh();
    }

    protected function parsePdf(WebsiteSource $source, string $fullPath, ?string $hash): WebsiteSource
    {
        $parser = new Parser();
        $pdf = $parser->parseFile($fullPath);
        $text = trim($this->normalizeText($pdf->getText()));

        if ($text === '') {
            $source->update([
                'content_hash' => $hash,
                'extracted_text' => null,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'PDF contains no selectable text (it may be scanned or empty). Please upload clear images or enter details manually.',
                'error_message' => 'Empty or image-only PDF.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $source->update([
            'content_hash' => $hash,
            'extracted_text' => $text,
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
            'extraction_notes' => 'Text extracted from PDF document.',
            'error_message' => null,
            'metadata' => ['character_count' => mb_strlen($text)],
            'extracted_at' => now(),
        ]);

        return $source->fresh();
    }

    protected function parseDocx(WebsiteSource $source, string $fullPath, ?string $hash): WebsiteSource
    {
        if (! class_exists(ZipArchive::class)) {
            $source->update([
                'content_hash' => $hash,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'PHP ZipArchive extension is unavailable to open DOCX files.',
                'error_message' => 'Missing ZipArchive extension.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $zip = new ZipArchive();
        if ($zip->open($fullPath) !== true) {
            $source->update([
                'content_hash' => $hash,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'DOCX archive appears corrupted or invalid.',
                'error_message' => 'Invalid ZIP container in DOCX file.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! is_string($xml) || trim($xml) === '') {
            $source->update([
                'content_hash' => $hash,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'DOCX file is missing readable document content.',
                'error_message' => 'Missing or empty word/document.xml.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            $source->update([
                'content_hash' => $hash,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'DOCX XML content is malformed or corrupted.',
                'error_message' => 'Malformed DOCX XML.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $paragraphs = [];
        foreach ($dom->getElementsByTagName('p') as $paragraph) {
            $chunks = [];
            foreach ($paragraph->getElementsByTagName('t') as $textNode) {
                $chunks[] = $textNode->textContent;
            }
            $line = trim(implode('', $chunks));
            if ($line !== '') {
                $paragraphs[] = $line;
            }
        }

        $text = trim($this->normalizeText(implode("\n", $paragraphs)));

        if ($text === '') {
            $source->update([
                'content_hash' => $hash,
                'extracted_text' => null,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'DOCX document contained no readable text.',
                'error_message' => 'Empty DOCX text body.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $source->update([
            'content_hash' => $hash,
            'extracted_text' => $text,
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
            'extraction_notes' => 'Text extracted from DOCX document.',
            'error_message' => null,
            'metadata' => ['paragraph_count' => count($paragraphs)],
            'extracted_at' => now(),
        ]);

        return $source->fresh();
    }

    protected function parseCsv(WebsiteSource $source, string $fullPath, ?string $hash): WebsiteSource
    {
        $handle = fopen($fullPath, 'rb');
        if (! $handle) {
            throw new \RuntimeException('Unable to open CSV file.');
        }

        $rows = [];
        $headers = null;
        while (($row = fgetcsv($handle)) !== false) {
            $cleaned = array_map(fn ($v) => trim((string) $v), $row);
            if (implode('', $cleaned) === '') {
                continue;
            }

            if ($headers === null) {
                $headers = $cleaned;
                continue;
            }

            $pairs = [];
            foreach ($cleaned as $idx => $val) {
                if ($val === '') {
                    continue;
                }
                $col = $headers[$idx] ?? ('Column '.($idx + 1));
                $pairs[] = "{$col}: {$val}";
            }

            if (! empty($pairs)) {
                $rows[] = implode(' | ', $pairs);
            }
        }
        fclose($handle);

        $text = trim($this->normalizeText(implode("\n", $rows)));
        if ($text === '' && is_array($headers)) {
            $text = implode(' | ', $headers);
        }

        if ($text === '') {
            $source->update([
                'content_hash' => $hash,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'CSV file contained no data rows.',
                'error_message' => 'Empty CSV file.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $source->update([
            'content_hash' => $hash,
            'extracted_text' => $text,
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
            'extraction_notes' => 'Structured rows extracted from CSV price list.',
            'error_message' => null,
            'metadata' => ['headers' => $headers ?? [], 'row_count' => count($rows)],
            'extracted_at' => now(),
        ]);

        return $source->fresh();
    }

    protected function parseJsonFile(WebsiteSource $source, string $fullPath, ?string $hash): WebsiteSource
    {
        $raw = (string) file_get_contents($fullPath);
        $decoded = json_decode($raw, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded) || empty($decoded)) {
            $source->update([
                'content_hash' => $hash,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'JSON file is invalid or empty.',
                'error_message' => 'JSON parse error: '.json_last_error_msg(),
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $source->update([
            'content_hash' => $hash,
            'extracted_text' => $pretty ?: $raw,
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
            'extraction_notes' => 'Structured JSON data parsed cleanly.',
            'error_message' => null,
            'extracted_at' => now(),
        ]);

        return $source->fresh();
    }

    protected function parsePlainText(WebsiteSource $source, string $fullPath, ?string $hash, string $extension): WebsiteSource
    {
        $text = trim($this->normalizeText((string) file_get_contents($fullPath)));

        if ($text === '') {
            $source->update([
                'content_hash' => $hash,
                'extracted_text' => null,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => strtoupper($extension).' file contained no readable text.',
                'error_message' => 'Empty text file.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $source->update([
            'content_hash' => $hash,
            'extracted_text' => $text,
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
            'extraction_notes' => strtoupper($extension).' document text extracted.',
            'error_message' => null,
            'metadata' => ['character_count' => mb_strlen($text)],
            'extracted_at' => now(),
        ]);

        return $source->fresh();
    }

    protected function parseImage(WebsiteSource $source, string $fullPath, ?string $hash, string $extension): WebsiteSource
    {
        $dimensions = @getimagesize($fullPath);
        if ($dimensions === false) {
            $source->update([
                'content_hash' => $hash,
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'Uploaded image file is corrupted or not a valid '.strtoupper($extension).' image.',
                'error_message' => 'Invalid image header.',
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $metadata = [
            'width' => $dimensions[0],
            'height' => $dimensions[1],
            'mime' => $dimensions['mime'] ?? $source->mime_type,
        ];

        $visionText = null;
        $notes = "Verified business photo ({$dimensions[0]}x{$dimensions[1]}px).";

        if ($this->gemini->isConfigured()) {
            $imageBytes = (string) file_get_contents($fullPath);
            if (strlen($imageBytes) <= 4 * 1024 * 1024) {
                try {
                    $visionSystem = <<<'PROMPT'
You inspect business photos for Buildora AI.
GOLDEN RULE: NEVER INVENT OR GUESS FACTS.
Describe only clearly visible business scenes, interior/exterior context, or products shown.
ONLY list text/phone/prices/hours in "legible_text" if they are unambiguously and clearly readable in the image. Do not guess blurry text.
Return JSON: {"scene_description": string, "legible_text": string|null}
PROMPT;

                    $result = $this->gemini->generateVisionJson(
                        $visionSystem,
                        'Describe what is visibly shown in this business photo.',
                        $imageBytes,
                        $metadata['mime'] ?? 'image/jpeg'
                    );

                    $desc = trim((string) ($result['scene_description'] ?? ''));
                    $legible = trim((string) ($result['legible_text'] ?? ''));

                    $parts = [];
                    if ($desc !== '') {
                        $parts[] = 'Visual description: '.$desc;
                        $metadata['vision_description'] = $desc;
                    }
                    if ($legible !== '') {
                        $parts[] = 'Clearly legible text in photo: '.$legible;
                        $metadata['legible_text'] = $legible;
                    }

                    if (! empty($parts)) {
                        $visionText = implode("\n", $parts);
                        $notes = "Business photo ({$dimensions[0]}x{$dimensions[1]}px) analyzed via Gemini Vision.";
                    }
                } catch (Throwable $e) {
                    Log::info('Gemini Vision skipped for image', [
                        'source_id' => $source->id,
                        'reason' => $e->getMessage(),
                    ]);
                    $notes .= ' Vision analysis unavailable: '.$e->getMessage();
                }
            }
        }

        $source->update([
            'content_hash' => $hash,
            'extracted_text' => $visionText,
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
            'extraction_notes' => $notes,
            'error_message' => null,
            'metadata' => $metadata,
            'extracted_at' => now(),
        ]);

        return $source->fresh();
    }

    protected function normalizeText(string $text): string
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'auto');
        }

        return preg_replace("/\r\n|\r/", "\n", $text) ?? $text;
    }
}
