<?php
use Illuminate\Http\Request;
use VoltRun\AuthClient\Support\InputNormalizer;

if (!function_exists('authclient_payload')) {
    function authclient_payload(Request $req): array {
        return (array)$req->attributes->get(config('authclient.request_attributes.jwt_payload', 'authclient.jwt_payload'), []);
    }
}
if (!function_exists('authclient_sub')) {
    function authclient_sub(Request $req): ?string {
        return $req->attributes->get(config('authclient.request_attributes.jwt_sub', 'authclient.jwt_sub'));
    }
}
if (!function_exists('authclient_jti')) {
    function authclient_jti(Request $req): ?string {
        return $req->attributes->get(config('authclient.request_attributes.jwt_jti', 'authclient.jwt_jti'));
    }
}
if (!function_exists('uuidn')) {
    function uuidn(mixed $v): ?string { return InputNormalizer::uuid($v); }
}
if (!function_exists('strn')) {
    function strn(mixed $v): ?string { return InputNormalizer::string($v); }
}
if (!function_exists('authclient_jwt_decode')) {
    function authclient_jwt_decode(string $jwt): array {
        return \VoltRun\AuthClient\Support\JwtHelper::decodeWithoutVerification($jwt);
    }
}
if (!function_exists('authclient_jwt_user_id')) {
    function authclient_jwt_user_id(string $jwt): ?string {
        return \VoltRun\AuthClient\Support\JwtHelper::extractUserId($jwt);
    }
}
if (!function_exists('authclient_jwt_jti')) {
    function authclient_jwt_jti(string $jwt): ?string {
        return \VoltRun\AuthClient\Support\JwtHelper::extractJti($jwt);
    }
}
if (!function_exists('authclient_generate_service_token')) {
    function authclient_generate_service_token(string $serviceName, array $payload = []): string {
        return \VoltRun\AuthClient\Support\ServiceJwtHelper::generateServiceToken($serviceName, $payload);
    }
}
if (!function_exists('authclient_service_payload')) {
    function authclient_service_payload(Request $req): array {
        return (array)$req->attributes->get('service_jwt_payload', []);
    }
}
if (!function_exists('authclient_service_sub')) {
    function authclient_service_sub(Request $req): ?string {
        return $req->attributes->get('service_jwt_sub');
    }
}
if (!function_exists('authclient_service_iss')) {
    function authclient_service_iss(Request $req): ?string {
        return $req->attributes->get('service_jwt_iss');
    }
}



if (!function_exists('notification_send_email')) {
    function notification_send_email(
        string $to,
        string $templateKey,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): bool {
        return app(\VoltRun\AuthClient\Domain\Contracts\NotificationServiceInterface::class)
            ->sendEmail($to, $templateKey, $data, $service, $language);
    }
}

if (!function_exists('notification_send_sms')) {
    function notification_send_sms(
        string $to,
        string $templateKey,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): bool {
        return app(\VoltRun\AuthClient\Domain\Contracts\NotificationServiceInterface::class)
            ->sendSms($to, $templateKey, $data, $service, $language);
    }
}

if (!function_exists('notification_send_push')) {
    function notification_send_push(
        string $to,
        string $templateKey,
        array $data = [],
        ?string $service = null,
        ?string $language = 'tr'
    ): bool {
        return app(\VoltRun\AuthClient\Domain\Contracts\NotificationServiceInterface::class)
            ->sendPush($to, $templateKey, $data, $service, $language);
    }
}

if (!function_exists('notification_send_bulk')) {
    function notification_send_bulk(array $notifications): array {
        return app(\VoltRun\AuthClient\Domain\Contracts\NotificationServiceInterface::class)
            ->sendBulk($notifications);
    }
}
