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
    }
}
