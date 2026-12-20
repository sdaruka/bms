<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        $googleUser = Socialite::driver('google')->stateless()->user();

        $user = User::where('email', $googleUser->getEmail())->first();

        if (!$user) {
            return redirect()->route('login.view')->with('error', 'No account found for this Google email. Please register first.');
        }

        if (!$user->is_active) {
            return redirect()->route('login.view')->with('error', 'Your account is inactive. Please contact support.');
        }

        if (!$user->company_id) {
            return redirect()->route('login.view')->with('error', 'No company is assigned to your account. Please contact support.');
        }

        // Only update google_id, never overwrite password
        $user->update(['google_id' => $googleUser->getId()]);

        Auth::login($user);

        return redirect()->route('dashboard.index')->with('success', 'Logged in with Google!');
    }
}
