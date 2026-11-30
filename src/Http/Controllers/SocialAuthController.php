<?php

namespace Celios\Core\Http\Controllers;

use Celios\Core\Services\SocialAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class SocialAuthController extends Controller
{
    public function __construct(
        protected SocialAuthService $socialAuthService
    ) {}

    /**
     * Redirect to the specified OAuth provider.
     */
    public function redirect(Request $request, string $provider): Response
    {
        $provider = strtolower(trim($provider));

        if (! $this->socialAuthService->isProviderSupported($provider)) {
            abort(404, 'OAuth provider is not supported.');
        }

        // Store intent (clear stale flag when starting a non-admin flow)
        if ($request->has('admin')) {
            session(['social_auth_admin' => true]);
        } else {
            session()->forget('social_auth_admin');
        }

        try {
            return Socialite::driver($provider)->redirect();
        } catch (Throwable $e) {
            Log::warning('OAuth provider redirect unavailable', [
                'provider' => $provider,
                'exception' => $e->getMessage(),
            ]);

            abort(404, 'OAuth provider is not configured.');
        }
    }

    /**
     * Handle the OAuth provider callback.
     */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        $provider = strtolower(trim($provider));

        if (! $this->socialAuthService->isProviderSupported($provider)) {
            abort(404, 'OAuth provider is not supported.');
        }

        $isAdminIntent = (bool) session()->pull('social_auth_admin', false);

        try {
            $socialiteUser = Socialite::driver($provider)->user();

            $user = $this->socialAuthService->handleProviderCallback($provider, $socialiteUser);

            // Do not force persistent remember-me cookies on admin SSO sessions
            Auth::login($user, remember: ! $isAdminIntent);

            $request->session()->regenerate();

            if ($isAdminIntent) {
                return redirect()->intended('/admin');
            }

            $defaultRedirect = Route::has('dashboard') ? route('dashboard', absolute: false) : '/';

            return redirect()->intended($defaultRedirect);
        } catch (Throwable $e) {
            Log::warning('Social OAuth authentication failed', [
                'provider' => $provider,
                'exception' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            $loginUrl = Route::has('login') ? route('login') : '/admin/login';

            return redirect($loginUrl)->withErrors([
                'social' => 'Failed to authenticate with '.ucfirst($provider).'. Please try again or sign in with your password.',
            ]);
        }
    }
}
