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

use Nalabdou\DisposableEmailBundle\Contract\WhitelistProviderInterface;

/**
 * Exposes domains declared in `disposable_email.whitelist` config as a
 * whitelist. These domains are NEVER flagged as disposable.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class ConfigWhitelistProvider implements WhitelistProviderInterface
{
    /** @param string[] $whitelistedDomains */
    public function __construct(
        private readonly array $whitelistedDomains,
    ) {
    }

    public function getWhitelistedDomains(): iterable
    {
        foreach ($this->whitelistedDomains as $domain) {
            $clean = \strtolower(\trim($domain));

            if ('' !== $clean) {
                yield $clean;
            }
        }
    }
}
