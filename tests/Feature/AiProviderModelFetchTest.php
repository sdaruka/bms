<?php

namespace Tests\Feature;

use App\Http\Controllers\SuperAdminAiProviderController;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiProviderModelFetchTest extends TestCase
{
    public function test_openai_model_endpoint(): void
    {
        Http::fake(['*' => Http::response(['data' => [['id' => 'gpt-test']]], 200)]);
        $method = new \ReflectionMethod(SuperAdminAiProviderController::class, 'fetchOpenAIModels');
        $method->setAccessible(true);
        $models = $method->invoke(new SuperAdminAiProviderController(), 'https://api.openai.com/v1/chat/completions', 'test-key');
        $this->assertSame(['gpt-test'], $models);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.openai.com/v1/models');

    }

    public function test_gemini_model_endpoint_and_names(): void
    {
        Http::fake(['*' => Http::response(['models' => [['name' => 'models/gemini-test']]], 200)]);
        $method = new \ReflectionMethod(SuperAdminAiProviderController::class, 'fetchGeminiModels');
        $method->setAccessible(true);
        $models = $method->invoke(new SuperAdminAiProviderController(), 'https://generativelanguage.googleapis.com/v1beta/models/gemini-test:generateContent', 'test-key');
        $this->assertSame(['gemini-test'], $models);
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://generativelanguage.googleapis.com/v1beta/models?'));
        
    }
}