<?php

namespace App\Http\Controllers;

use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Token;
use App\Support\DbTransaction;
use App\Support\TqmsTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user && $user->is_active && $user->role instanceof UserRole) {
                return redirect()->route($user->role->homeRoute());
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string'],
        ]);

        $username = Str::lower(trim($credentials['username']));
        $throttleKey = 'login:'.$username.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => "Too many login attempts. Please try again in {$seconds} seconds."]);
        }

        if (! Auth::attempt(['username' => $username, 'password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Invalid username or password.']);
        }

        $user = Auth::user();
        if (! $user || ! $user->is_active || ! ($user->role instanceof UserRole)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Your account is inactive or its role is no longer supported. Contact an administrator.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route($user->role->homeRoute()));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user && $user->role === UserRole::COUNTER_OPERATOR) {
            $blocked = DbTransaction::run(function () use ($user): bool {
                $openCounter = DbTransaction::lockForUpdate(
                    Counter::query()->where('operator_user_id', $user->id)->where('is_open', true)
                )->first();

                if (! $openCounter) {
                    return false;
                }

                $activeTokenExists = Token::query()
                    ->where('counter_id', $openCounter->id)
                    ->where('status', TokenStatus::CALLED->value)
                    ->exists();

                if ($activeTokenExists) {
                    return true;
                }

                $openCounter->update([
                    'is_open' => false,
                    'operator_user_id' => null,
                    'last_action_by' => $user->id,
                    'last_action_at' => TqmsTime::nowUtc(),
                    'last_action_reason' => 'Closed on operator logout',
                ]);

                return false;
            });

            if ($blocked) {
                return redirect()->route('counter.queue')
                    ->with('error', 'Complete or skip your current called token before logging out.');
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }

    public function showPasswordForm(): View
    {
        return view('auth.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        $user->update([
            'password' => $validated['password'],
        ]);

        return redirect()->route('profile.password')->with('status', 'Password updated successfully.');
    }
}
