<?php

namespace VoltRun\AuthClient\Domain\Contracts;

interface NotificationServiceInterface
{
    public function sendEmail(
        string $to,
        string $templateKey,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): bool;

    public function sendSms(
        string $to,
        string $templateKey,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): bool;

    public function sendPush(
        string $to,
        string $templateKey,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): bool;

    public function sendBulk(array $notifications): array;
}

