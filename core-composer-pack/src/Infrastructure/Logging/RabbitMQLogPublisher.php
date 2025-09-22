<?php
namespace VoltRun\AuthClient\Infrastructure\Logging;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Exchange\AMQPExchangeType;

class RabbitMQLogPublisher
{
    private ?AMQPStreamConnection $connection = null;
    private ?\PhpAmqpLib\Channel\AMQPChannel $channel = null;
    private array $cfg;

    public function __construct()
    {
        $this->cfg = config('authclient.logging.rabbitmq');
    }

    public function publish(array $logData): void
    {
        if (!($this->cfg['enabled'] ?? false)) {
            return;
        }


        try {
            $this->ensureConnection();
            $routingKey = $this->buildRoutingKey($logData);
            $body       = json_encode($logData, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
            $msg = new AMQPMessage($body, [
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                'timestamp'     => time(),
                'content_type'  => 'application/json',
                'app_id'        => $logData['service'] ?? 'unknown',
                'message_id'    => $logData['correlationId'] ?? null,
            ]);

            $this->channel->basic_publish($msg, $this->cfg['exchange'], $routingKey);

            if (!empty($this->cfg['confirm'])) {
                $this->channel->wait_for_pending_acks_returns(3.0);
            }


        } catch (\Throwable $e) {
            $this->handlePublishError($e, $logData);
        }
    }

    private function ensureConnection(): void
    {
        if ($this->connection && $this->connection->isConnected() && $this->channel) {
            return;
        }
        $this->connect();
    }

    private function connect(): void
    {
        try {
            $this->connection = new AMQPStreamConnection(
                $this->cfg['host'],
                $this->cfg['port'],
                $this->cfg['user'],
                $this->cfg['password'],
                $this->cfg['vhost'],
                false,
                'AMQPLAIN',
                null,
                'en_US',
                $this->cfg['connection_timeout'],
                $this->cfg['connection_timeout'],
                null,
                false,
                $this->cfg['heartbeat']
            );

            $this->channel = $this->connection->channel();

            $this->setupExchange();
            $this->setupQueues();

            if (!empty($this->cfg['confirm'])) {
                $this->channel->confirm_select();
                $this->channel->set_ack_handler(function ($m) {
                });
                $this->channel->set_nack_handler(function ($m) {;
                });
                $this->channel->set_return_listener(function ($replyCode, $replyText, $exchange, $routingKey, $msg) {
                });
            }


        } catch (\Throwable $e) {
            throw $e;
        }
    }

    private function setupExchange(): void
    {
        $this->channel->exchange_declare(
            $this->cfg['exchange'],
            AMQPExchangeType::TOPIC,
            false, // passive
            true,  // durable
            false  // auto_delete
        );
    }

    private function setupQueues(): void
    {
        $service = strtolower(config('authclient.logging.service.name', 'unknownservice'));
        $serviceQueue = "logs.{$service}";

        $this->channel->queue_declare($serviceQueue, false, true, false, false);
        $this->channel->queue_bind($serviceQueue, $this->cfg['exchange'], "{$service}.#");

        $this->channel->queue_declare('logs.system', false, true, false, false);
        $this->channel->queue_bind('logs.system', $this->cfg['exchange'], 'system.#');

        $this->channel->queue_declare('critical_logs', false, true, false, false);
        $this->channel->queue_bind('critical_logs', $this->cfg['exchange'], '*.**.error');
        $this->channel->queue_bind('critical_logs', $this->cfg['exchange'], '*.*.*.error');
    }
    /**
     * Routing key üretimi: {service}.{entity}.{action}.{level}
     * Alan yoksa en azından {service}.info üret.
     */
    private function buildRoutingKey(array $log): string
    {
        $service = strtolower($log['service'] ?? 'system');
        $entity  = strtolower($log['entity'] ?? 'general');
        $action  = strtolower(str_replace('_', '.', $log['action'] ?? 'event'));
        $level   = strtolower($log['level'] ?? 'info');

        $rk = "{$service}.{$entity}.{$action}.{$level}";

        return $rk;
    }

    private function handlePublishError(\Throwable $e, array $logData): void
    {

        if (config('authclient.logging.fallback.enabled')) {

        }
    }

    public function __destruct()
    {
        try { $this->channel?->close(); } catch (\Throwable) {}
        try { $this->connection?->close(); } catch (\Throwable) {}
    }
}
