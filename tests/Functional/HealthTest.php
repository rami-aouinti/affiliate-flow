<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthTest extends WebTestCase
{
    public function testLivenessEndpoint(): void
    {
        $client = self::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('GET', '/health/live');
        self::assertResponseIsSuccessful();
        self::assertSame('{"status":"up"}', $client->getResponse()->getContent());
    }

    public function testReadinessWithRealDependencies(): void
    {
        $client = self::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('GET', '/health/ready');
        self::assertResponseIsSuccessful();
        self::assertSame('{"status":"up","checks":{"postgres":true,"rabbitmq":true}}', $client->getResponse()->getContent());
    }
}
