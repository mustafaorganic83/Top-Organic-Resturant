<?php

namespace App\Services\Notifications\Providers;

use App\Services\Notifications\Contracts\MessageResult;
use App\Services\Notifications\Contracts\SmsProvider;
use Illuminate\Support\Facades\Http;
use Throwable;

class TwilioSmsProvider implements SmsProvider
{
    public function __construct(protected array $config) {}

    public function name(): string
    {
        return 'twilio';
    }

    public function send(string $to, string $message, array $context = []): MessageResult
    {
        $sid = $this->config['account_sid'] ?? null;
        $token = $this->config['auth_token'] ?? null;
        $from = $this->config['from'] ?? null;
        if (!$sid || !$token || !$from) {
            return MessageResult::failed('Twilio credentials missing');
        }
        try {
            $resp = Http::asForm()
                ->withBasicAuth($sid, $token)
                ->timeout(15)
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                    'From' => $from,
                    'To' => $to,
                    'Body' => $message,
                ]);
            $data = $resp->json() ?? [];
            if ($resp->successful() && !empty($data['sid'])) {
                return MessageResult::ok($data['sid'], $data);
            }
            return MessageResult::failed($data['message'] ?? 'Twilio request failed', $data);
        } catch (Throwable $e) {
            return MessageResult::failed($e->getMessage());
        }
    }
}
