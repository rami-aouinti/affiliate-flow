<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $tree=new TreeBuilder('affiliate_core');
        $tree->getRootNode()->children()
            ->booleanNode('problem_details')->defaultTrue()->end()
            ->arrayNode('observability')->addDefaultsIfNotSet()->children()
                ->booleanNode('logging')->defaultFalse()->end()
                ->booleanNode('tracing')->defaultFalse()->end()
                ->scalarNode('service_name')->defaultValue('affiliate-service')->end()
            ->end()->end()
            ->arrayNode('resilience')->addDefaultsIfNotSet()->children()
                ->integerNode('initial_delay_ms')->min(1)->defaultValue(1000)->end()
                ->integerNode('max_delay_ms')->min(1)->defaultValue(300000)->end()
                ->integerNode('failure_threshold')->min(1)->defaultValue(3)->end()
                ->floatNode('cooldown_seconds')->min(0.1)->defaultValue(30.0)->end()
            ->end()->end()
        ->end();
        return $tree;
    }
}
