<?php

namespace Celios\Core\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Closure;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property-read bool $status
 * @property-write bool|int|string $status
 */
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasMedia, PasskeyUser
{
    use HasApiTokens, HasFactory, HasPanelShield, HasRoles, InteractsWithMedia, LogsActivity, Notifiable, PasskeyAuthenticatable, SoftDeletes;

    /**
     * Package-registered dynamic instance methods (keeps celios/core decoupled from optional modules).
     *
     * @var array<string, Closure>
     */
    protected static array $dynamicMethods = [];

    public static function registerDynamicMethod(string $name, Closure $callback): void
    {
        static::$dynamicMethods[$name] = $callback;
    }

    public function __call($method, $parameters)
    {
        if (isset(static::$dynamicMethods[$method])) {
            return (static::$dynamicMethods[$method])($this, ...$parameters);
        }

        return parent::__call($method, $parameters);
    }

    /**
     * @return HasMany<SocialAccount, $this>
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    protected static function newFactory()
    {
        if (class_exists(UserFactory::class)) {
            return UserFactory::new();
        }

        return null;
    }

    protected string $guard_name = 'web';

    protected $attributes = [
        'status' => 'active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'status',
        'phone',
        'avatar',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'settings' => 'array',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (User $user): void {
            if ($user->wasChanged('status') && ! $user->isActive()) {
                $user->tokens()->delete();
            }
        });

        static::deleting(function (User $user): void {
            $user->tokens()->delete();
        });
    }

    public function isActive(): bool
    {
        return ! $this->trashed() && $this->status === true;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasAnyRole(['super_admin', 'super-admin']);
    }

    public function hasAdminPanelAccess(): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        $panelRoles = (array) config('celios.panel_roles', ['super_admin', 'super-admin', 'admin', 'panel_user']);
        if ($panelRoles !== [] && $this->hasAnyRole($panelRoles)) {
            return true;
        }

        $panelPermission = (string) config('celios.panel_access_permission', 'Access:AdminPanel');

        return $panelPermission !== '' && $this->can($panelPermission);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAdminPanelAccess();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'status', 'username', 'phone'])
            ->logOnlyDirty()
            ->useLogName('User Management');
    }

    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === 'active',
            set: function ($value): string {
                if (is_bool($value)) {
                    return $value ? 'active' : 'inactive';
                }

                if (is_int($value)) {
                    return $value === 1 ? 'active' : 'inactive';
                }

                $normalized = strtolower(trim((string) $value));

                if ($normalized === 'suspended') {
                    return 'suspended';
                }

                return in_array($normalized, ['active', '1', 'true', 'yes', 'on'], true) ? 'active' : 'inactive';
            },
        );
    }
}
