<?php

namespace App\Services;

use App\Models\AiProvider;
use App\Models\AiMeasurementAnalysis;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AiProviderService
{
    /**
     * Store uploaded images (max 4) and return paths/urls.
     */
    public function storeImages(array $images, User $user): array
    {
        if (count($images) > 4) {
            throw new \InvalidArgumentException('Maximum 4 images allowed.');
        }

        $folder = "ai_measurements/user_{$user->id}";
        $paths = [];
        $urls = [];

        foreach ($images as $image) {
            if (!$image instanceof UploadedFile) {
                continue;
            }

            $filename = time() . '_' . Str::random(8) . '.' . $image->getClientOriginalExtension();
            $path = $image->storeAs($folder, $filename, 'public');

            if (!$path) {
                $this->deleteImages($paths);
                throw new \RuntimeException('Could not store measurement image.');
            }
            $paths[] = $path;
            $urls[] = Storage::disk('public')->url($path);
        }

        return [
            'paths' => $paths,
            'urls' => $urls,
        ];
    }

    /**
     * Run AI measurement analysis on uploaded images.
     */
    public function analyzeMeasurements(User $user, AiProvider $provider, string $modelName, array $imagePaths, array $inputParameters = []): AiMeasurementAnalysis
    {
        $analysis = AiMeasurementAnalysis::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'ai_provider_id' => $provider->id,
            'model_name' => $modelName,
            'image_paths' => $imagePaths,
            'image_urls' => array_map(fn($p) => Storage::disk('public')->url($p), $imagePaths),
            'status' => 'pending',
            'input_parameters' => $inputParameters,
        ]);

        try {
            $startTime = microtime(true);

            $result = $this->invokeProvider($provider, $modelName, $imagePaths, $inputParameters);

            $processingTimeMs = (int) round((microtime(true) - $startTime) * 1000);

            $analysis->update([
                'raw_response' => $result['raw_response'] ?? null,
                'extracted_measurements' => $result['extracted_measurements'] ?? null,
                'confidence_score' => $result['confidence_score'] ?? null,
                'status' => 'completed',
                'error_message' => null,
            ]);

            Log::info('[AiProviderService] Measurement analysis completed', [
                'analysis_id' => $analysis->id,
                'provider' => $provider->name,
                'model' => $modelName,
                'processing_time_ms' => $processingTimeMs,
            ]);
        } catch (\Throwable $e) {
            $analysis->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('[AiProviderService] Measurement analysis failed', [
                'analysis_id' => $analysis->id,
                'provider' => $provider->name,
                'error' => $e->getMessage(),
            ]);
        }

        return $analysis->fresh();
    }

    /**
     * Invoke the appropriate AI provider.
     */
    protected function invokeProvider(AiProvider $provider, string $modelName, array $imagePaths, array $inputParameters): array
    {
        $providerKey = strtolower(trim((string) $provider->provider_key));

        return match ($providerKey) {
            'openai' => $this->runOpenAI($provider, $modelName, $imagePaths, $inputParameters),
            'gemini' => $this->runGemini($provider, $modelName, $imagePaths, $inputParameters),
            'nvidia' => $this->runNvidia($provider, $modelName, $imagePaths, $inputParameters),
            'mock' => $this->runMockModel($imagePaths, $inputParameters),
            default => throw new \RuntimeException("Unsupported AI provider: {$providerKey}"),
        };
    }

    /**
     * Run OpenAI vision model for measurement analysis.
     */
    protected function runOpenAI(AiProvider $provider, string $modelName, array $imagePaths, array $inputParameters): array
    {
        $endpoint = $provider->base_url ?? 'https://api.openai.com/v1/chat/completions';
        $apiKey = $provider->api_key;

        if (!$apiKey) {
            throw new \RuntimeException('OpenAI API key not configured.');
        }

        $imageContents = $this->imageParts($imagePaths);

        $response = Http::timeout(60)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post($endpoint, [
                'model' => $modelName,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => array_merge([
                            [
                                'type' => 'text',
                                'text' => 'Return JSON only with measurements_cm (shoulder_width, chest, waist, hip, sleeve_length, inseam in cm), confidence_score (0 to 1), and keypoints. Use null when scale or evidence is insufficient. Never invent measurements.',
                            ],
                            ...$imageContents,
                        ]),
                    ],
                ],
                'max_tokens' => 1000,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException('OpenAI API error (HTTP ' . $response->status() . ').');
        }

        return $this->measurementResult($response->json(), 'choices.0.message.content', $inputParameters);
    }

    /**
     * Run Google Gemini vision model.
     */
    protected function runGemini(AiProvider $provider, string $modelName, array $imagePaths, array $inputParameters): array
    {
        $endpoint = $provider->base_url ?? 'https://generativelanguage.googleapis.com/v1beta/models/' . $modelName . ':generateContent';
        $apiKey = $provider->api_key;

        if (!$apiKey) {
            throw new \RuntimeException('Gemini API key not configured.');
        }

        $imageParts = $this->imageParts($imagePaths, true);

        $response = Http::timeout(60)
            ->withHeaders([
                'Content-Type' => 'application/json',
            ])
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post($endpoint, [
                'contents' => [
                    [
                        'parts' => array_merge([
                            [
                                'text' => 'Return JSON only with measurements_cm (shoulder_width, chest, waist, hip, sleeve_length, inseam in cm), confidence_score (0 to 1), and keypoints. Use null when scale or evidence is insufficient. Never invent measurements.',
                            ],
                        ], $imageParts),
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.3,
                    'maxOutputTokens' => 1000,
                ],
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Gemini API error (HTTP ' . $response->status() . ').');
        }

        return $this->measurementResult($response->json(), 'candidates.0.content.parts.0.text', $inputParameters);
    }

    /**
     * Run NVIDIA NIM model.
     */
    protected function runNvidia(AiProvider $provider, string $modelName, array $imagePaths, array $inputParameters): array
    {
        $endpoint = $provider->base_url;
        $apiKey = $provider->api_key;

        if (!$endpoint || !$apiKey) {
            throw new \RuntimeException('NVIDIA endpoint or API key not configured.');
        }

        $content = [
            ['type' => 'text', 'text' => 'Analyze these body images. Return JSON only with measurements_cm, confidence_score and keypoints.'
            . ' measurements_cm: shoulder_width, chest, waist, hip, sleeve_length, inseam, height_estimate, in centimeters. Use null for unreliable estimates; confidence_score is 0 to 1 or null. Input parameters: ' . json_encode($inputParameters)],
        ];
        $content = array_merge($content, $this->imageParts($imagePaths));

        $response = Http::connectTimeout(10)->timeout(90)->withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->post($endpoint, [
            'model' => $modelName,
            'messages' => [['role' => 'user', 'content' => $content]],
            'max_tokens' => 2048,
            'stream' => false,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('NVIDIA API error (HTTP ' . $response->status() . ').');
        }

        return $this->measurementResult($response->json(), 'choices.0.message.content', $inputParameters);
    }
    /**
     * Run mock model for testing.
     */
    protected function runMockModel(array $imagePaths, array $inputParameters): array
    {
        usleep(300000); // 300ms

        return [
            'raw_response' => [
                'model' => 'mock-measurement-model',
                'images_count' => count($imagePaths),
            ],
            'extracted_measurements' => [
                'measurements_cm' => [
                    'shoulder_width' => 42.5,
                    'chest' => 92.0,
                    'waist' => 80.0,
                    'hip' => 96.0,
                    'sleeve_length' => 60.0,
                    'inseam' => 78.0,
                    'height_estimate' => 172.0,
                ],
                'keypoints_detected' => 12,
                'confidence_threshold_used' => $inputParameters['confidence_threshold'] ?? 0.5,
            ],
            'confidence_score' => 0.92,
        ];
    }

    private function imageParts(array $paths, bool $gemini = false): array
    {
        $disk = Storage::disk('public');
        $parts = [];
        foreach ($paths as $path) {
            $bytes = $disk->get($path);
            $mime = $bytes ? (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) : null;
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw new \RuntimeException('Missing or unsupported measurement image.');
            }
            $encoded = base64_encode($bytes);
            $parts[] = $gemini
                ? ['inlineData' => ['mimeType' => $mime, 'data' => $encoded]]
                : ['type' => 'image_url', 'image_url' => ['url' => "data:{$mime};base64,{$encoded}"]];
        }
        return $parts;
    }

    private function measurementResult($data, string $path, array $parameters): array
    {
        $message = data_get($data, $path);
        $parsed = is_string($message)
            ? json_decode(preg_replace('/^\s*```(?:json)?\s*|\s*```\s*$/i', '', $message), true)
            : null;
        $values = $parsed['measurements_cm'] ?? null;
        if (!is_array($values) || array_is_list($values)) {
            throw new \RuntimeException('Expected named measurements in centimeters.');
        }
        $usable = false;
        foreach ($values as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (!is_numeric($value) || !is_finite((float) $value) || $value <= 0) {
                throw new \RuntimeException('Invalid measurement value.');
            }
            $parsed['measurements_cm'][$key] = (float) $value;
            $usable = true;
        }
        if (!$usable) {
            throw new \RuntimeException('No usable measurements. Check the photos and scale.');
        }
        $score = $parsed['confidence_score'] ?? null;
        if ($score !== null && (!is_numeric($score) || $score < 0 || $score > 1)) {
            throw new \RuntimeException('Invalid confidence score.');
        }
        $threshold = $parameters['confidence_threshold'] ?? 0;
        if ($threshold > 0 && ($score === null || $score < $threshold)) {
            throw new \RuntimeException('Confidence missing or below the requested threshold.');
        }
        return [
            'raw_response' => $data,
            'extracted_measurements' => $parsed,
            'confidence_score' => $score === null ? null : (float) $score,
        ];
    }

    /**
     * Delete images associated with an analysis.
     */
    public function deleteImages(array $imagePaths): void
    {
        foreach ($imagePaths as $path) {
            if ($path && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
