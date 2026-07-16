<?php

namespace App\Services\Notifications\Providers;

use App\Services\Notifications\Contracts\MessageResult;
use App\Services\Notifications\Contracts\SmsProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogSmsProvider implements SmsProvider
{
    public function name(): string
    {
        return 'log';
    }

    public function send(string $to, string $message, array $context = []): MessageResult
    {
        $ref = 'log-sms-'.Str::random(10);
        Log::channel(config('integrations.log_channel', 'stack'))
            ->info('SMS', ['to' => $to, 'message' => $message, 'ref' => $ref, 'context' => $context]);
        return MessageResult::ok($ref, ['driver' => 'log', 'to' => $to]);
    }
}
