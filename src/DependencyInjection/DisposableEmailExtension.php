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

use Nalabdou\DisposableEmailBundle\Contract\DomainLoaderInterface;
use Nalabdou\DisposableEmailBundle\Contract\WhitelistProviderInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

/**
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class DisposableEmailExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('disposable_email.blacklist_directory', $config['blacklist_directory']);
        $container->setParameter('disposable_email.extra_domains', $config['extra_domains']);
        $container->setParameter('disposable_email.use_bundled_list', $config['use_bundled_list']);
        $container->setParameter('disposable_email.remote_sources', $config['remote_sources']);
        $container->setParameter('disposable_email.whitelist', $config['whitelist']);
        $container->setParameter('disposable_email.cache.enabled', $config['cache']['enabled']);
        $container->setParameter('disposable_email.cache.pool', $config['cache']['pool']);
        $container->setParameter('disposable_email.cache.ttl', $config['cache']['ttl']);
        $container->setParameter('disposable_email.cache.key_prefix', $config['cache']['key_prefix']);
        $container->setParameter('disposable_email.dispatch_events', $config['dispatch_events']);

        $container->registerForAutoconfiguration(DomainLoaderInterface::class)
            ->addTag('disposable_email.domain_loader');

        $container->registerForAutoconfiguration(WhitelistProviderInterface::class)
            ->addTag('disposable_email.whitelist_provider');

        $loader = new PhpFileLoader($container, new FileLocator(\dirname(__DIR__, 2).'/config'));
        $loader->load('services.php');

        if ($config['cache']['enabled']) {
            $container->getDefinition('disposable_email.checker')
                ->setArgument('$cache', new Reference($config['cache']['pool']));
        }

        if (!$config['use_bundled_list']) {
            $container->removeDefinition('disposable_email.loader.bundled');
        }

        if (empty($config['extra_domains'])) {
            $container->removeDefinition('disposable_email.loader.inline');
        }
    }

    public function getAlias(): string
    {
        return 'disposable_email';
    }
}
