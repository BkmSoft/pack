<?php

namespace VoltRun\AuthClient\Domain\Contracts;

interface TemplateServiceInterface
{
    public function getTemplate(
        string $key,
        string $type,
        ?string $service = null,
        ?string $language = 'tr'
    ): ?array;

    public function renderTemplate(
        string $key,
        string $type,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): array;

    public function validateTemplate(string $key, string $type, array $data = []): array;
}

