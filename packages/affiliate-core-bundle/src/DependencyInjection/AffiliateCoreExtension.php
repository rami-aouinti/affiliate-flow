<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\DependencyInjection;

use AffiliateFlow\Core\Exception\ApiExceptionSubscriber;
use AffiliateFlow\Core\Health\HealthChecks;
use AffiliateFlow\Core\Http\HttpClientFactory;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

final class AffiliateCoreExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $container->register(ApiExceptionSubscriber::class)->addTag('kernel.event_subscriber');
        $container->register(HealthChecks::class)->setPublic(true);
        $container->register(HttpClientFactory::class)->setPublic(true);
        $container->register(\AffiliateFlow\Core\Infrastructure\Time\SystemClock::class);
        $container->setAlias(\AffiliateFlow\Core\Application\Port\Clock::class,\AffiliateFlow\Core\Infrastructure\Time\SystemClock::class);
        $container->register(\AffiliateFlow\Core\Infrastructure\Time\SystemSleeper::class);
        $container->setAlias(\AffiliateFlow\Core\Application\Port\Sleeper::class,\AffiliateFlow\Core\Infrastructure\Time\SystemSleeper::class);
        $container->register(\AffiliateFlow\Core\Domain\Resilience\ExponentialBackoff::class);
        $container->register(\AffiliateFlow\Core\Application\Resilience\RetryExecutor::class)->setAutowired(true)->setPublic(true);
        $container->register(\AffiliateFlow\Core\Application\Resilience\CircuitBreaker::class)->setAutowired(true)->setPublic(true);
    }
}
