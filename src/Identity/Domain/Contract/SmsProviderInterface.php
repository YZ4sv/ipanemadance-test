<?php

namespace Src\Identity\Domain\Contract;

interface SmsProviderInterface
{
    public function name(): string;

    /**
     * @return array{http_status: int|null, payload: array<string, mixed>}
     */
    public function send(string $phone, string $message): array;
}
