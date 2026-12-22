<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CloudflareTurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(CloudflareTurnstileService $turnstile): View
    {
        return view('auth.login', [
            'setupAvailable' => ! User::query()->exists(),
            'turnstileEnabled' => $turnstile->isEnabled(),
            'turnstileConfigured' => $turnstile->isConfigured(),
            'turnstileSiteKey' => config('services.turnstile.site_key'),
        ]);
    }

    public function store(Request $request, CloudflareTurnstileService $turnstile): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if ($turnstile->isEnabled() && ! $turnstile->verify($request->input('cf-turnstile-response'), $request->ip())) {
            throw ValidationException::withMessages([
                'turnstile' => 'Cloudflare verification failed. Please complete the security check and try again.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'The email or password is incorrect.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->hasAdminWorkspaceAccess() ? route('admin.dashboard') : route('portal.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
