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

    public function publish(string $id, string $type, string $payload, bool $live = false): void
    {
        $event = json_decode($payload, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($event) || ($event['eventId'] ?? null) !== $id || ($event['type'] ?? null) !== $type
            || !in_array($type, ['OfferCreated','OfferUpdated'], true)
            || ($event['schemaVersion'] ?? null) !== 1
            || !\AffiliateFlow\Core\EventIdentifier::valid($event['merchantId'] ?? null)
            || $live === (($event['merchantId'] ?? null) === '00000000-0000-4000-8000-000000000101')) {
            throw new \RuntimeException('Invalid catalog event or publication mode.');
        }
        $exchangeName = $live ? 'affiliate.catalog' : 'affiliate.catalog.shadow';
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
            $exchange->setName($exchangeName);
            $exchange->setType(AMQP_EX_TYPE_TOPIC);
            $exchange->setFlags(AMQP_DURABLE);
            $exchange->declareExchange();

            foreach ($live ? ['catalog.search','catalog.search.v2'] : ['catalog.shadow.audit'] as $name) {
                $queue = new \AMQPQueue($channel);
                $queue->setName($name);
                $queue->setFlags(AMQP_DURABLE);
                $queue->declareQueue();
                $queue->bind($exchangeName, 'OfferCreated');
                $queue->bind($exchangeName, 'OfferUpdated');
            }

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
