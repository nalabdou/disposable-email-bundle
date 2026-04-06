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

namespace Nalabdou\DisposableEmailBundle;

use Nalabdou\DisposableEmailBundle\DependencyInjection\Compiler\DomainLoaderPass;
use Nalabdou\DisposableEmailBundle\DependencyInjection\Compiler\RegisterAttributesPass;
use Nalabdou\DisposableEmailBundle\DependencyInjection\Compiler\WhitelistProviderPass;
use Nalabdou\DisposableEmailBundle\DependencyInjection\DisposableEmailExtension;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class DisposableEmailBundle extends AbstractBundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // RegisterAttributesPass MUST run before DomainLoaderPass and
        // WhitelistProviderPass so that the tags it adds are visible to them.
        $container->addCompilerPass(
            new RegisterAttributesPass(),
            PassConfig::TYPE_BEFORE_OPTIMIZATION,
            10,  // priority — runs before the two passes below (default priority 0)
        );

        $container->addCompilerPass(new DomainLoaderPass());
        $container->addCompilerPass(new WhitelistProviderPass());
    }

    public function getContainerExtension(): ExtensionInterface
    {
        return new DisposableEmailExtension();
    }
}
