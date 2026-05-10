<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (blank($user->username)) {
                $user->username = static::generateUniqueUsername($user->email, $user->name);
            }

            if (blank($user->status)) {
                $user->status = 'active';
            }
        });
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['name'] = static::normalizeDisplayName($value);
    }

    public function setEmailAttribute(?string $value): void
    {
        $email = Str::lower(trim((string) $value));
        $this->attributes['email'] = $email === '' ? null : $email;
    }

    public function setUsernameAttribute(?string $value): void
    {
        $value = Str::lower(trim((string) $value));
        $value = (string) Str::of($value)
            ->replaceMatches('/[^a-z0-9._-]+/', '')
            ->trim('._-');

        $this->attributes['username'] = $value === '' ? null : $value;
    }

    public function setNumberPhoneAttribute(?string $value): void
    {
        $this->attributes['number_phone'] = static::normalizeIndonesianPhone($value);
    }

    public function setCompanyNameAttribute(?string $value): void
    {
        $value = trim((string) $value);
        $this->attributes['company_name'] = $value === '' ? null : Str::upper($value);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'avatar',
        'name',
        'username',
        'email',
        'number_phone',
        'company_name',
        'country_id',
        'state_id',
        'city_id',
        'postal_code_id',
        'address',
        'country',
        'state',
        'city',
        'postal_code',
        'status',
        'email_verified_at',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        // super_admin bypasses all checks (handled by Shield's gate intercept)
        if ($this->hasRole('super_admin')) {
            return true;
        }

        // Users with any assigned role can access the panel
        return $this->roles->isNotEmpty();
    }

    public function countryRef(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function stateRef(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    public function cityRef(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function postalCodeRef(): BelongsTo
    {
        return $this->belongsTo(PostalCode::class, 'postal_code_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    protected static function generateUniqueUsername(?string $email, ?string $name): string
    {
        $emailPrefix = $email ? Str::before($email, '@') : null;
        $seed = $emailPrefix ?: $name ?: 'user';

        $base = Str::of($seed)
            ->lower()
            ->replaceMatches('/[^a-z0-9._-]+/', '')
            ->trim('._-')
            ->value();

        if ($base === '') {
            $base = 'user';
        }

        $candidate = Str::limit($base, 255, '');
        $suffix = 1;

        while (static::withTrashed()->where('username', $candidate)->exists()) {
            $suffix++;
            $suffixString = (string) $suffix;
            $maxBaseLength = 255 - strlen($suffixString);
            $candidate = Str::limit($base, $maxBaseLength, '') . $suffixString;
        }

        return $candidate;
    }

    public static function normalizeDisplayName(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $normalized = (string) Str::of($value)->squish();

        // Keep explicit all-uppercase names as entered.
        if ($normalized === Str::upper($normalized)) {
            return $normalized;
        }

        return (string) Str::of($normalized)->lower()->title();
    }

    public static function generateUsernameFromEmail(?string $email): ?string
    {
        $email = Str::lower(trim((string) $email));

        if ($email === '' || ! str_contains($email, '@')) {
            return null;
        }

        $base = Str::before($email, '@');
        $base = (string) Str::of($base)
            ->replaceMatches('/[^a-z0-9._-]+/', '')
            ->trim('._-');

        return $base === '' ? null : $base;
    }

    public static function normalizeIndonesianPhone(?string $value): ?string
    {
        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if ($digits === '') {
            return '+62';
        }

        $part1 = substr($digits, 0, 3);
        $part2 = substr($digits, 3, 4);
        $part3 = substr($digits, 7, 4);
        $rest = substr($digits, 11);

        $chunks = array_filter([$part1, $part2, $part3, $rest], fn (?string $part): bool => filled($part));

        return '+62 ' . implode(' ', $chunks);
    }
}
