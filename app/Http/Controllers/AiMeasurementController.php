<?php

namespace App\Http\Controllers;

use App\Models\AiProvider;
use App\Models\AiMeasurementAnalysis;
use App\Models\User;
use App\Services\AiProviderService;
use Illuminate\Http\Request;

class AiMeasurementController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'company.active']);
    }

    /**
     * Display the AI measurement analysis page.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = AiMeasurementAnalysis::query();

        // Super admin sees all analyses across companies — bypass tenant scope
        if ($user->is_super_admin) {
            $query->withoutGlobalScope(\App\Models\Scopes\TenantScope::class);
        } elseif ($user->role === 'admin' || $user->role === 'staff') {
            $query->where('company_id', $user->company_id);
        } else {
            // Customers see only their own
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $analyses = $query->with(['user', 'aiProvider', 'approvedByUser'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $providers = AiProvider::active()->get();

        return view('ai_measurement.index', compact('analyses', 'providers'));
    }

    /**
     * Show the form to upload images for AI measurement analysis.
     */
    public function create()
    {
        $providers = AiProvider::active()->get();

        return view('ai_measurement.create', compact('providers'));
    }

    /**
     * Upload images and run AI measurement analysis.
     */
    public function store(Request $request, AiProviderService $aiService)
    {
        $user = auth()->user();

        // Only admin, staff, and customers can upload (not tailor/artisan)
        if (!in_array($user->role, ['admin', 'staff', 'customer'], true) && !$user->is_super_admin) {
            abort(403, 'Only admin, staff, and customers can upload measurement images.');
        }

        $validated = $request->validate([
            'images' => ['required', 'array', 'max:4'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:4096'], // 4MB each
            'ai_provider_id' => ['required', 'exists:ai_providers,id'],
            'model_name' => ['required', 'string', 'max:255'],
            'confidence_threshold' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ]);

        $provider = AiProvider::find($validated['ai_provider_id']);

        if (!$provider || !$provider->is_active) {
            return back()->withErrors(['ai_provider_id' => 'Invalid or inactive AI provider.'])->withInput();
        }

        // Store images
        $imageInfo = $aiService->storeImages($validated['images'], $user);

        if (empty($imageInfo['paths'])) {
            return back()->withErrors(['images' => 'No valid images uploaded.'])->withInput();
        }

        $inputParameters = [];
        if ($request->filled('confidence_threshold')) {
            $inputParameters['confidence_threshold'] = (float) $request->input('confidence_threshold');
        }

        // Run analysis
        $analysis = $aiService->analyzeMeasurements(
            $user,
            $provider,
            $validated['model_name'],
            $imageInfo['paths'],
            $inputParameters
        );

        if ($analysis->status !== 'completed') {
            return redirect()->route('ai_measurement.show', $analysis);
        }

        return redirect()->route('ai_measurement.show', $analysis)
            ->with('success', 'AI measurement analysis completed.');
    }

    /**
     * Display a single AI measurement analysis result.
     */
    public function show(Request $request, $id)
    {
        $user = auth()->user();

        // Bypass tenant scope for super admin
        $query = $user->is_super_admin
            ? AiMeasurementAnalysis::withoutGlobalScope(\App\Models\Scopes\TenantScope::class)
            : AiMeasurementAnalysis::query();

        $analysis = $query->findOrFail($id);

        // Authorization
        if ($user->is_super_admin) {
            // allowed
        } elseif ($user->role === 'admin' || $user->role === 'staff') {
            if ($analysis->company_id !== $user->company_id) {
                abort(403, 'You do not belong to this analysis\'s company.');
            }
        } else {
            if ($analysis->user_id !== $user->id) {
                abort(403, 'You can only view your own analyses.');
            }
        }

        $analysis->load(['user', 'aiProvider', 'approvedByUser']);

        return view('ai_measurement.show', compact('analysis'));
    }

    /**
     * Approve an analysis for use in order form (admin/staff only).
     */
    public function approve(Request $request, $id)
    {
        $user = auth()->user();

        if (!$user->is_super_admin && !in_array($user->role, ['admin', 'staff'], true)) {
            abort(403, 'Only admin or staff can approve analyses.');
        }

        $query = $user->is_super_admin
            ? AiMeasurementAnalysis::withoutGlobalScope(\App\Models\Scopes\TenantScope::class)
            : AiMeasurementAnalysis::query();

        $analysis = $query->findOrFail($id);

        if (!$user->is_super_admin && $analysis->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this analysis\'s company.');
        }

        if ($analysis->status !== 'completed') {
            return back()->with('error', 'Only completed analyses can be approved.');
        }

        $analysis->update([
            'is_approved' => true,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Analysis approved for use in order form.');
    }

    /**
     * Delete an analysis and its images.
     */
    public function destroy(Request $request, $id, AiProviderService $aiService)
    {
        $user = auth()->user();

        $query = $user->is_super_admin
            ? AiMeasurementAnalysis::withoutGlobalScope(\App\Models\Scopes\TenantScope::class)
            : AiMeasurementAnalysis::query();

        $analysis = $query->findOrFail($id);

        if ($user->is_super_admin) {
            // allowed
        } elseif ($user->role === 'admin' || $user->role === 'staff') {
            if ($analysis->company_id !== $user->company_id) {
                abort(403, 'You do not belong to this analysis\'s company.');
            }
        } else {
            if ($analysis->user_id !== $user->id) {
                abort(403, 'You can only delete your own analyses.');
            }
        }

        // Delete associated images
        if ($analysis->image_paths) {
            $aiService->deleteImages($analysis->image_paths);
        }

        $analysis->delete();

        return redirect()->route('ai_measurement.index')
            ->with('success', 'Analysis deleted successfully.');
    }
}
