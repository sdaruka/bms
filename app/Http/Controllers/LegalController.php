<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LegalController extends Controller
{
    public function privacy()
    {
        return view('legal.privacy');
    }

    public function terms()
    {
        return view('legal.terms');
    }

    public function legal()
    {
        return view('legal.legal');
    }

    public function cookies()
    {
        return view('legal.cookies');
    }

    public function contact()
    {
        return view('legal.contact');
    }

    public function submitContact(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'message' => 'required|string',
        ]);

        \App\Models\ContactInquiry::create($validated);

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Thank you for contacting us! We will get back to you soon.']);
        }

        return redirect()->back()->with('success', 'Thank you for contacting us! We will get back to you soon.');
    }
}
