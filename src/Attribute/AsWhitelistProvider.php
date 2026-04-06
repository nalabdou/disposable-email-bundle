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
 * Marks a class as a whitelist provider whose domains are NEVER flagged as
 * disposable, regardless of what any domain loader returns.
 *
 * The class MUST implement WhitelistProviderInterface, or a compile-time
 * exception will be thrown by the WhitelistProviderPass compiler pass.
 *
 * @see \Nalabdou\DisposableEmailBundle\Contract\WhitelistProviderInterface
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsWhitelistProvider
{
    public function __construct(
        /**
         * Optional description surfaced in debug output.
         * Useful when you have multiple providers and want to tell them apart.
         */
        public readonly ?string $description = null,
    ) {
    }
}
