<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

final class FailureRouter
{
    public const MAX_RETRIES = 3;

    public static function destination(string $queue, int $attempt, bool $permanent): string
    {
        return $permanent || $attempt >= self::MAX_RETRIES ? $queue.'.dead' : $queue.'.retry';
    }

    public function route(\AMQPChannel $channel, \AMQPEnvelope $message, string $queue, bool $permanent): void
    {
        $headers = $message->getHeaders();
        $attempt = max(0, (int) ($headers['x-affiliate-attempt'] ?? 0));
        $destination = self::destination($queue, $attempt, $permanent);
        $dead = new \AMQPQueue($channel);
        $dead->setName($queue.'.dead');
        $dead->setFlags(AMQP_DURABLE);
        $dead->declareQueue();
        $retry = new \AMQPQueue($channel);
        $retry->setName($queue.'.retry');
        $retry->setFlags(AMQP_DURABLE);
        $retry->setArguments([
            'x-message-ttl' => 10000,
            'x-dead-letter-exchange' => '',
            'x-dead-letter-routing-key' => $queue,
        ]);
        $retry->declareQueue();

        $exchange = new \AMQPExchange($channel);
        $exchange->setName('');
        $confirmed = false;
        $returned = false;
        $channel->confirmSelect();
        $channel->setConfirmCallback(
            static function () use (&$confirmed): bool {
                $confirmed = true;

                return false;
            },
            static function (): bool {
                throw new \RuntimeException('Failure routing not confirmed.');
            },
        );
        $channel->setReturnCallback(static function () use (&$returned): void {
            $returned = true;
        });
        $exchange->publish($message->getBody(), $destination, AMQP_MANDATORY, [
            'delivery_mode' => 2,
            'content_type' => 'application/json',
            'headers' => ['x-affiliate-attempt' => $attempt + 1],
        ]);
        $channel->waitForConfirm(5.0);
        if (!$confirmed || $returned) {
            throw new \RuntimeException('Failed message not durably routed.');
        }
    }
}
