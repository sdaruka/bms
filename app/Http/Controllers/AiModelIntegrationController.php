<?php

namespace App\Http\Controllers;

use App\Models\AiModelTest;
use App\Models\User;
use App\Services\MlModelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AiModelIntegrationController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware('check.auth');
    }

    /**
     * Display the AI/ML integration page with model tests.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', AiModelTest::class);

        $user = auth()->user();

        // Admins/staff see company tests; super admins see all; others see only their own
        $query = AiModelTest::query();

        if ($user->is_super_admin) {
            // Super admin sees all tests across companies — bypass tenant scope
            $query->withoutGlobalScope(\App\Models\Scopes\TenantScope::class);
        } elseif ($user->role === 'admin' || $user->role === 'staff') {
            $query->where('company_id', $user->company_id);
        } else {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('model')) {
            $query->where('model_name', $request->input('model'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $tests = $query->with('user')->latest()->paginate(10)->withQueryString();

        $models = MlModelService::availableModels();

        return view('ai_ml.index', compact('tests', 'models'));
    }

    /**
     * Show the form to upload an image and select a model to test.
     */
    public function create()
    {
        $this->authorize('create', AiModelTest::class);

        $models = MlModelService::availableModels();

        return view('ai_ml.create', compact('models'));
    }

    /**
     * Upload an image and run the selected ML model.
     */
    public function store(Request $request, MlModelService $mlService)
    {
        $this->authorize('create', AiModelTest::class);

        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'], // 10MB
            'model_name' => ['required', 'string'],
            'confidence_threshold' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ]);

        $modelName = $validated['model_name'];
        $model = MlModelService::getModel($modelName);

        if (!$model) {
            return back()->withErrors(['model_name' => 'Invalid model selected.'])->withInput();
        }

        $user = auth()->user();

        // Store the uploaded image
        $imageInfo = $mlService->storeImage($request->file('image'), $user);

        $inputParameters = [];
        if ($request->filled('confidence_threshold')) {
            $inputParameters['confidence_threshold'] = (float) $request->input('confidence_threshold');
        }

        // Run the model test (synchronous for now; can be queued later)
        $test = $mlService->runTest($user, $modelName, $inputParameters);

        // Attach image info to the test record
        $test->update([
            'image_path' => $imageInfo['path'],
            'image_url' => $imageInfo['url'],
        ]);

        Log::info('[AiModelIntegrationController] Model test initiated', [
            'test_id' => $test->id,
            'model_name' => $modelName,
            'user_id' => $user->id,
        ]);

        return redirect()->route('ai_ml.show', $test)
            ->with('success', "AI model test ({$model['name']}) completed successfully.");
    }

    /**
     * Display a single AI model test result.
     */
    public function show(AiModelTest $aiModelTest)
    {
        $this->authorize('view', $aiModelTest);

        $aiModelTest->load('user');

        return view('ai_ml.show', compact('aiModelTest'));
    }

    /**
     * Delete an AI model test and its associated image.
     */
    public function destroy(Request $request, AiModelTest $aiModelTest, MlModelService $mlService)
    {
        $this->authorize('delete', $aiModelTest);

        // Delete the associated image from storage
        if ($aiModelTest->image_path) {
            $mlService->deleteImage($aiModelTest->image_path);
        }

        $aiModelTest->delete();

        return redirect()->route('ai_ml.index')
            ->with('success', 'AI model test deleted successfully.');
    }

    /**
     * Re-run a previous model test with the same image and parameters.
     */
    public function rerun(AiModelTest $aiModelTest, MlModelService $mlService)
    {
        $this->authorize('update', $aiModelTest);

        $test = $mlService->runTest(
            $aiModelTest->user,
            $aiModelTest->model_name,
            $aiModelTest->input_parameters ?? []
        );

        // Re-attach the original image info
        $test->update([
            'image_path' => $aiModelTest->image_path,
            'image_url' => $aiModelTest->image_url,
        ]);

        return redirect()->route('ai_ml.show', $test)
            ->with('success', 'Model test re-run completed.');
    }
}
