<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class WhmServer extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'server_location',
        'is_primary',
        'max_accounts',
        'host',
        'port',
        'username',
        'api_token',
        'use_ssl',
        'verify_tls',
        'default_nameserver',
        'nameserver_2',
        'default_owner',
        'status',
        'last_ping_at',
        'last_ping_status',
        'last_ping_detail',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'api_token'       => 'encrypted',
            'use_ssl'         => 'boolean',
            'verify_tls'      => 'boolean',
            'is_primary'      => 'boolean',
            'max_accounts'    => 'integer',
            'last_ping_at'    => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $server): void {
            $server->host     = static::normalizeHost($server->host);
            $server->username = trim((string) $server->username);
        });

        // Hanya satu server boleh menjadi primary
        static::saved(function (self $server): void {
            if ($server->is_primary) {
                static::query()
                    ->where('id', '!=', $server->id)
                    ->update(['is_primary' => false]);
            }
        });
    }

    public static function normalizeHost(?string $value): string
    {
        $host = Str::lower(trim((string) $value));
        $host = preg_replace('#^https?://#i', '', $host) ?? $host;

        return rtrim($host, '/');
    }

    public function recordPing(bool $ok, string $detail = ''): void
    {
        $this->forceFill([
            'last_ping_at'     => now(),
            'last_ping_status' => $ok ? 'ok' : 'fail',
            'last_ping_detail' => $detail ?: null,
        ])->save();
    }

    public function getConnectionUrlAttribute(): string
    {
        $scheme = $this->use_ssl ? 'https' : 'http';

        return "{$scheme}://{$this->host}:{$this->port}";
    }

    public function hostings(): HasMany
    {
        return $this->hasMany(Hosting::class, 'whm_server_id');
    }

    public function provisioningJobs(): HasMany
    {
        return $this->hasMany(ProvisioningJob::class, 'whm_server_id');
    }
}
