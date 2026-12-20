<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class SubscriptionPlanController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'can:super-admin']);
    }

    public function index()
    {
        $plans = SubscriptionPlan::all();
        return view('super_admin.plans.index', compact('plans'));
    }

    public function create()
    {
        return view('super_admin.plans.create');
    }

    public function store(Request $request)
    {
        \Log::info('Creating new plan', $request->all());

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly,trial',
            'base_price' => 'required|numeric|min:0',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'features' => 'nullable|array',
            'is_active' => 'sometimes',
        ]);

        $basePrice = $validated['base_price'];
        $discount = $validated['discount_percent'] ?? 0;
        $finalPrice = $basePrice - ($basePrice * ($discount / 100));

        $plan = SubscriptionPlan::create([
            'name' => $validated['name'],
            'billing_cycle' => $validated['billing_cycle'],
            'base_price' => $basePrice,
            'discount_percent' => $discount,
            'final_price' => $finalPrice,
            'features' => $request->input('features', []),
            'is_active' => $request->has('is_active'),
        ]);

        \Log::info('Plan created successfully: ' . $plan->id);

        return redirect()->route('super_admin.plans.index')->with('success', 'Plan created successfully.');
    }

    public function edit(SubscriptionPlan $plan)
    {
        return view('super_admin.plans.edit', compact('plan'));
    }

    public function update(Request $request, SubscriptionPlan $plan)
    {
        \Log::info('Updating plan ID: ' . $plan->id, $request->all());

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly,trial',
            'base_price' => 'required|numeric|min:0',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'features' => 'nullable|array',
            'is_active' => 'sometimes',
        ]);

        $basePrice = $validated['base_price'];
        $discount = $validated['discount_percent'] ?? 0;
        $finalPrice = $basePrice - ($basePrice * ($discount / 100));

        // Handle features: if it's an array of strings, keep it. 
        // If the original was associative and we got a sequential array, we might want to be careful.
        // For now, we'll just save what comes from the form.
        $features = $request->input('features', []);
        
        $plan->name = $validated['name'];
        $plan->billing_cycle = $validated['billing_cycle'];
        $plan->base_price = $basePrice;
        $plan->discount_percent = $discount;
        $plan->final_price = $finalPrice;
        $plan->features = $features;
        $plan->is_active = $request->has('is_active');

        $plan->save();

        \Log::info('Plan updated successfully: ' . $plan->id);

        return redirect()->route('super_admin.plans.index')->with('success', 'Plan updated successfully.');
    }

    public function show(SubscriptionPlan $plan)
    {
        return view('super_admin.plans.show', compact('plan'));
    }

    public function destroy(SubscriptionPlan $plan)
    {
        if ($plan->subscriptions()->where('status', 'active')->exists()) {
            return back()->with('error', 'Cannot delete plan with active subscriptions. Deactivate it instead.');
        }
        
        $plan->delete();
        return redirect()->route('super_admin.plans.index')->with('success', 'Plan deleted successfully.');
    }

    public function toggleStatus(SubscriptionPlan $plan)
    {
        $plan->update(['is_active' => !$plan->is_active]);
        return back()->with('success', 'Plan status updated.');
    }
}
