<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

final class CatalogPublisher
{
    public function __construct(
        private readonly string $host,
        private readonly string $user,
        private readonly string $password,
    ) {
    }

    public function publish(string $id, string $type, string $payload): void
    {
        $connection = new \AMQPConnection([
            'host' => $this->host,
            'login' => $this->user,
            'password' => $this->password,
            'connect_timeout' => 3.0,
            'read_timeout' => 5.0,
            'write_timeout' => 5.0,
        ]);
        $connection->connect();

        try {
            $channel = new \AMQPChannel($connection);
            $exchange = new \AMQPExchange($channel);
            $exchange->setName('affiliate.catalog.shadow');
            $exchange->setType(AMQP_EX_TYPE_TOPIC);
            $exchange->setFlags(AMQP_DURABLE);
            $exchange->declareExchange();

            $queue = new \AMQPQueue($channel);
            $queue->setName('catalog.shadow.audit');
            $queue->setFlags(AMQP_DURABLE);
            $queue->declareQueue();
            $queue->bind('affiliate.catalog.shadow', 'OfferCreated');
            $queue->bind('affiliate.catalog.shadow', 'OfferUpdated');

            $confirmed = false;
            $returned = false;
            $channel->confirmSelect();
            $channel->setConfirmCallback(
                static function () use (&$confirmed): bool {
                    $confirmed = true;

                    return false;
                },
                static function (): bool {
                    throw new \RuntimeException('Broker negatively acknowledged event.');
                },
            );
            $channel->setReturnCallback(static function () use (&$returned): void {
                $returned = true;
            });
            $exchange->publish($payload, $type, AMQP_MANDATORY, [
                'delivery_mode' => 2,
                'content_type' => 'application/json',
                'message_id' => $id,
                'type' => $type,
            ]);
            $channel->waitForConfirm(5.0);
            if (!$confirmed || $returned) {
                throw new \RuntimeException('Event not confirmed or unroutable.');
            }
        } finally {
            $connection->disconnect();
        }
    }
}
