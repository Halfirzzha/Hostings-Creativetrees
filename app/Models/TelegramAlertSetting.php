<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramAlertSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'is_active',
        'bot_token',
        'chat_id',
        'alert_on_webhook_failed',
        'alert_on_provisioning_failed',
        'alert_on_go_live_check_failed',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'alert_on_webhook_failed' => 'boolean',
            'alert_on_provisioning_failed' => 'boolean',
            'alert_on_go_live_check_failed' => 'boolean',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            if ($setting->is_active) {
                static::query()->where('id', '!=', $setting->id)->update(['is_active' => false]);
            }
        });
    }
}
