<?php

namespace App\Models;

use App\Jobs\ProcessProvisioningJob;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class ProvisioningJob extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'hosting_id',
        'whm_server_id',
        'requested_by',
        'action',
        'status',
        'attempt',
        'idempotency_key',
        'request_payload',
        'response_payload',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $job): void {
            if (blank($job->idempotency_key)) {
                $job->idempotency_key = (string) Str::uuid();
            }
        });
    }

    public function hosting(): BelongsTo
    {
        return $this->belongsTo(Hosting::class);
    }

    public function whmServer(): BelongsTo
    {
        return $this->belongsTo(WhmServer::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public static function enqueue(array $attributes): self
    {
        $hostingId = (int) $attributes['hosting_id'];
        $action = (string) $attributes['action'];
        $requestPayload = Arr::get($attributes, 'request_payload');

        $existing = static::query()
            ->where('hosting_id', $hostingId)
            ->where('action', $action)
            ->whereIn('status', ['queued', 'running'])
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        /** @var self $job */
        $job = static::query()->create([
            'hosting_id' => $hostingId,
            'whm_server_id' => Arr::get($attributes, 'whm_server_id'),
            'requested_by' => Arr::get($attributes, 'requested_by'),
            'action' => $action,
            'status' => 'queued',
            'attempt' => 0,
            'idempotency_key' => Arr::get($attributes, 'idempotency_key', (string) Str::uuid()),
            'request_payload' => $requestPayload,
        ]);

        ProcessProvisioningJob::dispatch($job->id);

        return $job;
    }
}
