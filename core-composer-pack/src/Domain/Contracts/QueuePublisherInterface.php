<?php

namespace VoltRun\AuthClient\Domain\Contracts;

interface QueuePublisherInterface
{
    public function publishNotification(array $notification): bool;
}
