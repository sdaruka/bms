<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Customer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cookie;
use Throwable; // Import Throwable to catch all exceptions
use App\Models\Company;
use App\Services\FinancialService;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    /**
     * Shorter-term, cache-based rate limiting settings.
     * This acts as a general flood protection from a given IP address.
     *
     * @var int
     */
    protected $maxLoginAttemptsRateLimiter = 5;

    /**
     * @var int
     */
    protected $lockoutDurationInMinutesRateLimiter = 1;

    /**
     * Longer-term, database-based lockout settings.
     * This protects individual user accounts from brute-force attacks.
     *
     * @var int
     */
    protected $maxFailedLoginAttemptsDb = 10;

    /**
     * @var int
     */
    protected $lockoutDurationInHoursDb = 24;

    /**
     * Password Reset Rate Limiting settings.
     *
     * @var int
     */
    protected $maxPasswordResetAttempts = 3;

    /**
     * @var int
     */
    protected $passwordResetDecayMinutes = 1;

    /**
     * Determines the login field type (email or phone).
     *
     * @return string
     */
    protected function username(): string
    {
        $loginValue = request()->input('login');
        $loginType = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        
        if ($loginType === 'email') {
            $loginValue = $this->normalizeEmail($loginValue);
        }

        request()->merge([$loginType => $loginValue]);
        return $loginType;
    }

    /**
     * Normalize email by removing everything after + in Gmail addresses.
     */
    protected function normalizeEmail(string $email): string
    {
        $email = Str::lower(trim($email));
        if (Str::contains($email, '@gmail.com') || Str::contains($email, '@googlemail.com')) {
            [$local, $domain] = explode('@', $email);
            $local = explode('+', $local)[0];
            $email = $local . '@' . $domain;
        }
        return $email;
    }

    /**
     * Generates a unique key for the rate limiter.
     *
     * @param Request $request
     * @return string
     */
    protected function limiterKey(Request $request): string
    {
        return Str::lower($request->input('login')) . '|' . $request->ip();
    }

    /**
     * Checks if the rate limiter has too many login attempts.
     *
     * @param Request $request
     * @return bool
     */
    protected function hasTooManyLoginAttempts(Request $request): bool
    {
        $key = $this->limiterKey($request);
        $tooMany = RateLimiter::tooManyAttempts($key, $this->maxLoginAttemptsRateLimiter);
        // Log::info("RateLimiter Check: Key={$key}, TooMany={$tooMany}, Attempts=" . RateLimiter::attempts($key));
        return $tooMany;
    }

    /**
     * Increments the rate limiter login attempts.
     *
     * @param Request $request
     * @return void
     */
    protected function incrementLoginAttempts(Request $request): void
    {
        $key = $this->limiterKey($request);
        RateLimiter::hit($key, now()->addMinutes($this->lockoutDurationInMinutesRateLimiter));
        // Log::info("RateLimiter Attempts Incremented: Key={$key}, Current Attempts=" . RateLimiter::attempts($key));
    }

    /**
     * Clears the rate limiter login attempts.
     *
     * @param Request $request
     * @return void
     */
    protected function clearLoginAttempts(Request $request): void
    {
        $key = $this->limiterKey($request);
        RateLimiter::clear($key);
        // Log::info("RateLimiter Attempts Cleared: Key={$key}");
    }

    /**
     * Checks if a user's account is locked in the database.
     *
     * @param User|null $user
     * @return bool
     */
    protected function checkDatabaseLockout(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        return $user->locked_until && $user->locked_until->isFuture();
    }

    /**
     * Increments the database failed login attempts for a user.
     *
     * @param User $user
     * @return void
     */
    protected function incrementDbFailedLoginAttempts(User $user): void
    {
        $user->increment('failed_login_attempts');
        // Log::info("DB Failed Login Attempts Incremented for user ID: {$user->id}. New count: {$user->failed_login_attempts}");

        if ($user->failed_login_attempts >= $this->maxFailedLoginAttemptsDb) {
            $user->locked_until = now()->addHours($this->lockoutDurationInHoursDb);
            $user->save();
            // Log::warning("User ID: {$user->id} locked for {$this->lockoutDurationInHoursDb} hours until: {$user->locked_until}");
        } else {
            $user->save();
        }
    }

    /**
     * Resets the database failed login attempts and lockout for a user.
     *
     * @param User $user
     * @return void
     */
    protected function resetDbFailedLoginAttempts(User $user): void
    {
        $user->failed_login_attempts = 0;
        $user->locked_until = null;
        $user->save();
        // Log::info("DB Failed Login Attempts Reset for user ID: {$user->id}");
    }

    /**
     * Throws a validation exception with a lockout message.
     *
     * @param Request $request
     * @param string $reason
     * @return void
     * @throws ValidationException
     */
    protected function sendLockoutResponse(Request $request, string $reason = 'rate_limiter'): void
    {
        $message = '';
        if ($reason === 'rate_limiter') {
            $seconds = RateLimiter::availableIn($this->limiterKey($request));
            $message = "Too many login attempts. Please try again in {$seconds} seconds.";
            // Log::warning("Login Lockout Triggered (RateLimiter): IP {$request->ip()}, attempts exceeded. Message: {$message}");
        } elseif ($reason === 'db_lockout') {
            $loginValue = $request->input('login');
            $field = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
            $user = User::where($field, $loginValue)->first();

            if ($user && $user->locked_until) {
                $diff = Carbon::now()->diff($user->locked_until);
                $timeRemainingParts = [];
                if ($diff->days > 0) $timeRemainingParts[] = "{$diff->days} day(s)";
                if ($diff->h > 0) $timeRemainingParts[] = "{$diff->h} hour(s)";
                if ($diff->i > 0) $timeRemainingParts[] = "{$diff->i} minute(s)";
                if ($diff->s > 0 && empty($timeRemainingParts)) $timeRemainingParts[] = "{$diff->s} second(s)";
                $timeRemainingStr = implode(', ', $timeRemainingParts);
                if (empty($timeRemainingStr)) $timeRemainingStr = "a moment";

                $message = "Your account is locked due to too many failed attempts. Please try again in approximately {$timeRemainingStr}.";
                // Log::warning("Login Lockout Triggered (DB): User ID {$user->id}, locked until {$user->locked_until}. Message: {$message}");
            } else {
                $message = "Your account is temporarily locked due to failed attempts. Please try again later.";
                // Log::warning("Login Lockout Triggered (DB): User not found or locked_until not set unexpectedly.");
            }
        }

        throw ValidationException::withMessages([
            'login' => [$message],
        ])->redirectTo(route('login.view'));
    }

    /**
     * Displays the registration view.
     *
     * @return \Illuminate\View\View
     */
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * Handles user registration.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function register(Request $request)
    {
        $loginType = filter_var($request->input('login_field'), FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $rules = [
            'name' => 'required|string|max:255',
            'password' => 'required|min:6',
            'repassword' => 'required|same:password',
        ];

        if ($loginType === 'email') {
            $request->merge(['login_field' => $this->normalizeEmail($request->input('login_field'))]);
            $rules['login_field'] = 'required|email|unique:users,email';
        } else {
            $rules['login_field'] = 'required|digits:10|unique:users,phone';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $user = new User();
            // Do not hardcode company_id = 1. Assign the first active company
            // so the user has a valid company context. The CompanyActive middleware
            // will handle company selection if multiple companies exist.
            $defaultCompany = \App\Models\Company::where('is_active', true)->first();
            if (!$defaultCompany) {
                Session::flash('error', 'No active company is available for registration. Please contact support.');
                return redirect()->back()->withInput();
            }
            $user->company_id = $defaultCompany->id;
            $user->name = $request->name;
            $user->password = $request->password;
            $user->is_active = true;

            if ($loginType === 'phone') {
                $user->phone = $request->input('login_field');
            } else {
                $user->email = $request->input('login_field');
            }
            $user->save();

            // Attach user to company_user pivot so CompanyActive middleware can find their companies
            $user->companies()->attach($defaultCompany->id, ['role' => $user->role]);

            // Create customer record if role is customer
            if ($user->role === 'customer') {
                Customer::create([
                    'company_id' => $user->company_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone_number' => $user->phone,
                    'user_id' => $user->id,
                ]);
            }

            auth()->login($user);

            Session::flash('success', 'Registration successful! You are now logged in.');
            return redirect()->route('dashboard.index');
        } catch (Throwable $e) {
            Log::error("Registration failed: " . $e->getMessage());
            Session::flash('error', 'Registration failed. Please try again later.');
            return redirect()->back()->withInput();
        }
    }

    /**
     * Displays the business registration view.
     *
     * @return \Illuminate\View\View
     */
    public function showBusinessRegister()
    {
        return view('auth.business_register');
    }

    /**
     * Handles business registration.
     *
     * @param Request $request
     * @param FinancialService $financialService
     * @param SubscriptionService $subscriptionService
     * @return \Illuminate\Http\RedirectResponse
     */
    public function registerBusiness(Request $request, FinancialService $financialService, SubscriptionService $subscriptionService)
    {
        $loginType = filter_var($request->input('login_field'), FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $rules = [
            'business_name' => 'required|string|max:255',
            'company_email' => 'required|email|max:255', // Removed unique:companies,email for now as it might not be strictly required by schema, but good practice. Let's assume unique is better.
            'name' => 'required|string|max:255',
            'password' => 'required|min:6',
            'repassword' => 'required|same:password',
        ];

        if ($loginType === 'email') {
            $request->merge(['login_field' => $this->normalizeEmail($request->input('login_field'))]);
            $rules['login_field'] = 'required|email|unique:users,email';
        } else {
            $rules['login_field'] = 'required|digits:10|unique:users,phone';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();
        try {
            // 1. Create Company
            $company = Company::create([
                'name' => $request->business_name,
                'email' => $request->company_email,
            ]);

            // 2. Create User
            $user = new User();
            $user->company_id = $company->id;
            $user->name = $request->name;
            $user->password = $request->password;
            $user->is_active = true;
            $user->role = 'admin'; // Business owner is admin

            if ($loginType === 'phone') {
                $user->phone = $request->input('login_field');
            } else {
                $user->email = $request->input('login_field');
            }
            $user->save();

            // Attach user to company_user pivot
            $user->companies()->attach($company->id, ['role' => 'admin']);

            // 3. Initialize Default Accounts
            $financialService->initializeDefaultAccounts($company);

            // 4. Activate Trial Subscription
            $subscriptionService->activateTrial($company);

            DB::commit();

            auth()->login($user);

            Session::flash('success', 'Business registered successfully! Welcome to BTMS.');
            return redirect()->route('dashboard.index');
        } catch (Throwable $e) {
            DB::rollBack();
            Log::error("Business registration failed: " . $e->getMessage());
            Session::flash('error', 'Registration failed. Please try again later.');
            return redirect()->back()->withInput();
        }
    }

    /**
     * Handles user login.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws ValidationException
     */
    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        // Log::info("Login attempt for: " . $request->input('login') . " from IP: " . $request->ip());

        // First, check the DB-based lockout for the user.
        $loginField = $this->username();
        $user = User::where($loginField, $request->input('login'))->first();
        if ($user && $this->checkDatabaseLockout($user)) {
            // Log::warning("User ID: {$user->id} is currently locked by DB lockout. Prioritizing this message.");
            $this->sendLockoutResponse($request, 'db_lockout');
        }

        // Second, check the cache-based Rate Limiter for the IP/login combo.
        if ($this->hasTooManyLoginAttempts($request)) {
            // Log::warning("IP/Login combination hit RateLimiter limits. Displaying RateLimiter lockout message.");
            $this->sendLockoutResponse($request, 'rate_limiter');
        }

        $credentials = [
            $loginField => $request->input('login'),
            'password' => $request->input('password'),
        ];
        // Log::info("Login attempt for: " . $request->input('login') . " from IP: " . $request->ip());
        // Log::info("Login field determined: " . $loginField);
        // Log::info("Credentials: " . json_encode([$loginField => $request->input('login'), 'password' => '******']));

        if (Auth::attempt($credentials)) {
            // Log::info("Auth::attempt successful for user ID: " . Auth::id());

            if (!Auth::user()->is_active) {
                // Log::warning("User is inactive: " . Auth::id() . ". Logging out.");
                Auth::logout();
                Session::flash('error', 'Your account is currently inactive. Please contact support.');
                if ($user) {
                    $this->incrementDbFailedLoginAttempts($user);
                }
                $this->incrementLoginAttempts($request);
                return redirect()->route('login.view');
            }

            // Authentication successful: clear both rate limiter and DB failed attempts
            // Auth::logoutOtherDevices($request->input('password'));
            $request->session()->regenerate();
            $this->clearLoginAttempts($request);
            if ($user) {
                $this->resetDbFailedLoginAttempts($user);
            }
            Session::flash('success', 'Logged in successfully!');
            // Log::info("Login success for user: " . (Auth::user()->email ?? Auth::user()->phone));
            
            // Note: The provided cookie creation line is a placeholder and may not function as intended.
            // Consider more robust cookie management if needed for your application.
            $cookie = Cookie::make('session_id', 'abc123', 60, '/', null, true, true, false, 'Strict');

            return redirect()->route('dashboard.index');
        }

        // Authentication failed
        Log::info("Auth::attempt failed for: " . $request->input('login'));
        $this->incrementLoginAttempts($request);

        if ($user) {
            $this->incrementDbFailedLoginAttempts($user);
        }

        Session::flash('error', 'Invalid login credentials.');
        return redirect()->route('login.view')->with('active_tab', filter_var($request->input('login'), FILTER_VALIDATE_EMAIL) ? 'email' : 'phone');
    }

    /**
     * Displays the password reset view.
     *
     * @return \Illuminate\View\View
     */
    public function resetpassword()
    {
        return view('auth.resetpassword');
    }

    /**
     * Handles password reset via a post request.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function resetpasswordpost(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|min:6',
            'repassword' => 'required|same:password',
        ]);

        $loginValue = $request->input('login');
        $field = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $key = Str::lower($loginValue) . '|' . $request->ip() . '|reset';
        if (RateLimiter::tooManyAttempts($key, $this->maxPasswordResetAttempts)) {
            $seconds = RateLimiter::availableIn($key);
            Session::flash('error', "Too many password reset requests. Please try again in {$seconds} seconds.");
            return redirect()->back()->withInput();
        }

        RateLimiter::hit($key, now()->addMinutes($this->passwordResetDecayMinutes));

        $user = User::where($field, $loginValue)->first();

        if (!$user) {
            Session::flash('error', 'User not found with the provided email or phone number.');
            return redirect()->back()->withInput();
        }

        try {
            // Reset user's password
            $user->password = $request->input('password');
            $this->resetDbFailedLoginAttempts($user);
            $user->save();

            RateLimiter::clear($key);

            Session::flash('success', 'Password successfully updated. You can now log in.');
            return redirect()->route('login.view');
        } catch (Throwable $e) {
            Log::error("Password reset failed for user ID: {$user->id}. Error: " . $e->getMessage());
            Session::flash('error', 'Password reset failed. Please try again later.');
            return redirect()->back()->withInput();
        }
    }

    /**
     * Logs the user out of the application.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // The session::flush() is redundant if invalidate() is called first,
        // but it's harmless to keep.

        return redirect('/')->with('status', 'You have been logged out successfully.');
    }
}
