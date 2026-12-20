<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class LandingController extends Controller
{
    /**
     * Show landing page
     */
    public function index()
    {
        $plans = SubscriptionPlan::where('is_active', true)->get();

        return view('landing.index', compact('plans'));
    }

    /**
     * Handle trial signup
     */
    public function trialSignup(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20',
            'company_name' => 'required|string|max:255',
        ]);

        // TODO: Create user, company, and activate trial
        // For now, redirect to register page

        return redirect()->route('register')->with('info', 'Please complete registration to start your free trial.');
    }
}
