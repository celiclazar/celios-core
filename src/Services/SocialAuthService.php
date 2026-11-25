<?php

namespace Celios\Core\Services;

use Celios\Core\Models\SocialAccount;
use Celios\Core\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use RuntimeException;

class SocialAuthService
{
    /**
     * Supported provider list.
     */
    protected array $supportedProviders = [
        'google',
        'github',
        'apple',
        'microsoft',
        'slack',
    ];

    /**
     * Determine if a given OAuth provider is supported.
     */
    public function isProviderSupported(string $provider): bool
    {
        return in_array(strtolower($provider), $this->supportedProviders, true);
    }

    /**
     * Get list of currently configured social providers.
     */
    public function getActiveProviders(): array
    {
        $providers = [];

        foreach ($this->supportedProviders as $provider) {
            if (config("services.{$provider}.client_id") && config("services.{$provider}.client_secret")) {
                $providers[] = $provider;
            }
        }

        return $providers;
    }

    /**
     * Resolve or create a local User from an OAuth Socialite provider callback.
     */
    public function handleProviderCallback(string $provider, SocialiteUser $socialiteUser): User
    {
        return DB::transaction(function () use ($provider, $socialiteUser) {
            $rawData = method_exists($socialiteUser, 'getRaw') ? ($socialiteUser->getRaw() ?? []) : [];

            $socialAccount = SocialAccount::where('provider', $provider)
                ->where('provider_user_id', $socialiteUser->getId())
                ->first();

            if ($socialAccount) {
                $linkedUser = $socialAccount->user;

                if (! $linkedUser || ! $this->isUserActive($linkedUser)) {
                    throw new RuntimeException('User account is inactive.');
                }

                $socialAccount->update([
                    'token' => property_exists($socialiteUser, 'token') ? $socialiteUser->token : null,
                    'refresh_token' => property_exists($socialiteUser, 'refreshToken') ? $socialiteUser->refreshToken : null,
                    'token_expires_at' => property_exists($socialiteUser, 'expiresIn') && is_numeric($socialiteUser->expiresIn)
                        ? now()->addSeconds((int) $socialiteUser->expiresIn)
                        : null,
                    'avatar_url' => $socialiteUser->getAvatar(),
                    'raw_data' => $rawData,
                ]);

                return $linkedUser;
            }

            $email = $socialiteUser->getEmail();
            $user = null;

            if ($email) {
                $existingUser = User::where('email', $email)->first();

                if ($existingUser) {
                    if (! $this->isUserActive($existingUser)) {
                        throw new RuntimeException('User account is inactive.');
                    }

                    // Reject auto-linking if OAuth provider explicitly reports unverified email
                    if ($this->isExplicitlyUnverifiedEmail($rawData)) {
                        throw new RuntimeException('OAuth provider email address is not verified.');
                    }

                    // Block automatic linking onto privileged/admin accounts to prevent OAuth takeover
                    if ($existingUser->hasAnyRole(['super_admin', 'super-admin', 'admin', 'panel_user'])) {
                        throw new RuntimeException('Admin accounts must link social providers from authenticated profile settings.');
                    }

                    $user = $existingUser;
                }
            }

            if (! $user) {
                $baseUsername = Str::slug($socialiteUser->getNickname() ?: $socialiteUser->getName() ?: 'user', '_');
                $username = $baseUsername ?: 'user';
                $counter = 1;

                while (User::where('username', $username)->exists()) {
                    $username = $baseUsername.'_'.$counter++;
                }

                $user = User::create([
                    'name' => $socialiteUser->getName() ?: ($socialiteUser->getNickname() ?: 'User'),
                    'username' => $username,
                    'email' => $email ?: "{$provider}_{$socialiteUser->getId()}@social.celios.host",
                    'password' => Hash::make(Str::random(32)),
                    'status' => 'active',
                    'email_verified_at' => $this->isExplicitlyUnverifiedEmail($rawData) ? null : now(),
                    'avatar' => $socialiteUser->getAvatar(),
                ]);
            }

            $user->socialAccounts()->create([
                'provider' => $provider,
                'provider_user_id' => $socialiteUser->getId(),
                'token' => property_exists($socialiteUser, 'token') ? $socialiteUser->token : null,
                'refresh_token' => property_exists($socialiteUser, 'refreshToken') ? $socialiteUser->refreshToken : null,
                'token_expires_at' => property_exists($socialiteUser, 'expiresIn') && is_numeric($socialiteUser->expiresIn)
                    ? now()->addSeconds((int) $socialiteUser->expiresIn)
                    : null,
                'avatar_url' => $socialiteUser->getAvatar(),
                'raw_data' => $rawData,
            ]);

            return $user;
        });
    }

    protected function isUserActive(User $user): bool
    {
        return $user->status === true || $user->getRawOriginal('status') === 'active';
    }

    /**
     * @param  array<string, mixed>  $rawData
     */
    protected function isExplicitlyUnverifiedEmail(array $rawData): bool
    {
        if (array_key_exists('email_verified', $rawData) && $rawData['email_verified'] === false) {
            return true;
        }

        if (array_key_exists('verified_email', $rawData) && $rawData['verified_email'] === false) {
            return true;
        }

        if (array_key_exists('verified', $rawData) && $rawData['verified'] === false) {
            return true;
        }

        return false;
    }
}
