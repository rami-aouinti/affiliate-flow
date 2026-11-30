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
        $config=$this->processConfiguration(new Configuration(),$configs);
        if ($config['problem_details']) {
            $container->register(ApiExceptionSubscriber::class)->addTag('kernel.event_subscriber');
        }
        if ($config['observability']['logging'] || $config['observability']['tracing']) {
            $container->register('affiliate_core.monolog',\Monolog\Logger::class)
                ->setFactory([\AffiliateFlow\Core\Infrastructure\Logging\MonologFactory::class,'create'])
                ->setArguments([$config['observability']['service_name']]);
            $container->register(\AffiliateFlow\Core\Infrastructure\Observability\PsrLoggerAdapter::class)
                ->setArguments([new \Symfony\Component\DependencyInjection\Reference('affiliate_core.monolog')]);
            $container->register(\AffiliateFlow\Core\Infrastructure\Observability\RequestTelemetrySubscriber::class)
                ->setArguments([new \Symfony\Component\DependencyInjection\Reference(\AffiliateFlow\Core\Infrastructure\Observability\PsrLoggerAdapter::class),$config['observability']['service_name'],$config['observability']['tracing']])
                ->addTag('kernel.event_subscriber');
        }
        $container->register(HealthChecks::class)->setPublic(true);
        $container->register(HttpClientFactory::class)->setPublic(true);
        $container->register(\AffiliateFlow\Core\Infrastructure\Time\SystemClock::class);
        $container->setAlias(\AffiliateFlow\Core\Application\Port\Clock::class,\AffiliateFlow\Core\Infrastructure\Time\SystemClock::class);
        $container->register(\AffiliateFlow\Core\Infrastructure\Time\SystemSleeper::class);
        $container->setAlias(\AffiliateFlow\Core\Application\Port\Sleeper::class,\AffiliateFlow\Core\Infrastructure\Time\SystemSleeper::class);
        $container->register(\AffiliateFlow\Core\Domain\Resilience\ExponentialBackoff::class)
            ->setArguments([$config['resilience']['initial_delay_ms'],$config['resilience']['max_delay_ms']]);
        $container->register(\AffiliateFlow\Core\Application\Resilience\RetryExecutor::class)->setAutowired(true)->setPublic(true);
        $container->register(\AffiliateFlow\Core\Application\Resilience\CircuitBreaker::class)->setAutowired(true)->setPublic(true)
            ->setArgument('$threshold',$config['resilience']['failure_threshold'])
            ->setArgument('$cooldown',$config['resilience']['cooldown_seconds']);
    }
}
