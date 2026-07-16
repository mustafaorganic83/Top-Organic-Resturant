<?php

namespace App\Services\Notifications\Contracts;

interface MessageProvider
{
    public function name(): string;

    public function send(string $to, string $message, array $context = []): MessageResult;
}
