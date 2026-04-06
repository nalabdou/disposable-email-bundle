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

namespace Nalabdou\DisposableEmailBundle\Tests\Service;

use Nalabdou\DisposableEmailBundle\Contract\WhitelistProviderInterface;
use Nalabdou\DisposableEmailBundle\Provider\ChainWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Provider\ConfigWhitelistProvider;
use PHPUnit\Framework\TestCase;

final class WhitelistProviderTest extends TestCase
{
    public function testConfigProviderYieldsNormalizedDomains(): void
    {
        $provider = new ConfigWhitelistProvider(['  MyCompany.COM ', 'partner.org', '']);
        $result = \iterator_to_array($provider->getWhitelistedDomains(), false);

        self::assertContains('mycompany.com', $result);
        self::assertContains('partner.org', $result);
        self::assertNotContains('', $result);
    }

    public function testConfigProviderWithEmptyListYieldsNothing(): void
    {
        $provider = new ConfigWhitelistProvider([]);
        $result = \iterator_to_array($provider->getWhitelistedDomains(), false);

        self::assertSame([], $result);
    }

    public function testChainMergesMultipleProviders(): void
    {
        $chain = new ChainWhitelistProvider();
        $chain->addProvider(new ConfigWhitelistProvider(['company.com']));
        $chain->addProvider(new ConfigWhitelistProvider(['partner.org', 'vendor.net']));

        $set = $chain->build();

        self::assertArrayHasKey('company.com', $set);
        self::assertArrayHasKey('partner.org', $set);
        self::assertArrayHasKey('vendor.net', $set);
    }

    public function testChainDeduplicatesDomains(): void
    {
        $chain = new ChainWhitelistProvider();
        $chain->addProvider(new ConfigWhitelistProvider(['dupe.com']));
        $chain->addProvider(new ConfigWhitelistProvider(['dupe.com']));

        $set = $chain->build();

        // Must exist exactly once (array key, so naturally deduplicated)
        self::assertArrayHasKey('dupe.com', $set);
        self::assertCount(1, $set);
    }

    public function testChainWithNoProvidersReturnsEmptySet(): void
    {
        $chain = new ChainWhitelistProvider();

        self::assertSame([], $chain->build());
    }

    public function testChainGetProvidersReflectsAdded(): void
    {
        $chain = new ChainWhitelistProvider();
        $provider = new ConfigWhitelistProvider(['x.com']);
        $chain->addProvider($provider);

        self::assertContains($provider, $chain->getProviders());
    }

    public function testCustomProviderIsAccepted(): void
    {
        $custom = new class implements WhitelistProviderInterface {
            public function getWhitelistedDomains(): iterable
            {
                return ['custom-allowed.com'];
            }
        };

        $chain = new ChainWhitelistProvider();
        $chain->addProvider($custom);

        $set = $chain->build();

        self::assertArrayHasKey('custom-allowed.com', $set);
    }
}
