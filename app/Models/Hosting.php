<?php

namespace App\Models;

use App\Events\HostingChanged;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Hosting extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'domain',
        'ip_address',
        'access_cpanel',
        'username',
        'password',
        'email',
        'setup_date',
        'quota',
        'disk_usage',
        'package',
        'bandwidth_usage',
        'themes',
        'expiry_date',
        'hosting_provider',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'setup_date' => 'datetime:H:i',
            'expiry_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $hosting): void {
            broadcast(HostingChanged::fromModel($hosting, 'created'));
        });

        static::updated(function (self $hosting): void {
            broadcast(HostingChanged::fromModel($hosting, 'updated'));
        });

        static::deleted(function (self $hosting): void {
            broadcast(HostingChanged::fromModel($hosting, 'deleted'));
        });

        static::restored(function (self $hosting): void {
            broadcast(HostingChanged::fromModel($hosting, 'restored'));
        });
    }

    public function setDomainAttribute(?string $value): void
    {
        $this->attributes['domain'] = static::normalizeWebUrl($value);
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['name'] = static::normalizeDisplayName($value);
    }

    public function setAccessCpanelAttribute(?string $value): void
    {
        $this->attributes['access_cpanel'] = static::normalizeWebUrl($value);
    }

    public function setIpAddressAttribute(?string $value): void
    {
        $this->attributes['ip_address'] = static::normalizeIpv4($value);
    }

    public function setQuotaAttribute(?string $value): void
    {
        $this->attributes['quota'] = static::normalizeIntegerString($value);
    }

    public function setDiskUsageAttribute(?string $value): void
    {
        $this->attributes['disk_usage'] = static::normalizeIntegerString($value);
    }

    public function setBandwidthUsageAttribute(?string $value): void
    {
        $this->attributes['bandwidth_usage'] = static::normalizeIntegerString($value);
    }

    protected static function normalizeWebUrl(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (! Str::startsWith($value, ['http://', 'https://'])) {
            $value = "https://{$value}";
        }

        return $value;
    }

    public static function normalizeDisplayName(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return (string) Str::of($value)
            ->squish()
            ->lower()
            ->title();
    }

    protected static function normalizeIntegerString(?string $value): ?string
    {
        $digitsOnly = preg_replace('/\D+/', '', (string) $value);

        if ($digitsOnly === '') {
            return null;
        }

        return ltrim($digitsOnly, '0') === '' ? '0' : ltrim($digitsOnly, '0');
    }

    public static function normalizeIpv4(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/[a-zA-Z]/', $value) === 1) {
            return $value;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';
        $length = strlen($digits);

        if ($length < 4 || $length > 12) {
            return $value;
        }

        $combinations = [];

        for ($a = 1; $a <= 3; $a++) {
            for ($b = 1; $b <= 3; $b++) {
                for ($c = 1; $c <= 3; $c++) {
                    $d = $length - ($a + $b + $c);

                    if ($d < 1 || $d > 3) {
                        continue;
                    }

                    $lengths = [$a, $b, $c, $d];
                    $offset = 0;
                    $parts = [];
                    $valid = true;

                    foreach ($lengths as $partLength) {
                        $chunk = substr($digits, $offset, $partLength);
                        $offset += $partLength;

                        $int = (int) $chunk;

                        if ($int < 0 || $int > 255) {
                            $valid = false;
                            break;
                        }

                        $parts[] = (string) $int;
                    }

                    if (! $valid) {
                        continue;
                    }

                    $score = ($a * 1_000_000) + ($b * 10_000) + ($c * 100) + $d;
                    $combinations[] = [
                        'score' => $score,
                        'parts' => $parts,
                    ];
                }
            }
        }

        if ($combinations === []) {
            return $value;
        }

        usort($combinations, fn (array $x, array $y): int => $y['score'] <=> $x['score']);

        return implode('.', $combinations[0]['parts']);
    }
}
