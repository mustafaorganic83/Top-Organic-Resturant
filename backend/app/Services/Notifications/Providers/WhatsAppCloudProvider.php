<?php

namespace App\Services\Notifications\Providers;

use App\Services\Notifications\Contracts\MessageResult;
use App\Services\Notifications\Contracts\WhatsAppProvider;
use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsAppCloudProvider implements WhatsAppProvider
{
    public function __construct(protected array $config) {}

    public function name(): string
    {
        return 'whatsapp_cloud';
    }

    public function send(string $to, string $message, array $context = []): MessageResult
    {
        $token = $this->config['access_token'] ?? null;
        $phoneId = $this->config['phone_number_id'] ?? null;
        $version = $this->config['api_version'] ?? 'v19.0';
        if (!$token || !$phoneId) {
            return MessageResult::failed('WhatsApp Cloud credentials missing');
        }
        try {
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => preg_replace('/[^0-9]/', '', $to),
                'type' => 'text',
                'text' => ['preview_url' => false, 'body' => $message],
            ];
            $resp = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", $payload);
            $data = $resp->json() ?? [];
            if ($resp->successful() && !empty($data['messages'][0]['id'])) {
                return MessageResult::ok($data['messages'][0]['id'], $data);
            }
            return MessageResult::failed($data['error']['message'] ?? 'WhatsApp request failed', $data);
        } catch (Throwable $e) {
            return MessageResult::failed($e->getMessage());
        }
    }
}
