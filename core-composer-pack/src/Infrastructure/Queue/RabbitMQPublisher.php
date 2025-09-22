<?php

namespace VoltRun\AuthClient\Infrastructure\Queue;

use VoltRun\AuthClient\Domain\Contracts\QueuePublisherInterface;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Illuminate\Support\Facades\Log;

class RabbitMQPublisher implements QueuePublisherInterface
{
    private ?AMQPStreamConnection $connection = null;
    private ?\PhpAmqpLib\Channel\AMQPChannel $channel = null;

    public function __construct(
        private array $config
    ) {}

    public function publishNotification(array $notification): bool
    {
        try {
            $this->ensureConnection();

            $message = new AMQPMessage(
                json_encode($notification),
                [
                    'delivery_mode' => 2, // Make message persistent
                    'content_type' => 'application/json',
                    'timestamp' => time()
                ]
            );

            $this->channel->basic_publish(
                $message,
                '',
                $this->config['queue']
            );



            return true;
        } catch (\Exception $e) {
            Log::error('Failed to publish notification to RabbitMQ', [
                'error' => $e->getMessage(),
                'notification' => $notification
            ]);
            return false;
        }
    }

    private function ensureConnection(): void
    {
        if ($this->connection === null) {
            $this->connection = new AMQPStreamConnection(
                $this->config['host'],
                $this->config['port'],
                $this->config['user'],
                $this->config['password'],
                $this->config['vhost']
            );
        }

        if ($this->channel === null) {
            $this->channel = $this->connection->channel();
            $this->channel->queue_declare(
                $this->config['queue'],
                false, // passive
                true,  // durable
                false, // exclusive
                false  // auto_delete
            );
        }
    }

    public function __destruct()
    {
        if ($this->channel) {
            $this->channel->close();
        }
        if ($this->connection) {
            $this->connection->close();
        }
    }
}

