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
    ) {
    }

    /** @return array{processed: int, duplicates: int, failed: int} */
    public function consume(int $limit): array
    {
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
            $exchange->setName('affiliate.catalog');
            $exchange->setType(AMQP_EX_TYPE_TOPIC);
            $exchange->setFlags(AMQP_DURABLE);
            $exchange->declareExchange();
            $queue = new \AMQPQueue($channel);
            $queue->setName('catalog.search');
            $queue->setFlags(AMQP_DURABLE);
            $queue->declareQueue();
            $queue->bind('affiliate.catalog', 'OfferCreated');
            $queue->bind('affiliate.catalog', 'OfferUpdated');

            for ($i = 0; $i < $limit; ++$i) {
                $message = $queue->get(AMQP_NOPARAM);
                if (null === $message) {
                    break;
                }

                $tag = $message->getDeliveryTag();
                try {
                    $event = json_decode($message->getBody(), true, 64, JSON_THROW_ON_ERROR);
                    if (!is_array($event)) {
                        throw new \InvalidArgumentException('Invalid event body.');
                    }

                    $applied = $this->projection->apply($event);
                } catch (\Throwable $exception) {
                    try {
                        $this->failureRouter->route($channel, $message, 'catalog.search', $exception instanceof \InvalidArgumentException || $exception instanceof \JsonException);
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
