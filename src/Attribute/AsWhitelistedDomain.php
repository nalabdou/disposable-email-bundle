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
 * Marks a PHP class constant or string-backed enum case as a domain that
 * must NEVER be flagged as disposable.
 *
 * This is the constant-level sibling of #[AsWhitelistProvider] — use it
 * when your allowed domains are best expressed as typed constants rather
 * than a service.
 *
 * The AttributeWhitelistProvider (auto-registered by the bundle) collects
 * all classes whose constants carry this attribute and feeds them into the
 * ChainWhitelistProvider.
 *
 * @see \Nalabdou\DisposableEmailBundle\Provider\AttributeWhitelistProvider
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
#[\Attribute(\Attribute::TARGET_CLASS_CONSTANT)]
final class AsWhitelistedDomain
{
    public function __construct(
        /**
         * Optional override for the domain value.
         * When null the actual constant/enum value is used (recommended).
         */
        public readonly ?string $domain = null,
    ) {
    }
}
