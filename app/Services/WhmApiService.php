<?php

namespace App\Services;

use App\Models\Hosting;
use App\Models\HostingPlan;
use App\Models\WhmServer;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhmApiService
{
    /**
     * @return array{ok: bool, status: int, data: mixed}
     */
    public function testConnection(WhmServer $server): array
    {
        return $this->request($server, 'version', []);
    }

    public function createAccount(Hosting $hosting, WhmServer $server): array
    {
        $planPackage = $hosting->hostingPlan?->provider_package ?: $hosting->package;

        if (blank($planPackage)) {
            throw new RuntimeException('Provider package tidak ditemukan. Isi Hosting Plan atau package.');
        }

        $params = [
            'domain' => $this->stripScheme($hosting->domain),
            'username' => $hosting->username,
            'password' => $hosting->password,
            'contactemail' => $hosting->email,
            'pkgname' => $planPackage,
            'owner' => $server->default_owner ?: $server->username,
        ];

        return $this->request($server, 'createacct', $params);
    }

    public function suspendAccount(Hosting $hosting, WhmServer $server): array
    {
        return $this->request($server, 'suspendacct', [
            'user' => $hosting->username,
            'reason' => 'Suspended from control panel',
        ]);
    }

    public function unsuspendAccount(Hosting $hosting, WhmServer $server): array
    {
        return $this->request($server, 'unsuspendacct', [
            'user' => $hosting->username,
        ]);
    }

    public function terminateAccount(Hosting $hosting, WhmServer $server): array
    {
        return $this->request($server, 'removeacct', [
            'user' => $hosting->username,
            'keepdns' => 0,
        ]);
    }

    public function changePackage(Hosting $hosting, WhmServer $server, HostingPlan $plan): array
    {
        return $this->request($server, 'changepackage', [
            'user' => $hosting->username,
            'pkg' => $plan->provider_package,
        ]);
    }

    public function resetPassword(Hosting $hosting, WhmServer $server): array
    {
        return $this->request($server, 'passwd', [
            'user' => $hosting->username,
            'pass' => $hosting->password,
            'enabledigest' => 1,
        ]);
    }

    public function syncAccount(Hosting $hosting, WhmServer $server): array
    {
        return $this->request($server, 'accountsummary', [
            'user' => $hosting->username,
        ]);
    }

    /**
     * @return array{ok: bool, status: int, data: mixed}
     */
    protected function request(WhmServer $server, string $command, array $params): array
    {
        $scheme = $server->use_ssl ? 'https' : 'http';
        $host = WhmServer::normalizeHost($server->host);
        $baseUrl = sprintf('%s://%s:%d', $scheme, $host, $server->port);
        $url = $baseUrl . '/json-api/' . $command;

        $response = Http::timeout(config('whm.timeout_seconds'))
            ->connectTimeout(config('whm.connect_timeout_seconds'))
            ->withOptions([
                'verify' => (bool) $server->verify_tls,
            ])
            ->withHeaders([
                'Authorization' => sprintf('whm %s:%s', $server->username, $server->api_token),
                'Accept' => 'application/json',
            ])
            ->get($url, $params);

        return $this->normalizeResponse($response);
    }

    /**
     * @return array{ok: bool, status: int, data: mixed}
     */
    protected function normalizeResponse(Response $response): array
    {
        $payload = $response->json();

        $metadataResult = data_get($payload, 'metadata.result');
        $okFromMetadata = ($metadataResult === 1 || $metadataResult === '1' || $metadataResult === true);
        $okFromVersion = $response->successful() && filled(data_get($payload, 'version'));
        $ok = $response->successful() && ($okFromMetadata || $okFromVersion);

        return [
            'ok' => $ok,
            'status' => $response->status(),
            'data' => $payload,
        ];
    }

    protected function stripScheme(?string $url): string
    {
        $value = trim((string) $url);
        $value = preg_replace('#^https?://#i', '', $value) ?? $value;

        return rtrim($value, '/');
    }
}
