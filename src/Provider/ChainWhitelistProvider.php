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
 * Merges all tagged WhitelistProviderInterface implementations into a single
 * hash-set used by the checker to exclude domains from the disposable verdict.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class ChainWhitelistProvider
{
    /** @var WhitelistProviderInterface[] */
    private array $providers = [];

    public function addProvider(WhitelistProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    /**
     * Build and return a set of all whitelisted domains.
     *
     * @return array<string, true>
     */
    public function build(): array
    {
        $whitelist = [];

        foreach ($this->providers as $provider) {
            foreach ($provider->getWhitelistedDomains() as $domain) {
                $whitelist[$domain] = true;
            }
        }

        return $whitelist;
    }

    /** @return WhitelistProviderInterface[] */
    public function getProviders(): array
    {
        return $this->providers;
    }
}
