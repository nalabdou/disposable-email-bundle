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

use Nalabdou\DisposableEmailBundle\Provider\ChainWhitelistProvider;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects all services tagged with `disposable_email.whitelist_provider`
 * and registers them into ChainWhitelistProvider.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class WhitelistProviderPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(ChainWhitelistProvider::class)) {
            return;
        }

        $chainDefinition = $container->getDefinition(ChainWhitelistProvider::class);

        foreach ($container->findTaggedServiceIds('disposable_email.whitelist_provider') as $id => $tags) {
            $chainDefinition->addMethodCall('addProvider', [new Reference($id)]);
        }
    }
}
