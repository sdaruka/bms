<?php

namespace App\Http\Controllers;

use App\Models\AiProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SuperAdminAiProviderController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'super.admin']);
    }

    /**
     * Display a listing of AI providers.
     */
    public function index(Request $request)
    {
        $query = AiProvider::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('provider_key', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $providers = $query->latest()->paginate(10)->withQueryString();

        return view('super_admin.ai_providers.index', compact('providers'));
    }

    /**
     * Show the form for creating a new AI provider.
     */
    public function create()
    {
        return view('super_admin.ai_providers.create');
    }

    /**
     * Store a newly created AI provider.
     */
    public function store(Request $request)
    {
        if (is_string($request->input('default_models'))) { $request->merge(['default_models' => array_values(array_filter(array_map('trim', explode(',', $request->input('default_models')))))]); }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'provider_key' => 'required|string|max:100|unique:ai_providers,provider_key',
            'base_url' => 'nullable|url|max:500',
            'api_key' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'default_models' => 'nullable|array',
            'default_models.*' => 'string|max:255',
        ]);

        AiProvider::create($data);

        return redirect()->route('super_admin.ai_providers.index')
            ->with('success', 'AI provider created successfully.');
    }

    /**
     * Show the form for editing the specified AI provider.
     */
    public function edit(AiProvider $aiProvider)
    {
        return view('super_admin.ai_providers.edit', compact('aiProvider'));
    }

    /**
     * Update the specified AI provider.
     */
    public function update(Request $request, AiProvider $aiProvider)
    {
        if (is_string($request->input('default_models'))) { $request->merge(['default_models' => array_values(array_filter(array_map('trim', explode(',', $request->input('default_models')))))]); }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'provider_key' => 'required|string|max:100|unique:ai_providers,provider_key,' . $aiProvider->id,
            'base_url' => 'nullable|url|max:500',
            'api_key' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'default_models' => 'nullable|array',
            'default_models.*' => 'string|max:255',
        ]);

        // Only update API key if provided and not a masked placeholder
        if (!empty($data['api_key']) && !$this->isMaskedApiKeyInput($data['api_key'])) {
            $aiProvider->api_key = $data['api_key'];
        }

        unset($data['api_key']);

        $aiProvider->update($data);

        return redirect()->route('super_admin.ai_providers.index')
            ->with('success', 'AI provider updated successfully.');
    }

    /**
     * Remove the specified AI provider.
     */
    public function destroy(AiProvider $aiProvider)
    {
        $aiProvider->delete();

        return redirect()->route('super_admin.ai_providers.index')
            ->with('success', 'AI provider deleted successfully.');
    }

    /**
     * Toggle the active status of an AI provider.
     */
    public function toggleStatus(AiProvider $aiProvider)
    {
        $aiProvider->update(['is_active' => !$aiProvider->is_active]);

        return redirect()->back()->with('success', 'AI provider status updated.');
    }

    /**
     * Fetch available models from the AI provider's API.
     *
     * Supports OpenAI (/v1/models), Google Gemini (/v1beta/models), and NVIDIA NIM.
     */
    public function fetchModels(Request $request)
    {
        $validated = $request->validate([
            'provider_key' => 'required|string|max:100',
            'base_url' => 'nullable|url|max:500',
            'api_key' => 'nullable|string|max:1000',
        ]);

        $providerKey = strtolower($validated['provider_key']);
        $baseUrl = rtrim($validated['base_url'] ?? '', '/');
        $apiKey = $validated['api_key'] ?? null;

        // Fall back to stored key if input is empty or masked
        if (empty($apiKey) || $this->isMaskedApiKeyInput($apiKey)) {
            $stored = AiProvider::where('provider_key', $providerKey)->value('api_key');
            if ($stored) {
                $apiKey = $stored;
            }
        }

        try {
            $models = match (true) {
                str_contains($providerKey, 'openai') => $this->fetchOpenAIModels($baseUrl, $apiKey),
                str_contains($providerKey, 'gemini') || str_contains($providerKey, 'google') => $this->fetchGeminiModels($baseUrl, $apiKey),
                str_contains($providerKey, 'nvidia') || str_contains($providerKey, 'nvapi') => $this->fetchNvidiaModels($baseUrl, $apiKey),
                default => throw new \RuntimeException("Fetching models is not supported for provider: {$providerKey}"),
            };

            return response()->json([
                'success' => true,
                'models' => $models,
            ]);
        } catch (\Throwable $e) {
            Log::error('[SuperAdminAiProviderController] Fetch models failed', [
                'provider_key' => $providerKey,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Fetch available models from OpenAI.
     */
    protected function fetchOpenAIModels(string $baseUrl, ?string $apiKey): array
    {
        $endpoint = $baseUrl ? preg_replace('~/(?:chat/completions|completions|responses|models)/?$~', '', $baseUrl) . '/models' : 'https://api.openai.com/v1/models';

        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->get($endpoint);

        if (!$response->successful()) {
            throw new \RuntimeException('OpenAI API error: ' . $response->body());
        }

        $data = $response->json();

        return array_map(fn($model) => $model['id'] ?? null, $data['data'] ?? []);
    }

    /**
     * Fetch available models from Google Gemini.
     */
    protected function fetchGeminiModels(string $baseUrl, ?string $apiKey): array
    {
        $endpoint = $baseUrl ? preg_replace('~/models(?:/[^/?]+)?/?$~', '', $baseUrl) . '/models' : 'https://generativelanguage.googleapis.com/v1beta/models';

        $response = Http::timeout(30)
            ->withHeaders([
                'Content-Type' => 'application/json',
            ])
            ->get($endpoint, ['key' => $apiKey]);

        if (!$response->successful()) {
            throw new \RuntimeException('Gemini API error: ' . $response->body());
        }

        $data = $response->json();

        return array_map(fn($model) => isset($model['name']) ? preg_replace('~^models/~', '', $model['name']) : null, $data['models'] ?? []);
    }

    /**
     * Fetch available models from NVIDIA NIM.
     */
    protected function fetchNvidiaModels(string $baseUrl, ?string $apiKey): array
    {
        if (!$baseUrl) {
            throw new \RuntimeException('NVIDIA base URL is required to fetch models.');
        }

        $endpoint = preg_replace('~/(?:chat/completions|completions|responses|models)$~', '', rtrim($baseUrl, '/')) . '/models';

        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->get($endpoint);

        if (!$response->successful()) {
            throw new \RuntimeException('NVIDIA API error: ' . $response->body());
        }

        $data = $response->json();

        return array_map(fn($model) => $model['id'] ?? $model['name'] ?? null, $data['data'] ?? $data['models'] ?? []);
    }

    private function isMaskedApiKeyInput(?string $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return false;
        }

        if ($trimmed === '********') {
            return true;
        }

        return str_contains($trimmed, '*');
    }
}
