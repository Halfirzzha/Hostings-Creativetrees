<?php

namespace App\Events;

use App\Models\Hosting;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HostingChanged implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public array $hosting,
        public string $action,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('hostings');
    }

    public function broadcastAs(): string
    {
        return 'hosting.changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'hosting' => $this->hosting,
        ];
    }

    public static function fromModel(Hosting $hosting, string $action): self
    {
        return new self(
            hosting: $hosting->only([
                'id',
                'name',
                'domain',
                'access_cpanel',
                'ip_address',
                'status',
                'updated_at',
            ]),
            action: $action,
        );
    }
}
