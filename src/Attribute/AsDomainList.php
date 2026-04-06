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
 * Marks a class as an inline domain list.
 *
 * Unlike #[AsDomainLoader] (which requires a full DomainLoaderInterface
 * implementation), #[AsDomainList] is a lightweight alternative for cases
 * where you just want to declare a static list of domains in PHP without
 * any I/O, and don't need isEnabled() / getName() lifecycle control.
 *
 * The domains array is read at compile time and injected directly into
 * the InlineAttributeLoader, so there is zero runtime overhead.
 *
 *  @see \Nalabdou\DisposableEmailBundle\Loader\AttributeDomainLoader
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class AsDomainList
{
    public function __construct(
        public readonly array $domains = [],
        public readonly ?string $method = null,
        public readonly int $priority = 0,
        public readonly ?string $name = null,
    ) {
    }
}
