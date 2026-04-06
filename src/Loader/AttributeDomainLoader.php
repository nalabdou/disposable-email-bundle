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

namespace Nalabdou\DisposableEmailBundle\Loader;

use Nalabdou\DisposableEmailBundle\Attribute\AsDomain;
use Nalabdou\DisposableEmailBundle\Attribute\AsDomainList;
use Nalabdou\DisposableEmailBundle\Contract\DomainLoaderInterface;

/**
 * Runtime loader that harvests domains from two PHP 8 Attributes:
 *
 *   • #[AsDomain]     on class constants / enum cases
 *   • #[AsDomainList] on classes (with inline domains or a static method)
 *
 * This loader is automatically registered and populated by the
 * RegisterAttributesPass compiler pass, which scans every service class
 * in the container for those attributes and records the class names here.
 *
 * The actual reflection work is deferred to first use (lazy), so there is
 * zero overhead when caching is enabled.
 *
 * You never instantiate this class yourself — the compiler pass does it.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class AttributeDomainLoader implements DomainLoaderInterface
{
    /**
     * Classes whose constants carry #[AsDomain].
     * Populated by RegisterAttributesPass.
     *
     * @var array<string, true> FQCN => true
     */
    private array $domainClasses = [];

    /**
     * Metadata collected from #[AsDomainList] attributes.
     * Each entry: ['class' => FQCN, 'attr' => AsDomainList].
     *
     * @var array<int, array{class: string, attr: AsDomainList}>
     */
    private array $domainLists = [];

    public function registerDomainClass(string $fqcn): void
    {
        $this->domainClasses[$fqcn] = true;
    }

    public function registerDomainList(string $fqcn, AsDomainList $attr): void
    {
        $this->domainLists[] = ['class' => $fqcn, 'attr' => $attr];
    }

    public function load(): iterable
    {
        yield from $this->loadFromAsDomain();
        yield from $this->loadFromAsDomainList();
    }

    public function getName(): string
    {
        return 'attribute';
    }

    public function isEnabled(): bool
    {
        return [] !== $this->domainClasses || [] !== $this->domainLists;
    }

    private function loadFromAsDomain(): \Generator
    {
        foreach (\array_keys($this->domainClasses) as $fqcn) {
            try {
                $ref = new \ReflectionClass($fqcn);
            } catch (\ReflectionException) {
                continue;
            }

            foreach ($ref->getReflectionConstants() as $constant) {
                $attrs = $constant->getAttributes(AsDomain::class);

                if ([] === $attrs) {
                    continue;
                }

                /** @var AsDomain $attr */
                $attr = $attrs[0]->newInstance();

                // Use the attribute's explicit domain override, or fall back to
                // the constant/enum-case value (must be a string).
                $value = $attr->domain ?? $constant->getValue();

                if ($value instanceof \BackedEnum) {
                    $value = $value->value;
                }

                if (!\is_string($value) || '' === $value) {
                    continue;
                }

                yield \strtolower(\trim($value));
            }
        }
    }

    private function loadFromAsDomainList(): \Generator
    {
        foreach ($this->domainLists as ['class' => $fqcn, 'attr' => $attr]) {
            // Priority and name are used by the compiler pass, not here.
            // Here we just yield the actual domain strings.

            if ([] !== $attr->domains) {
                foreach ($attr->domains as $domain) {
                    $clean = \strtolower(\trim($domain));

                    if ('' !== $clean && \str_contains($clean, '.')) {
                        yield $clean;
                    }
                }

                continue;
            }

            if (null !== $attr->method) {
                try {
                    $domains = $fqcn::{$attr->method}();
                } catch (\Throwable) {
                    continue;
                }

                foreach ($domains as $domain) {
                    $clean = \strtolower(\trim((string) $domain));

                    if ('' !== $clean && \str_contains($clean, '.')) {
                        yield $clean;
                    }
                }
            }
        }
    }
}
