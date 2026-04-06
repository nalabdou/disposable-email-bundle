<?php

declare(strict_types=1);

/*
 *  This file is part of the nalabdou/disposable-email-bundle package.
 *
 *  (c) Nadim AL ABDOU <nadim.alabdou@gmail.com>
 *
 *  For the full copyright and license information, please view
 *  the LICENSE file that was distributed with this source code.
 *
 */

namespace Nalabdou\DisposableEmailBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('disposable_email');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()

                ->scalarNode('blacklist_directory')
                    ->info('Path to a directory containing custom domain blacklist .txt files. The sync command also writes here.')
                    ->defaultValue('%kernel.project_dir%/var/disposable')
                    ->cannotBeEmpty()
                ->end()

                ->arrayNode('extra_domains')
                    ->info('Domains to flag as disposable without needing a separate file. Merged with loader results.')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                ->end()

                ->booleanNode('use_bundled_list')
                    ->info('Whether to load the 100K+ domain list bundled with this package.')
                    ->defaultTrue()
                ->end()

                ->arrayNode('remote_sources')
                    ->info('Remote domain list URLs fetched by the disposable-email:sync command.')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('url')
                                ->isRequired()
                                ->cannotBeEmpty()
                                ->info('URL of a plain-text file containing one domain per line.')
                            ->end()
                            ->integerNode('timeout')
                                ->defaultValue(30)
                                ->min(1)
                                ->info('HTTP fetch timeout in seconds.')
                            ->end()
                        ->end()
                    ->end()
                    ->defaultValue([[
                        'url' => 'https://raw.githubusercontent.com/eramitgupta/disposable-email/main/disposable_email.txt',
                        'timeout' => 30,
                    ]])
                ->end()

                ->arrayNode('whitelist')
                    ->info('Domains that should NEVER be flagged as disposable, regardless of loader results.')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                ->end()

                ->arrayNode('cache')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->info('Enable PSR-6 caching of the compiled domain list.')
                            ->defaultFalse()
                        ->end()
                        ->scalarNode('pool')
                            ->info('Symfony cache pool service ID (must implement Psr\\Cache\\CacheItemPoolInterface).')
                            ->defaultValue('cache.app')
                            ->cannotBeEmpty()
                        ->end()
                        ->integerNode('ttl')
                            ->info('Cache TTL in seconds.')
                            ->defaultValue(86400)
                            ->min(1)
                        ->end()
                        ->scalarNode('key_prefix')
                            ->info('Prefix for cache keys to avoid collisions with other bundles.')
                            ->defaultValue('disposable_email')
                            ->cannotBeEmpty()
                        ->end()
                    ->end()
                ->end()

                ->booleanNode('dispatch_events')
                    ->info('Dispatch DisposableEmailCheckedEvent after every check. Disable for maximum throughput.')
                    ->defaultTrue()
                ->end()

            ->end()
        ;

        return $treeBuilder;
    }
}
