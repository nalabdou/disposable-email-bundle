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

use Nalabdou\DisposableEmailBundle\Attribute\AsDomain;
use Nalabdou\DisposableEmailBundle\Attribute\AsDomainList;
use Nalabdou\DisposableEmailBundle\Attribute\AsDomainLoader;
use Nalabdou\DisposableEmailBundle\Attribute\AsWhitelistedDomain;
use Nalabdou\DisposableEmailBundle\Attribute\AsWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Contract\DomainLoaderInterface;
use Nalabdou\DisposableEmailBundle\Contract\WhitelistProviderInterface;
use Nalabdou\DisposableEmailBundle\Loader\AttributeDomainLoader;
use Nalabdou\DisposableEmailBundle\Provider\AttributeWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Provider\ChainWhitelistProvider;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * This pass runs BEFORE DomainLoaderPass and WhitelistProviderPass so that
 * the tags it applies are visible to those passes.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class RegisterAttributesPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $this->ensureAttributeServices($container);

        $attrLoaderDef = $container->getDefinition(AttributeDomainLoader::class);
        $attrProviderDef = $container->getDefinition(AttributeWhitelistProvider::class);

        foreach ($container->getDefinitions() as $serviceId => $definition) {
            $class = $definition->getClass();

            if (null === $class || !\class_exists($class) && !\interface_exists($class)) {
                continue;
            }

            try {
                $ref = new \ReflectionClass($class);
                // @phpstan-ignore-next-line
            } catch (\ReflectionException) {
                continue;
            }

            $this->processAsDomainLoader($ref, $class, $definition, $container);
            $this->processAsWhitelistProvider($ref, $class, $definition, $container);
            $this->processAsDomainConstants($ref, $class, $attrLoaderDef);
            $this->processAsDomainList($ref, $class, $attrLoaderDef);
            $this->processAsWhitelistedDomain($ref, $class, $attrProviderDef);
        }
    }

    /**
     * #[AsDomainLoader] on a class → validate interface + add DI tag.
     */
    private function processAsDomainLoader(
        \ReflectionClass $ref,
        string $class,
        Definition $definition,
        ContainerBuilder $container,
    ): void {
        $attrs = $ref->getAttributes(AsDomainLoader::class);

        if ([] === $attrs) {
            return;
        }

        $this->assertImplements($class, DomainLoaderInterface::class, '#[AsDomainLoader]');

        /** @var AsDomainLoader $attr */
        $attr = $attrs[0]->newInstance();

        $definition->addTag('disposable_email.domain_loader', [
            'priority' => $attr->priority,
        ]);

        // If the attribute supplies a name override, wrap the loader in a
        // NameOverridingDomainLoader decorator so getName() returns it.
        // (Simpler: we store it as a tag attribute for DomainLoaderPass to read.)
        if (null !== $attr->name) {
            $definition->addTag('disposable_email.loader_name_override', [
                'name' => $attr->name,
            ]);
        }
    }

    /**
     * #[AsWhitelistProvider] on a class → validate interface + add DI tag.
     */
    private function processAsWhitelistProvider(
        \ReflectionClass $ref,
        string $class,
        Definition $definition,
        ContainerBuilder $container,
    ): void {
        $attrs = $ref->getAttributes(AsWhitelistProvider::class);

        if ([] === $attrs) {
            return;
        }

        $this->assertImplements($class, WhitelistProviderInterface::class, '#[AsWhitelistProvider]');

        $definition->addTag('disposable_email.whitelist_provider');
    }

    /**
     * Class constants / enum cases carrying #[AsDomain] → register parent class
     * with AttributeDomainLoader.
     */
    private function processAsDomainConstants(
        \ReflectionClass $ref,
        string $class,
        Definition $attrLoaderDef,
    ): void {
        foreach ($ref->getReflectionConstants() as $constant) {
            if ([] !== $constant->getAttributes(AsDomain::class)) {
                // Register the whole class once; AttributeDomainLoader iterates its constants.
                $attrLoaderDef->addMethodCall('registerDomainClass', [$class]);

                return; // One call per class is enough
            }
        }
    }

    /**
     * #[AsDomainList] on a class → register inline domains or static method ref.
     */
    private function processAsDomainList(
        \ReflectionClass $ref,
        string $class,
        Definition $attrLoaderDef,
    ): void {
        // IS_REPEATABLE so there can be multiple #[AsDomainList] on one class
        foreach ($ref->getAttributes(AsDomainList::class) as $attrInstance) {
            /** @var AsDomainList $attr */
            $attr = $attrInstance->newInstance();

            if ([] === $attr->domains && null === $attr->method) {
                throw new \LogicException(\sprintf('#[AsDomainList] on class "%s" must specify either `domains` or `method`.', $class));
            }

            if (null !== $attr->method && !$ref->hasMethod($attr->method)) {
                throw new \LogicException(\sprintf('#[AsDomainList] on class "%s" references unknown static method "%s()".', $class, $attr->method));
            }

            if (null !== $attr->method) {
                $method = $ref->getMethod($attr->method);

                if (!$method->isStatic()) {
                    throw new \LogicException(\sprintf('#[AsDomainList] method "%s::%s()" must be static.', $class, $attr->method));
                }
            }

            // Pass a serialized representation so the Definition can hold it
            // as a scalar (no object references in compiled container).
            $attrLoaderDef->addMethodCall('registerDomainList', [
                $class,
                new Definition(AsDomainList::class, [
                    $attr->domains,
                    $attr->method,
                    $attr->priority,
                    $attr->name,
                ]),
            ]);
        }
    }

    /**
     * Class constants / enum cases carrying #[AsWhitelistedDomain] → register
     * parent class with AttributeWhitelistProvider.
     */
    private function processAsWhitelistedDomain(
        \ReflectionClass $ref,
        string $class,
        Definition $attrProviderDef,
    ): void {
        foreach ($ref->getReflectionConstants() as $constant) {
            if ([] !== $constant->getAttributes(AsWhitelistedDomain::class)) {
                $attrProviderDef->addMethodCall('registerClass', [$class]);

                return;
            }
        }
    }

    /**
     * Ensure AttributeDomainLoader and AttributeWhitelistProvider are registered
     * even if they have no consumers yet (so the container compiles cleanly).
     */
    private function ensureAttributeServices(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(AttributeDomainLoader::class)) {
            $def = new Definition(AttributeDomainLoader::class);
            $def->setPublic(false);
            $def->addTag('disposable_email.domain_loader', ['priority' => 5]);
            $container->setDefinition(AttributeDomainLoader::class, $def);
        }

        if (!$container->hasDefinition(AttributeWhitelistProvider::class)) {
            $def = new Definition(AttributeWhitelistProvider::class);
            $def->setPublic(false);
            $def->addTag('disposable_email.whitelist_provider');
            $container->setDefinition(AttributeWhitelistProvider::class, $def);

            // Wire it into ChainWhitelistProvider immediately
            if ($container->hasDefinition(ChainWhitelistProvider::class)) {
                $container->getDefinition(ChainWhitelistProvider::class)
                    ->addMethodCall('addProvider', [new Reference(AttributeWhitelistProvider::class)]);
            }
        }
    }

    private function assertImplements(string $class, string $interface, string $attributeName): void
    {
        if (!\is_a($class, $interface, true)) {
            throw new \LogicException(\sprintf('Class "%s" is tagged with %s but does not implement %s.', $class, $attributeName, $interface));
        }
    }
}
