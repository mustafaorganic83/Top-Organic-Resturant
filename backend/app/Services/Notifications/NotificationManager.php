<?php

namespace App\Services\Notifications;

use App\Models\IntegrationSetting;
use App\Models\NotificationLog;
use App\Services\Notifications\Contracts\MessageProvider;
use App\Services\Notifications\Contracts\MessageResult;
use App\Services\Notifications\Providers\LogSmsProvider;
use App\Services\Notifications\Providers\LogWhatsAppProvider;
use App\Services\Notifications\Providers\TwilioSmsProvider;
use App\Services\Notifications\Providers\WhatsAppCloudProvider;
use InvalidArgumentException;

class NotificationManager
{
    public function sendWhatsApp(int $restaurantId, string $to, string $message, array $meta = []): MessageResult
    {
        return $this->dispatch($restaurantId, IntegrationSetting::CHANNEL_WHATSAPP, $to, $message, $meta);
    }

    public function sendSms(int $restaurantId, string $to, string $message, array $meta = []): MessageResult
    {
        return $this->dispatch($restaurantId, IntegrationSetting::CHANNEL_SMS, $to, $message, $meta);
    }

    public function dispatch(int $restaurantId, string $channel, string $to, string $message, array $meta = []): MessageResult
    {
        $setting = IntegrationSetting::where('restaurant_id', $restaurantId)
            ->where('channel', $channel)->first();

        $event = $meta['event'] ?? 'manual';
        if ($setting && !$setting->isEventEnabled($event)) {
            return MessageResult::failed('event disabled');
        }

        [$providerName, $config] = $this->resolveConfig($channel, $setting);
        $provider = $this->makeProvider($channel, $providerName, $config);

        $log = NotificationLog::create([
            'restaurant_id' => $restaurantId,
            'branch_id' => $meta['branch_id'] ?? null,
            'channel' => $channel,
            'provider' => $providerName,
            'event' => $event,
            'recipient' => $to,
            'template' => $meta['template'] ?? null,
            'message' => $message,
            'status' => NotificationLog::STATUS_PENDING,
            'related_type' => $meta['related_type'] ?? null,
            'related_id' => $meta['related_id'] ?? null,
            'payload' => $meta['payload'] ?? null,
        ]);

        $result = $provider->send($to, $message, $meta);
        $log->update([
            'status' => $result->success ? NotificationLog::STATUS_SENT : NotificationLog::STATUS_FAILED,
            'reference' => $result->reference,
            'response' => $result->response,
            'error' => $result->error,
            'sent_at' => $result->success ? now() : null,
        ]);
        return $result;
    }

    protected function resolveConfig(string $channel, ?IntegrationSetting $setting): array
    {
        if ($setting && $setting->is_active && $setting->provider) {
            $cfg = $setting->config ?? [];
            return [$setting->provider, $cfg];
        }
        $defaultProvider = config("integrations.$channel.default", 'log');
        return [$defaultProvider, config("integrations.$channel.providers.$defaultProvider", [])];
    }

    protected function makeProvider(string $channel, string $name, array $config): MessageProvider
    {
        return match ([$channel, $name]) {
            ['whatsapp', 'log'] => new LogWhatsAppProvider(),
            ['whatsapp', 'whatsapp_cloud'] => new WhatsAppCloudProvider($config),
            ['sms', 'log'] => new LogSmsProvider(),
            ['sms', 'twilio'] => new TwilioSmsProvider($config),
            default => throw new InvalidArgumentException("Unsupported $channel provider: $name"),
        };
    }
}
