<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use stdClass;

class GeminiService
{
    public const DEFAULT_MODEL = 'gemini-3.5-flash-lite';

    public function isConfigured(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    public function modelName(): string
    {
        $configured = config('services.gemini.model');

        return filled($configured) ? (string) $configured : self::DEFAULT_MODEL;
    }

    /**
     * Generate plain text output from Google Gemini.
     */
    public function generateText(string $systemInstruction, string $userPrompt): string
    {
        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $userPrompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.2,
            ],
        ];

        return trim($this->requestContentText($payload));
    }

    /**
     * Send a prompt to the Google Gemini API and decode JSON output.
     *
     * @return array<string, mixed>
     */
    public function generateJson(string $systemInstruction, string $userPrompt): array
    {
        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $userPrompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
            ],
        ];

        $rawText = $this->requestContentText($payload);

        return $this->decodeJsonText($rawText);
    }

    /**
     * Analyze an image with Gemini Vision while prohibiting inferred contact/pricing facts.
     *
     * @return array<string, mixed>
     */
    public function generateVisionJson(string $systemInstruction, string $userPrompt, string $imageBytes, string $mimeType): array
    {
        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $userPrompt],
                        [
                            'inlineData' => [
                                'mimeType' => $mimeType,
                                'data' => base64_encode($imageBytes),
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
            ],
        ];

        $rawText = $this->requestContentText($payload);

        return $this->decodeJsonText($rawText);
    }

    /**
     * Perform web search via Gemini Google Search grounding.
     *
     * @return array{summary: string, results: array<int, array<string, mixed>>}
     */
    public function searchWebWithGrounding(string $query, string $contextPrompt): array
    {
        $apiKey = $this->requireApiKey();
        $endpoint = $this->endpoint();

        $response = Http::timeout(45)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post($endpoint, [
                'systemInstruction' => [
                    'parts' => [[
                        'text' => <<<'PROMPT'
You are a strict web fact researcher for Buildora AI.
Use Google Search grounding results ONLY. NEVER invent URLs, phone numbers, addresses, or business entities.
If multiple businesses share a similar name in different cities, list each distinct candidate rather than assuming one.
Return JSON: {"summary": string, "candidates": [{"title": string, "url": string, "city_mentioned": string|null, "description": string, "extracted_facts": {"phone": string|null, "address": string|null, "hours": string|null, "services": string|null}}]}
PROMPT,
                    ]],
                ],
                'contents' => [[
                    'role' => 'user',
                    'parts' => [[
                        'text' => "Search query: {$query}\nContext: {$contextPrompt}",
                    ]],
                ]],
                'tools' => [
                    ['google_search' => new stdClass()],
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                ],
            ]);

        if ($response->failed()) {
            $rawMessage = $response->json('error.message');
            Log::warning('Gemini grounded search failed', [
                'status' => $response->status(),
                'model' => $this->modelName(),
                'error_code' => $response->json('error.status'),
            ]);
            throw new RuntimeException($this->formatApiError($response->status(), is_string($rawMessage) ? $rawMessage : null, 'web search'));
        }

        $json = $response->json();
        $rawText = (string) data_get($json, 'candidates.0.content.parts.0.text', '');
        $groundingChunks = data_get($json, 'candidates.0.groundingMetadata.groundingChunks', []);

        $decoded = $this->tryDecodeJson($rawText);
        $candidates = is_array($decoded['candidates'] ?? null) ? $decoded['candidates'] : [];

        // Merge grounded chunk URLs/titles strictly from Google Search grounding metadata so no URL is fabricated.
        $verifiedUrls = [];
        foreach ($groundingChunks as $chunk) {
            $uri = data_get($chunk, 'web.uri');
            $title = data_get($chunk, 'web.title');
            if (is_string($uri) && $uri !== '') {
                $verifiedUrls[$uri] = is_string($title) && $title !== '' ? $title : $uri;
            }
        }

        $results = [];
        foreach ($candidates as $candidate) {
            $url = (string) ($candidate['url'] ?? '');
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
                continue;
            }
            if (! empty($verifiedUrls) && ! array_key_exists($url, $verifiedUrls)) {
                continue;
            }

            $results[] = [
                'title' => (string) ($candidate['title'] ?? ($verifiedUrls[$url] ?? $url)),
                'url' => $url,
                'snippet' => (string) ($candidate['description'] ?? ''),
                'extracted_info' => [
                    'city_mentioned' => $candidate['city_mentioned'] ?? null,
                    'extracted_facts' => $candidate['extracted_facts'] ?? [],
                ],
            ];
        }

        // Include any grounding chunks that the JSON candidate block missed.
        $existingUrls = array_column($results, 'url');
        foreach ($verifiedUrls as $uri => $title) {
            if (! in_array($uri, $existingUrls, true)) {
                $results[] = [
                    'title' => $title,
                    'url' => $uri,
                    'snippet' => (string) ($decoded['summary'] ?? 'Matched via Google Search grounding.'),
                    'extracted_info' => [],
                ];
            }
        }

        return [
            'summary' => (string) ($decoded['summary'] ?? ''),
            'results' => $results,
        ];
    }

    protected function requireApiKey(): string
    {
        $apiKey = config('services.gemini.api_key');

        if (blank($apiKey)) {
            throw new RuntimeException('GEMINI_API_KEY is not configured in .env. Please add a valid Google Gemini API key.');
        }

        return (string) $apiKey;
    }

    protected function endpoint(): string
    {
        $model = $this->modelName();
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');

        return "{$baseUrl}/models/{$model}:generateContent";
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function requestContentText(array $payload): string
    {
        $apiKey = $this->requireApiKey();

        $response = Http::timeout(45)
            ->acceptJson()
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
            ])
            ->post($this->endpoint(), $payload);

        if ($response->failed()) {
            $rawMessage = $response->json('error.message');
            Log::warning('Gemini API request failed', [
                'status' => $response->status(),
                'model' => $this->modelName(),
                'error_code' => $response->json('error.status'),
            ]);
            throw new RuntimeException($this->formatApiError($response->status(), is_string($rawMessage) ? $rawMessage : null));
        }

        $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (! is_string($rawText) || trim($rawText) === '') {
            throw new RuntimeException('Gemini API returned an empty response.');
        }

        return $rawText;
    }

    protected function formatApiError(int $status, ?string $rawMessage, string $operation = 'AI request'): string
    {
        $safeDetail = $rawMessage ? str_replace((string) config('services.gemini.api_key'), '[REDACTED]', $rawMessage) : "HTTP {$status}";

        if ($status === 429) {
            return "Gemini {$operation} rate limit or quota exceeded ({$safeDetail}). Please wait and try again or check your Gemini API plan.";
        }

        if (in_array($status, [401, 403], true)) {
            return "Gemini {$operation} was rejected due to API key authentication or permissions ({$safeDetail}).";
        }

        return "Gemini {$operation} failed: {$safeDetail}";
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeJsonText(string $rawText): array
    {
        $decoded = $this->tryDecodeJson($rawText);

        if (! is_array($decoded)) {
            throw new RuntimeException('Gemini API returned invalid JSON output.');
        }

        return $decoded;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function tryDecodeJson(string $rawText): ?array
    {
        $cleaned = trim($rawText);
        if (str_starts_with($cleaned, '```')) {
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/s', '', $cleaned) ?? $cleaned;
        }

        $decoded = json_decode(trim($cleaned), true);

        return is_array($decoded) ? $decoded : null;
    }
}
