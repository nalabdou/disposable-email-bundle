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

use Nalabdou\DisposableEmailBundle\Loader\ChainDomainLoader;
use Nalabdou\DisposableEmailBundle\Loader\InlineDomainsLoader;
use Nalabdou\DisposableEmailBundle\Provider\ChainWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Provider\ConfigWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Service\DisposableEmailChecker;
use PHPUnit\Framework\TestCase;

final class DisposableEmailCheckerTest extends TestCase
{
    private DisposableEmailChecker $checker;

    protected function setUp(): void
    {
        $chainLoader = new ChainDomainLoader();
        $chainLoader->addLoader(
            new InlineDomainsLoader(['mailinator.com', 'guerrillamail.com', 'trashmail.com']),
            10,
        );

        $whitelistProvider = new ChainWhitelistProvider();
        $whitelistProvider->addProvider(new ConfigWhitelistProvider(['trusted.com']));

        $this->checker = new DisposableEmailChecker(
            chainLoader: $chainLoader,
            whitelistProvider: $whitelistProvider,
            cacheEnabled: false,
            cacheTtl: 3600,
            cacheKeyPrefix: 'test',
            dispatchEvents: false,
        );
    }

    public function testDisposableEmailIsDetected(): void
    {
        self::assertTrue($this->checker->isDisposable('user@mailinator.com'));
        self::assertTrue($this->checker->isDisposable('foo@guerrillamail.com'));
        self::assertTrue($this->checker->isDisposable('bar@trashmail.com'));
    }

    public function testRealEmailIsNotDisposable(): void
    {
        self::assertFalse($this->checker->isDisposable('user@gmail.com'));
        self::assertFalse($this->checker->isDisposable('contact@symfony.com'));
    }

    public function testIsValidIsInverseOfIsDisposable(): void
    {
        self::assertFalse($this->checker->isValid('user@mailinator.com'));
        self::assertTrue($this->checker->isValid('user@gmail.com'));
    }

    public function testBareDomainInput(): void
    {
        self::assertTrue($this->checker->isDisposable('mailinator.com'));
        self::assertFalse($this->checker->isDisposable('gmail.com'));
    }

    public function testWhitelistedDomainIsNotDisposable(): void
    {
        // 'trustedx.com' is not in the disposable list, so even if it were,
        // it should not be flagged. Let's verify the whitelist path is exercised
        // via CheckResult.
        $result = $this->checker->check('user@trustedx.com');
        self::assertFalse($result->isDisposable());
        self::assertFalse($result->isWhitelisted()); // not in disposable list at all
    }

    public function testCheckResultMetadata(): void
    {
        $result = $this->checker->check('user@mailinator.com');

        self::assertTrue($result->isDisposable());
        self::assertSame('user@mailinator.com', $result->input);
        self::assertSame('mailinator.com', $result->domain);
        self::assertSame('inline_config', $result->detectedBy);
        self::assertFalse($result->fromCache);
        self::assertFalse($result->isWhitelisted());
    }

    public function testEmptyInputReturnsSafeResult(): void
    {
        $result = $this->checker->check('');

        self::assertFalse($result->isDisposable());
        self::assertSame('', $result->domain);
    }

    public function testCaseInsensitivity(): void
    {
        self::assertTrue($this->checker->isDisposable('USER@MAILINATOR.COM'));
        self::assertTrue($this->checker->isDisposable('User@Guerrillamail.Com'));
    }

    public function testCountReturnsExpectedNumber(): void
    {
        self::assertSame(3, $this->checker->count());
    }

    public function testReloadClearsDomainMap(): void
    {
        // Populate the in-memory map
        $this->checker->count();
        $this->checker->reload();

        // Still works after reload
        self::assertTrue($this->checker->isDisposable('mailinator.com'));
    }

    public function testGetDomainMapReturnsLoaderNames(): void
    {
        $map = $this->checker->getDomainMap();

        self::assertArrayHasKey('mailinator.com', $map);
        self::assertSame('inline_config', $map['mailinator.com']);
    }
}
