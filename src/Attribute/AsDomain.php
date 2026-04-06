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

namespace Nalabdou\DisposableEmailBundle\Attribute;

/**
 * Marks a PHP class constant as a single disposable domain to be loaded
 * into the domain list at compile time.
 *
 * This is the most granular way to register domains — useful in domain-model
 * classes, enums, or "known bad actors" registries where each value has
 * business meaning beyond just being a string in a .txt file.
 *
 * The ConstantDomainLoader (auto-registered by the bundle) collects all
 * classes carrying this attribute and feeds their values into the chain.
 *
 * @see \Nalabdou\DisposableEmailBundle\Loader\AttributeDomainLoader
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
#[\Attribute(\Attribute::TARGET_CLASS_CONSTANT)]
final class AsDomain
{
    public function __construct(
        /**
         * Optional override for the domain value.
         * When null the actual constant/enum value is used (recommended).
         * Set this to remap a constant without renaming it.
         */
        public readonly ?string $domain = null,
    ) {
    }
}
