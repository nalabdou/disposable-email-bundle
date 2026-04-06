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

namespace Nalabdou\DisposableEmailBundle\DependencyInjection\Compiler;

use Nalabdou\DisposableEmailBundle\Loader\ChainDomainLoader;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PriorityTaggedServiceTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects all services tagged with `disposable_email.domain_loader` and
 * registers them into ChainDomainLoader in priority order.
 *
 * Supported tag attributes:
 *   - priority (int, default 0): higher = runs earlier
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class DomainLoaderPass implements CompilerPassInterface
{
    use PriorityTaggedServiceTrait;

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(ChainDomainLoader::class)) {
            return;
        }

        $chainDefinition = $container->getDefinition(ChainDomainLoader::class);

        $taggedServices = $this->findAndSortTaggedServices(
            'disposable_email.domain_loader',
            $container,
        );

        foreach ($taggedServices as $serviceRef) {
            // Resolve priority from the tag — default 0
            $serviceId = (string) $serviceRef;
            $tags = $container->getDefinition($serviceId)->getTag('disposable_email.domain_loader');
            $priority = (int) ($tags[0]['priority'] ?? 0);

            $chainDefinition->addMethodCall('addLoader', [
                new Reference($serviceId),
                $priority,
            ]);
        }
    }
}
