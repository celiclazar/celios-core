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
        $provider = strtolower(trim($provider));

        return DB::transaction(function () use ($provider, $socialiteUser) {
            $rawData = [];
            if (method_exists($socialiteUser, 'getRaw')) {
                $rawData = $socialiteUser->getRaw() ?? [];
            } elseif (is_callable([$socialiteUser, 'getRaw'])) {
                try {
                    $rawData = $socialiteUser->getRaw() ?? [];
                } catch (\Throwable) {
                    $rawData = [];
                }
            }
            $isEmailVerified = $this->isEmailVerifiedByProvider($provider, is_array($rawData) ? $rawData : []);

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

            $rawEmail = $socialiteUser->getEmail();
            $email = is_string($rawEmail) && trim($rawEmail) !== '' ? strtolower(trim($rawEmail)) : null;
            $user = null;

            if ($email !== null) {
                $existingUser = User::whereRaw('LOWER(email) = ?', [$email])->first();

                if ($existingUser) {
                    if (! $this->isUserActive($existingUser)) {
                        throw new RuntimeException('User account is inactive.');
                    }

                    // Fail-closed: require explicit provider-verified email claim before auto-linking
                    if (! $isEmailVerified) {
                        throw new RuntimeException('OAuth provider email address is not verified.');
                    }

                    // Block automatic linking onto any privileged/panel account to prevent OAuth takeover
                    if (
                        $existingUser->hasAdminPanelAccess()
                        || $existingUser->roles()->where('name', '!=', 'user')->exists()
                    ) {
                        throw new RuntimeException('Admin accounts must link social providers from authenticated profile settings.');
                    }

                    $user = $existingUser;
                }
            }

            if (! $user) {
                if (! config('security.social.allow_registration', false)) {
                    throw new RuntimeException('Social registration is disabled.');
                }

                $baseUsername = Str::slug($socialiteUser->getNickname() ?: $socialiteUser->getName() ?: 'user', '_');
                $username = $baseUsername ?: 'user';
                $counter = 1;

                while (User::withTrashed()->where('username', $username)->exists()) {
                    $username = $baseUsername.'_'.$counter++;
                }

                $user = User::create([
                    'name' => $socialiteUser->getName() ?: ($socialiteUser->getNickname() ?: 'User'),
                    'username' => $username,
                    'email' => $email ?: "{$provider}_{$socialiteUser->getId()}@social.celios.host",
                    'password' => Hash::make(Str::random(32)),
                    'status' => 'active',
                    'avatar' => $socialiteUser->getAvatar(),
                ]);

                if ($isEmailVerified) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }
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
        return $user->isActive();
    }

    /**
     * Fail-closed verification: require an explicit truthy email verification claim from the OAuth provider.
     *
     * @param  array<string, mixed>  $rawData
     */
    protected function isEmailVerifiedByProvider(string $provider, array $rawData): bool
    {
        foreach (['email_verified', 'verified_email', 'verified'] as $claim) {
            if (! array_key_exists($claim, $rawData)) {
                continue;
            }

            $value = $rawData[$claim];

            if ($value === true || $value === 1) {
                return true;
            }

            if (is_string($value) && in_array(strtolower(trim($value)), ['true', '1'], true)) {
                return true;
            }

            return false;
        }

        return false;
    }
}
