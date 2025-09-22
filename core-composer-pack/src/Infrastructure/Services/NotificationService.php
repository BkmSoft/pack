<?php

namespace VoltRun\AuthClient\Infrastructure\Services;

use VoltRun\AuthClient\Domain\Contracts\NotificationServiceInterface;
use VoltRun\AuthClient\Domain\Contracts\TemplateServiceInterface;
use VoltRun\AuthClient\Domain\Contracts\QueuePublisherInterface;
use Illuminate\Support\Facades\Log;

class NotificationService implements NotificationServiceInterface
{
    public function __construct(
        private TemplateServiceInterface $templateService,
        private QueuePublisherInterface $queuePublisher
    ) {}

    public function sendEmail(
        string $to,
        string $templateKey,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): bool {
        try {
            $template = $this->templateService->renderTemplate(
                $templateKey,
                'email',
                $data,
                $service ?? $this->getCurrentService(),
                $language
            );

            $notification = [
                'id' => uniqid('notif_', true),
                'type' => 'email',
                'to' => $to,
                'subject' => $template['subject'],
                'content' => $template['content'],
                'template_key' => $templateKey,
                'service' => $service ?? $this->getCurrentService(),
                'language' => $language,
                'data' => $data,
                'status' => 'pending',
                'created_at' => now()->toISOString(),
                'scheduled_at' => now()->toISOString()
            ];

            $success = $this->queuePublisher->publishNotification($notification);

            if ($success) {
                Log::info('Email notification queued', [
                    'to' => $to,
                    'template' => $templateKey,
                    'service' => $service
                ]);
            }

            return $success;
        } catch (\Exception $e) {
            Log::error('Failed to send email notification', [
                'to' => $to,
                'template' => $templateKey,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    public function sendSms(
        string $to,
        string $templateKey,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): bool {
        try {
            $template = $this->templateService->renderTemplate(
                $templateKey,
                'sms',
                $data,
                $service ?? $this->getCurrentService(),
                $language
            );

            $notification = [
                'id' => uniqid('notif_', true),
                'type' => 'sms',
                'to' => $to,
                'content' => $template['content'],
                'template_key' => $templateKey,
                'service' => $service ?? $this->getCurrentService(),
                'language' => $language,
                'data' => $data,
                'status' => 'pending',
                'created_at' => now()->toISOString(),
                'scheduled_at' => now()->toISOString()
            ];

            $success = $this->queuePublisher->publishNotification($notification);

            if ($success) {
                Log::info('SMS notification queued', [
                    'to' => $to,
                    'template' => $templateKey,
                    'service' => $service
                ]);
            }

            return $success;
        } catch (\Exception $e) {
            Log::error('Failed to send SMS notification', [
                'to' => $to,
                'template' => $templateKey,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    public function sendPush(
        string $to,
        string $templateKey,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): bool {
        // Push notification implementation
        return true;
    }

    public function sendBulk(array $notifications): array
    {
        $results = [];

        foreach ($notifications as $notification) {
            $type = $notification['type'] ?? 'email';
            $method = 'send' . ucfirst($type);

            if (method_exists($this, $method)) {
                $results[] = $this->$method(
                    $notification['to'],
                    $notification['template'],
                    $notification['data'] ?? [],
                    $notification['service'] ?? null,
                    $notification['language'] ?? 'tr'
                );
            }
        }

        return $results;
    }

    private function getCurrentService(): string
    {
        return config('app.service_name', 'auth-service');
    }
}