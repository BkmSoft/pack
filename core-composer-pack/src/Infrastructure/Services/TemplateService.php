<?php

namespace VoltRun\AuthClient\Infrastructure\Services;

use RuntimeException;
use VoltRun\AuthClient\Domain\Contracts\TemplateServiceInterface;

class TemplateService implements TemplateServiceInterface
{
    private array $templates;

    public function __construct(array $extraTemplates = [])
    {
        $this->templates = array_replace_recursive(self::defaultTemplates(), $extraTemplates);
    }

    public function renderTemplate(
        string $key,
        string $type,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): array {
        $tpl = $this->getTemplate($key, $type, $service, $language);

        if ($tpl === null) {
            throw new RuntimeException("Template not found: key={$key}, type={$type}, lang={$language}");
        }

        // HTML template dosyasını yükle
        if ($key === 'email_verification' && $type === 'email') {
            $htmlContent = $this->loadHtmlTemplate($data);

            return [
                'subject' => 'E-posta Adresinizi Doğrulayın',
                'content' => $htmlContent,
            ];
        }

        // Diğer template'ler için eski yöntem
        $replacements = [];
        foreach ($data as $k => $v) {
            $replacements['{' . $k . '}'] = (string)$v;
        }

        $subject = $tpl['subject'] ? strtr($tpl['subject'], $replacements) : null;
        $content = $tpl['content'] ? strtr($tpl['content'], $replacements) : null;

        return [
            'subject' => $subject,
            'content' => $content,
        ];
    }

    private function loadHtmlTemplate(array $data): string
    {
        // Template dosyasının yolu
        $templatePath = __DIR__ . '/../../../templates/email/email_verification.html';

        if (!file_exists($templatePath)) {
            // Dosya yoksa basit HTML döndür
            return $this->getFallbackHtml($data);
        }

        // HTML içeriğini yükle
        $html = file_get_contents($templatePath);

        // Placeholder'ları değiştir
        $replacements = [
            '{{name}}' => $data['name'] ?? '',
            '{{verification_link}}' => $data['verification_link'] ?? '#',
            '{{merchant_id}}' => $data['merchant_id'] ?? '',
        ];

        foreach ($replacements as $placeholder => $value) {
            $html = str_replace($placeholder, $value, $html);
        }

        return $html;
    }

    private function getFallbackHtml(array $data): string
    {
        $name = htmlspecialchars($data['name'] ?? 'Kullanıcı');
        $link = htmlspecialchars($data['verification_link'] ?? '#');

        return <<<HTML
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-posta Doğrulama</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: white; padding: 40px; border-radius: 10px;">
        <h1 style="color: #333;">E-posta Adresinizi Doğrulayın!</h1>
        <p>Merhaba {$name},</p>
        <p>Hesabınızı aktifleştirmek için lütfen aşağıdaki butona tıklayın:</p>
        <div style="text-align: center; margin: 30px 0;">
            <a href="{$link}" style="background: #667eea; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
                E-posta Adresini Doğrula
            </a>
        </div>
        <p style="color: #666; font-size: 14px;">
            Butona tıklayamıyorsanız, aşağıdaki linki kopyalayıp tarayıcınıza yapıştırın:<br>
            <a href="{$link}" style="color: #667eea;">{$link}</a>
        </p>
    </div>
</body>
</html>
HTML;
    }

    public function getTemplate(
        string $key,
        string $type,
        ?string $service = null,
        ?string $language = 'tr'
    ): ?array {
        $type = $type ?: 'email';
        $language = $language ?: 'tr';
        $service = $service ?: config('app.service_name', 'auth-service');

        $hit = $this->templates[$type][$language][$service][$key] ?? null;

        if ($hit === null) {
            $hit = $this->templates[$type][$language]['global'][$key] ?? null;
        }

        return $hit ? [
            'key' => $key,
            'type' => $type,
            'service' => $service,
            'language' => $language,
            'subject' => $hit['subject'] ?? null,
            'content' => $hit['content'] ?? null,
            'variables' => $hit['variables'] ?? [],
        ] : null;
    }

    public function validateTemplate(string $key, string $type, array $data = []): array
    {
        $tpl = $this->getTemplate($key, $type, null, 'tr');
        if ($tpl === null) {
            return ['ok' => false, 'missing' => [], 'message' => 'Template not found'];
        }

        $vars = $tpl['variables'] ?? [];
        $missing = [];
        foreach ($vars as $v) {
            if (!array_key_exists($v, $data)) {
                $missing[] = $v;
            }
        }

        return ['ok' => empty($missing), 'missing' => $missing, 'message' => null];
    }

    private static function defaultTemplates(): array
    {
        return [
            'email' => [
                'tr' => [
                    'auth-service' => [
                        'email_verification' => [
                            'subject' => 'E-posta Doğrulama',
                            'content' => 'HTML template will be used',
                            'variables' => ['name', 'verification_link', 'merchant_id'],
                        ],
                    ],
                    'global' => [
                        'email_verification' => [
                            'subject' => 'E-posta Doğrulama',
                            'content' => 'HTML template will be used',
                            'variables' => ['verification_link'],
                        ],
                    ],
                ],
            ],
        ];
    }
}