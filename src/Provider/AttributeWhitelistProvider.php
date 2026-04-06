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

namespace Nalabdou\DisposableEmailBundle\Provider;

use Nalabdou\DisposableEmailBundle\Attribute\AsWhitelistedDomain;
use Nalabdou\DisposableEmailBundle\Contract\WhitelistProviderInterface;

/**
 * Runtime provider that harvests whitelisted domains from the
 * #[AsWhitelistedDomain] attribute placed on class constants or enum cases.
 *
 * Populated by RegisterAttributesPass at compile time.
 * Reflection work is deferred to first use.
 *
 * You never instantiate this class yourself — the compiler pass does it.
 *
 * @see AsWhitelistedDomain
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class AttributeWhitelistProvider implements WhitelistProviderInterface
{
    /**
     * FQCNs whose constants carry #[AsWhitelistedDomain].
     *
     * @var array<string, true>
     */
    private array $classes = [];

    public function registerClass(string $fqcn): void
    {
        $this->classes[$fqcn] = true;
    }

    public function getWhitelistedDomains(): iterable
    {
        foreach (\array_keys($this->classes) as $fqcn) {
            try {
                $ref = new \ReflectionClass($fqcn);
            } catch (\ReflectionException) {
                continue;
            }

            foreach ($ref->getReflectionConstants() as $constant) {
                $attrs = $constant->getAttributes(AsWhitelistedDomain::class);

                if ([] === $attrs) {
                    continue;
                }

                /** @var AsWhitelistedDomain $attr */
                $attr = $attrs[0]->newInstance();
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
}
