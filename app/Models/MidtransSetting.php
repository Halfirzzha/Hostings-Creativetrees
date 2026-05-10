<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MidtransSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'environment',
        'is_active',
        'sandbox_server_key',
        'sandbox_client_key',
        'sandbox_merchant_id',
        'production_server_key',
        'production_client_key',
        'production_merchant_id',
        'is_3ds',
        'is_sanitized',
        'payment_expiry_minutes',
        'enabled_payments',
        'append_notif_url',
        'notification_url',
        'finish_url',
        'unfinish_url',
        'error_url',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_active'              => 'boolean',
            'is_3ds'                 => 'boolean',
            'is_sanitized'           => 'boolean',
            'append_notif_url'       => 'boolean',
            'payment_expiry_minutes' => 'integer',
            'enabled_payments'       => 'array',
            'metadata'               => 'array',

            // Kunci API sensitif dienkripsi di database
            'sandbox_server_key'     => 'encrypted',
            'sandbox_client_key'     => 'encrypted',
            'production_server_key'  => 'encrypted',
            'production_client_key'  => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            if ($setting->is_active) {
                static::query()
                    ->where('id', '!=', $setting->id)
                    ->update(['is_active' => false]);
            }
        });
    }

    public function getCurrentServerKeyAttribute(): ?string
    {
        return $this->environment === 'production'
            ? $this->production_server_key
            : $this->sandbox_server_key;
    }

    public function getCurrentClientKeyAttribute(): ?string
    {
        return $this->environment === 'production'
            ? $this->production_client_key
            : $this->sandbox_client_key;
    }

    public function getCurrentMerchantIdAttribute(): ?string
    {
        return $this->environment === 'production'
            ? $this->production_merchant_id
            : $this->sandbox_merchant_id;
    }

    public function isSandbox(): bool
    {
        return $this->environment === 'sandbox';
    }

    public function isProduction(): bool
    {
        return $this->environment === 'production';
    }
}
