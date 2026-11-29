<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use App\Application\Search\SearchProjection;

final class SearchConsumer
{
    public function __construct(
        private readonly SearchProjection $projection,
        private readonly FailureRouter $failureRouter,
        private readonly string $host,
        private readonly string $user,
        private readonly string $password,
        private readonly string $mode = 'live',
    ) {
    }

    /** @return array{processed: int, duplicates: int, failed: int} */
    public function consume(int $limit): array
    {
        if (!in_array($this->mode, ['live', 'shadow'], true)) {
            throw new \RuntimeException('Invalid search mode.');
        }
        $exchangeName = $this->mode === 'shadow' ? 'affiliate.catalog.shadow' : 'affiliate.catalog';
        $queueName = $this->mode === 'shadow' ? 'catalog.shadow.search' : 'catalog.search.v2';
        $connection = new \AMQPConnection([
            'host' => $this->host,
            'login' => $this->user,
            'password' => $this->password,
            'connect_timeout' => 3.0,
            'read_timeout' => 5.0,
        ]);
        $connection->connect();
        $result = ['processed' => 0, 'duplicates' => 0, 'failed' => 0];

        try {
            $channel = new \AMQPChannel($connection);
            $exchange = new \AMQPExchange($channel);
            $exchange->setName($exchangeName);
            $exchange->setType(AMQP_EX_TYPE_TOPIC);
            $exchange->setFlags(AMQP_DURABLE);
            $exchange->declareExchange();
            $queue = new \AMQPQueue($channel);
            $queue->setName($queueName);
            $queue->setFlags(AMQP_DURABLE);
            $queue->declareQueue();
            $queue->bind($exchangeName, 'OfferCreated');
            $queue->bind($exchangeName, 'OfferUpdated');

            for ($i = 0; $i < $limit; ++$i) {
                $message = $queue->get(AMQP_NOPARAM);
                if (!$message) {
                    break;
                }

                $tag = $message->getDeliveryTag();
                try {
                    $event = json_decode($message->getBody(), true, 64, JSON_THROW_ON_ERROR);
                    if (!is_array($event)) {
                        throw new \InvalidArgumentException('Invalid event body.');
                    }

                    if ($this->mode === 'shadow' && ($event['merchantId'] ?? null) !== '00000000-0000-4000-8000-000000000101') {
                        throw new \InvalidArgumentException('Non-shadow merchant.');
                    }
                    if ($this->mode === 'live' && ($event['merchantId'] ?? null) === '00000000-0000-4000-8000-000000000101') {
                        throw new \InvalidArgumentException('Shadow merchant on live exchange.');
                    }
                    $applied = $this->projection->apply($event);
                } catch (\Throwable $exception) {
                    try {
                        $this->failureRouter->route($channel, $message, $queueName, $exception instanceof \InvalidArgumentException || $exception instanceof \JsonException);
                        $queue->ack($tag);
                    } catch (\Throwable) {
                        $queue->nack($tag, AMQP_REQUEUE);
                        ++$result['failed'];
                        break;
                    }

                    ++$result['failed'];
                    continue;
                }

                $queue->ack($tag);
                ++$result[$applied ? 'processed' : 'duplicates'];
            }
        } finally {
            $connection->disconnect();
        }

        return $result;
    }
}
