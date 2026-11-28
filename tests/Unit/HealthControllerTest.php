<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Health\DependencyProbeInterface;
use App\Presentation\Http\HealthController;
use PHPUnit\Framework\TestCase;

final class HealthControllerTest extends TestCase
{
    public function testLiveness(): void
    {
        self::assertSame(200, (new HealthController())->live()->getStatusCode());
    }

    public function testReadinessFailure(): void
    {
        $probe = $this->createStub(DependencyProbeInterface::class);
        $probe->method('check')->willReturn(['postgres' => true, 'rabbitmq' => false]);
        self::assertSame(503, (new HealthController())->ready($probe)->getStatusCode());
    }

    public function testReadinessSuccess(): void
    {
        $probe = $this->createStub(DependencyProbeInterface::class);
        $probe->method('check')->willReturn(['postgres' => true, 'rabbitmq' => true]);
        self::assertSame(200, (new HealthController())->ready($probe)->getStatusCode());
    }
}
