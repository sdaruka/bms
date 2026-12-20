<?php

namespace App\Services;

use App\Models\AiModelTest;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MlModelService
{
    /**
     * Available ML models that can be tested.
     *
     * @return array<string, array>
     */
    public static function availableModels(): array
    {
        return [
            'nvidia-pose-estimation' => [
                'name' => 'NVIDIA Pose Estimation',
                'provider' => 'nvidia-nim',
                'description' => 'Human pose keypoint detection for body measurements',
                'endpoint' => env('NVIDIA_NIM_POSE_ENDPOINT', ''),
                'api_key' => env('NVIDIA_NIM_API_KEY', ''),
                'input_params' => [
                    'confidence_threshold' => ['type' => 'number', 'default' => 0.5, 'min' => 0, 'max' => 1],
                ],
            ],
            'mediapipe-holistic' => [
                'name' => 'MediaPipe Holistic',
                'provider' => 'self-hosted',
                'description' => 'Face, hand, and pose landmarks detection',
                'endpoint' => env('MEDIAPIPE_ENDPOINT', ''),
                'api_key' => env('MEDIAPIPE_API_KEY', ''),
                'input_params' => [
                    'min_detection_confidence' => ['type' => 'number', 'default' => 0.5, 'min' => 0, 'max' => 1],
                ],
            ],
            'yolov8-pose' => [
                'name' => 'YOLOv8-Pose',
                'provider' => 'self-hosted',
                'description' => 'Fast and accurate pose estimation',
                'endpoint' => env('YOLOV8_POSE_ENDPOINT', ''),
                'api_key' => env('YOLOV8_POSE_API_KEY', ''),
                'input_params' => [
                    'confidence_threshold' => ['type' => 'number', 'default' => 0.5, 'min' => 0, 'max' => 1],
                ],
            ],
            'mock-pose-model' => [
                'name' => 'Mock Pose Model (Test)',
                'provider' => 'mock',
                'description' => 'Local mock model for testing without external API',
                'endpoint' => null,
                'api_key' => null,
                'input_params' => [
                    'confidence_threshold' => ['type' => 'number', 'default' => 0.5, 'min' => 0, 'max' => 1],
                ],
            ],
        ];
    }

    /**
     * Get a single model config by name.
     */
    public static function getModel(string $modelName): ?array
    {
        $models = self::availableModels();

        return $models[$modelName] ?? null;
    }

    /**
     * Store an uploaded image and return path/url.
     */
    public function storeImage($image, User $user): array
    {
        $filename = time() . '_' . Str::random(8) . '.' . $image->getClientOriginalExtension();
        $folder = "ai_ml_tests/user_{$user->id}";
        $path = $image->storeAs($folder, $filename, 'public');

        return [
            'path' => $path,
            'url' => Storage::url($path),
        ];
    }

    /**
     * Run a model test on an image and persist the result.
     */
    public function runTest(User $user, string $modelName, array $inputParameters = []): AiModelTest
    {
        $model = self::getModel($modelName);

        if (!$model) {
            throw new \InvalidArgumentException("Unknown model: {$modelName}");
        }

        $test = AiModelTest::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'model_name' => $modelName,
            'model_provider' => $model['provider'],
            'status' => 'pending',
            'input_parameters' => $inputParameters,
        ]);

        try {
            $startTime = microtime(true);

            $result = $this->invokeModel($model, $test, $inputParameters);

            $processingTimeMs = (int) round((microtime(true) - $startTime) * 1000);

            $test->update([
                'raw_response' => $result['raw_response'] ?? null,
                'extracted_data' => $result['extracted_data'] ?? null,
                'confidence_score' => $result['confidence_score'] ?? null,
                'status' => 'completed',
                'processing_time_ms' => $processingTimeMs,
                'error_message' => null,
            ]);

            Log::info('[MlModelService] Model test completed', [
                'test_id' => $test->id,
                'model_name' => $modelName,
                'processing_time_ms' => $processingTimeMs,
            ]);
        } catch (\Throwable $e) {
            $test->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('[MlModelService] Model test failed', [
                'test_id' => $test->id,
                'model_name' => $modelName,
                'error' => $e->getMessage(),
            ]);
        }

        return $test->fresh();
    }

    /**
     * Invoke the appropriate model provider.
     */
    protected function invokeModel(array $model, AiModelTest $test, array $inputParameters): array
    {
        $provider = $model['provider'];

        return match ($provider) {
            'mock' => $this->runMockModel($test, $inputParameters),
            'nvidia-nim' => $this->runNvidiaNimModel($model, $test, $inputParameters),
            'self-hosted' => $this->runSelfHostedModel($model, $test, $inputParameters),
            default => throw new \RuntimeException("Unsupported model provider: {$provider}"),
        };
    }

    /**
     * Run a mock model that returns deterministic fake pose data for testing.
     */
    protected function runMockModel(AiModelTest $test, array $inputParameters): array
    {
        // Simulate processing delay
        usleep(300000); // 300ms

        $confidenceThreshold = (float) ($inputParameters['confidence_threshold'] ?? 0.5);

        $keypoints = [
            'nose' => ['x' => 0.5, 'y' => 0.15, 'confidence' => 0.98],
            'left_shoulder' => ['x' => 0.42, 'y' => 0.30, 'confidence' => 0.95],
            'right_shoulder' => ['x' => 0.58, 'y' => 0.30, 'confidence' => 0.95],
            'left_elbow' => ['x' => 0.35, 'y' => 0.50, 'confidence' => 0.90],
            'right_elbow' => ['x' => 0.65, 'y' => 0.50, 'confidence' => 0.90],
            'left_wrist' => ['x' => 0.30, 'y' => 0.68, 'confidence' => 0.88],
            'right_wrist' => ['x' => 0.70, 'y' => 0.68, 'confidence' => 0.88],
            'left_hip' => ['x' => 0.45, 'y' => 0.62, 'confidence' => 0.93],
            'right_hip' => ['x' => 0.55, 'y' => 0.62, 'confidence' => 0.93],
            'left_knee' => ['x' => 0.42, 'y' => 0.82, 'confidence' => 0.90],
            'right_knee' => ['x' => 0.58, 'y' => 0.82, 'confidence' => 0.90],
            'left_ankle' => ['x' => 0.40, 'y' => 0.98, 'confidence' => 0.85],
            'right_ankle' => ['x' => 0.60, 'y' => 0.98, 'confidence' => 0.85],
        ];

        $extractedData = [
            'keypoints' => $keypoints,
            'measurements_cm' => [
                'shoulder_width' => 42.5,
                'chest' => 92.0,
                'waist' => 80.0,
                'hip' => 96.0,
                'sleeve_length' => 60.0,
                'inseam' => 78.0,
                'height_estimate' => 172.0,
            ],
            'confidence_threshold_used' => $confidenceThreshold,
            'keypoints_detected' => count($keypoints),
        ];

        return [
            'raw_response' => [
                'model' => 'mock-pose-model',
                'keypoints' => $keypoints,
                'inference_time_ms' => 280,
            ],
            'extracted_data' => $extractedData,
            'confidence_score' => 0.92,
        ];
    }

    /**
     * Run NVIDIA NIM model via REST API.
     */
    protected function runNvidiaNimModel(array $model, AiModelTest $test, array $inputParameters): array
    {
        $endpoint = $model['endpoint'];
        $apiKey = $model['api_key'];

        if (!$endpoint) {
            throw new \RuntimeException('NVIDIA NIM endpoint not configured. Set NVIDIA_NIM_POSE_ENDPOINT in .env');
        }

        $response = Http::timeout(60)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post($endpoint, [
                'image' => $test->image_url,
                'input_parameters' => $inputParameters,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException('NVIDIA NIM API error: ' . $response->body());
        }

        $data = $response->json();

        return [
            'raw_response' => $data,
            'extracted_data' => $this->parseNvidiaResponse($data),
            'confidence_score' => $data['confidence_score'] ?? null,
        ];
    }

    /**
     * Run a self-hosted model via REST API.
     */
    protected function runSelfHostedModel(array $model, AiModelTest $test, array $inputParameters): array
    {
        $endpoint = $model['endpoint'];
        $apiKey = $model['api_key'];

        if (!$endpoint) {
            throw new \RuntimeException("Self-hosted endpoint not configured for {$model['name']}");
        }

        $headers = ['Content-Type' => 'application/json'];
        if ($apiKey) {
            $headers['Authorization'] = 'Bearer ' . $apiKey;
        }

        $response = Http::timeout(60)
            ->withHeaders($headers)
            ->post($endpoint, [
                'image' => $test->image_url,
                'input_parameters' => $inputParameters,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Self-hosted model API error: ' . $response->body());
        }

        $data = $response->json();

        return [
            'raw_response' => $data,
            'extracted_data' => $data['extracted_data'] ?? $data,
            'confidence_score' => $data['confidence_score'] ?? null,
        ];
    }

    /**
     * Parse NVIDIA NIM response into extracted measurements.
     */
    protected function parseNvidiaResponse(array $data): array
    {
        $keypoints = $data['keypoints'] ?? [];

        return [
            'keypoints' => $keypoints,
            'measurements_cm' => [
                'shoulder_width' => $data['shoulder_width_cm'] ?? null,
                'chest' => $data['chest_cm'] ?? null,
                'waist' => $data['waist_cm'] ?? null,
                'hip' => $data['hip_cm'] ?? null,
                'sleeve_length' => $data['sleeve_length_cm'] ?? null,
                'inseam' => $data['inseam_cm'] ?? null,
                'height_estimate' => $data['height_cm'] ?? null,
            ],
            'keypoints_detected' => is_array($keypoints) ? count($keypoints) : 0,
        ];
    }

    /**
     * Delete the image associated with a test.
     */
    public function deleteImage(string $imagePath): void
    {
        if ($imagePath && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }
    }
}
