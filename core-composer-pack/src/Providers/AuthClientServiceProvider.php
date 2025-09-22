<?php
namespace VoltRun\AuthClient\Providers;

use GuzzleHttp\Client;
use Illuminate\Support\ServiceProvider;
use VoltRun\AuthClient\Domain\Contracts\{
    AuthorizationGatewayInterface,
    JwtVerifierInterface,
    TokenStoreInterface,
    PasswordHasherInterface,
    DataHasherInterface,
    CryptoInterface,
    LogServiceInterface,
    NotificationServiceInterface,
    TemplateServiceInterface,
    QueuePublisherInterface
};
use VoltRun\AuthClient\Http\Middleware\{AuthorizePermission, AuthenticateJwt, AuthenticateServiceJwt, RequestLoggingMiddleware, CorrelationIdMiddleware};
use VoltRun\AuthClient\Infrastructure\Authorization\HttpAuthorizationGateway;
use VoltRun\AuthClient\Infrastructure\Authorization\RedisAuthorizationCache;
use VoltRun\AuthClient\Infrastructure\Jwt\FirebaseJwtVerifier;
use VoltRun\AuthClient\Infrastructure\TokenStore\RedisTokenStore;
use VoltRun\AuthClient\Infrastructure\Security\{
    Argon2idPasswordHasher, HmacDataHasher, SodiumCrypto
};
use VoltRun\AuthClient\Infrastructure\Logging\{LogService, RabbitMQLogPublisher, LogFormatter, LogSampler};
use VoltRun\AuthClient\Infrastructure\Services\{NotificationService, TemplateService};
use VoltRun\AuthClient\Infrastructure\Queue\RabbitMQPublisher;

class AuthClientServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/authclient.php', 'authclient');
        $this->mergeConfigFrom(__DIR__.'/../../config/security.php',   'security');
        $this->mergeConfigFrom(__DIR__ . '/../../config/logging.php', 'authclient.logging');

        $this->app->singleton(JwtVerifierInterface::class, function ($app) {
            return new FirebaseJwtVerifier($app['config']['authclient']);
        });

        $this->app->singleton(TokenStoreInterface::class, function ($app) {
            $cfg = $app['config']['authclient'];
            $ts = $cfg['token_store'] ?? [];
            $prefix      = (string)($ts['prefix'] ?? ($cfg['redis_prefix'] ?? 'authclient:token:'));
            $accessTtl   = (int)   ($ts['access_ttl'] ?? 1800);
            $refreshTtl  = (int)   ($ts['refresh_ttl'] ?? 86400);

            return new RedisTokenStore(
                $prefix,
                $app['cache.store'],
                $accessTtl,
                $refreshTtl
            );
        });

        $this->app->singleton(PasswordHasherInterface::class, fn($app) => new Argon2idPasswordHasher($app['config']['security']));
        $this->app->singleton(DataHasherInterface::class,     fn($app) => new HmacDataHasher($app['config']['security']));
        $this->app->singleton(CryptoInterface::class,         fn($app) => new SodiumCrypto($app['config']['security']));

        $this->app->singleton('authclient.facade', function () {
            return new class {
                public function payload($req = null){ return authclient_payload($req); }
                public function sub($req = null){ return authclient_sub($req); }
                public function jti($req = null){ return authclient_jti($req); }
            };
        });

        $this->app->singleton(RedisAuthorizationCache::class, function ($app) {
            $authz = $app['config']['authclient']['authorization'] ?? [];
            $prefix = (string)($authz['redis_prefix'] ?? 'authz:');
            return new RedisAuthorizationCache($app['cache.store'], $prefix);
        });

        $this->app->singleton(AuthorizationGatewayInterface::class, function ($app) {
            $authz   = $app['config']['authclient']['authorization'] ?? [];
            $baseUrl = $authz['base_url'] ?? null;

            $http = null;
            if ($baseUrl) {
                $http = new Client(['timeout' => 0.25]);
            }

            return new HttpAuthorizationGateway(
                cache:    $app->make(RedisAuthorizationCache::class),
                http:     $http,
                baseUrl:  $baseUrl ?: null,
                redisTtl: (int)($authz['redis_ttl'] ?? 1800),
                lruTtl:   (int)($authz['lru_ttl']   ?? 60),
            );
        });

        $this->app->singleton(LogFormatter::class);
        $this->app->singleton(RabbitMQLogPublisher::class);
        $this->app->singleton(LogSampler::class);
        $this->app->singleton(LogServiceInterface::class, LogService::class);

        // Gerçek RabbitMQ Publisher
        $this->app->singleton(QueuePublisherInterface::class, function ($app) {
            $config = [
                'host' => env('RABBITMQ_HOST', 'localhost'),
                'port' => env('RABBITMQ_PORT', 5672),
                'user' => env('RABBITMQ_USER', 'guest'),
                'password' => env('RABBITMQ_PASSWORD', 'guest'),
                'vhost' => env('RABBITMQ_VHOST', '/'),
                'queue' => env('RABBITMQ_QUEUE', 'notifications')
            ];

            return new RabbitMQPublisher($config);
        });

        // Mevcut TemplateService kullan
        $this->app->singleton(TemplateServiceInterface::class, function ($app) {
            return new TemplateService();
        });

        $this->app->singleton(NotificationServiceInterface::class, function ($app) {
            return new NotificationService(
                $app->make(TemplateServiceInterface::class),
                $app->make(QueuePublisherInterface::class)
            );
        });
    }

    public function boot(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/authclient.php', 'authclient');

        require_once __DIR__ . '/../Support/helpers.php';

        $this->publishes([
            __DIR__.'/../../config/authclient.php' => config_path('authclient.php'),
            __DIR__.'/../../config/security.php'   => config_path('security.php'),
            __DIR__ . '/../../config/logging.php' => config_path('authclient/logging.php'),
        ], 'config');

        if (method_exists($this->app['router'], 'aliasMiddleware')) {
            $this->app['router']->aliasMiddleware('authclient.jwt', AuthenticateJwt::class);
            $this->app['router']->aliasMiddleware('authclient.service_jwt', AuthenticateServiceJwt::class);
            $this->app['router']->aliasMiddleware('authorize.permission', AuthorizePermission::class);
        }

        if (config('authclient.logging.enabled', true) && config('authclient.logging.middleware.enabled', true)) {
            $this->app['router']->pushMiddlewareToGroup('api', CorrelationIdMiddleware::class);
            $this->app['router']->pushMiddlewareToGroup('web', CorrelationIdMiddleware::class);

            $this->app['router']->pushMiddlewareToGroup('api', RequestLoggingMiddleware::class);
            $this->app['router']->pushMiddlewareToGroup('web', RequestLoggingMiddleware::class);
        }
    }
}