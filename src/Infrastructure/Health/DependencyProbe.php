<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

use Doctrine\DBAL\Connection;

final class DependencyProbe implements DependencyProbeInterface
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $rabbitHost,
        private readonly string $rabbitUser,
        private readonly string $rabbitPassword,
    ) {
    }

    public function check(): array
    {
        $postgres = false;
        $rabbitmq = false;

        try {
            $postgres = 1 === (int) $this->connection->fetchOne('SELECT 1');
        } catch (\Exception) {
            // Do not expose credentials or connection details.
        }

        try {
            $broker = new \AMQPConnection([
                'host' => $this->rabbitHost,
                'login' => $this->rabbitUser,
                'password' => $this->rabbitPassword,
                'connect_timeout' => 1.0,
                'read_timeout' => 1.0,
                'write_timeout' => 1.0,
            ]);
            $rabbitmq = $broker->connect();
            if ($rabbitmq) {
                $broker->disconnect();
            }
        } catch (\Exception) {
            $rabbitmq = false;
        }

        return ['postgres' => $postgres, 'rabbitmq' => $rabbitmq];
    }
}
