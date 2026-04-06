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
 * Marks a class as a domain loader that contributes disposable email domains
 * to the master lookup list.
 *
 * The class MUST implement DomainLoaderInterface, or a compile-time exception
 * will be thrown by the DomainLoaderPass compiler pass.
 *
 * @see \Nalabdou\DisposableEmailBundle\Contract\DomainLoaderInterface
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsDomainLoader
{
    public function __construct(
        /**
         * Execution priority. Higher values run first.
         * When two loaders both contribute the same domain, the higher-priority
         * loader is credited in CheckResult::$detectedBy.
         */
        public readonly int $priority = 0,

        /**
         * Human-readable name used in debug output and CheckResult::$detectedBy.
         * Defaults to null, which means the loader's own getName() method is used.
         * Set this when you want to override the name without changing the class.
         */
        public readonly ?string $name = null,
    ) {
    }
}
