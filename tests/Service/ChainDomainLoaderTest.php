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

use Nalabdou\DisposableEmailBundle\Contract\DomainLoaderInterface;
use Nalabdou\DisposableEmailBundle\Loader\ChainDomainLoader;
use Nalabdou\DisposableEmailBundle\Loader\InlineDomainsLoader;
use PHPUnit\Framework\TestCase;

final class ChainDomainLoaderTest extends TestCase
{
    public function testHigherPriorityLoaderWinsForDuplicates(): void
    {
        $chain = new ChainDomainLoader();

        // Priority 5 — will be credited as the source for shared.com
        $chain->addLoader(new InlineDomainsLoader(['shared.com', 'first.com']), 5);
        // Priority 1 — also produces shared.com, but should be attributed to loader above
        $chain->addLoader(new InlineDomainsLoader(['shared.com', 'second.com']), 1);

        $map = $chain->build();

        // Both domains must exist
        self::assertArrayHasKey('shared.com', $map);
        self::assertArrayHasKey('first.com', $map);
        self::assertArrayHasKey('second.com', $map);

        // The first (highest priority) loader wins attribution for the shared domain
        self::assertSame('inline_config', $map['shared.com']);
    }

    public function testDisabledLoaderIsSkipped(): void
    {
        $disabled = new class implements DomainLoaderInterface {
            public function load(): iterable
            {
                return ['should-not-appear.com'];
            }

            public function getName(): string
            {
                return 'disabled_loader';
            }

            public function isEnabled(): bool
            {
                return false;
            }
        };

        $chain = new ChainDomainLoader();
        $chain->addLoader($disabled, 0);

        $map = $chain->build();

        self::assertArrayNotHasKey('should-not-appear.com', $map);
    }

    public function testFaultyLoaderDoesNotCrashChain(): void
    {
        $faulty = new class implements DomainLoaderInterface {
            public function load(): iterable
            {
                throw new \RuntimeException('Simulated failure');
            }

            public function getName(): string
            {
                return 'faulty';
            }

            public function isEnabled(): bool
            {
                return true;
            }
        };

        $working = new InlineDomainsLoader(['safe.com']);

        $chain = new ChainDomainLoader();
        $chain->addLoader($faulty, 10);
        $chain->addLoader($working, 0);

        // Must not throw; safe.com must still be loaded
        $map = $chain->build();

        self::assertArrayHasKey('safe.com', $map);
    }

    public function testEmptyChainReturnsEmptyMap(): void
    {
        $chain = new ChainDomainLoader();

        self::assertSame([], $chain->build());
    }

    public function testGetLoadersReflectsAddedLoaders(): void
    {
        $chain = new ChainDomainLoader();
        $loader = new InlineDomainsLoader(['x.com']);
        $chain->addLoader($loader);

        self::assertContains($loader, $chain->getLoaders());
    }
}
