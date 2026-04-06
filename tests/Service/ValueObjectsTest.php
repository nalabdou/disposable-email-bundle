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

use Nalabdou\DisposableEmailBundle\Contract\CheckResult;
use Nalabdou\DisposableEmailBundle\Contract\SyncResult;
use Nalabdou\DisposableEmailBundle\Event\DisposableEmailCheckedEvent;
use Nalabdou\DisposableEmailBundle\Event\DomainListSyncedEvent;
use PHPUnit\Framework\TestCase;

final class ValueObjectsTest extends TestCase
{
    public function testCheckResultDisposablePath(): void
    {
        $result = new CheckResult(
            input: 'user@mailinator.com',
            domain: 'mailinator.com',
            disposable: true,
            whitelisted: false,
            fromCache: false,
            detectedBy: 'bundled',
        );

        self::assertTrue($result->isDisposable());
        self::assertFalse($result->isValid());
        self::assertFalse($result->isWhitelisted());
        self::assertSame('bundled', $result->detectedBy);
        self::assertStringContainsString('DISPOSABLE', (string) $result);
    }

    public function testCheckResultValidPath(): void
    {
        $result = new CheckResult(
            input: 'user@gmail.com',
            domain: 'gmail.com',
            disposable: false,
            whitelisted: false,
            fromCache: true,
            detectedBy: null,
        );

        self::assertFalse($result->isDisposable());
        self::assertTrue($result->isValid());
        self::assertStringContainsString('VALID', (string) $result);
    }

    public function testCheckResultWhitelistedPath(): void
    {
        $result = new CheckResult(
            input: 'user@mycompany.com',
            domain: 'mycompany.com',
            disposable: false,
            whitelisted: true,
            fromCache: false,
            detectedBy: null,
        );

        self::assertTrue($result->isWhitelisted());
        self::assertFalse($result->isDisposable());
        self::assertStringContainsString('WHITELISTED', (string) $result);
    }

    public function testSyncResultSuccess(): void
    {
        $result = new SyncResult(
            url: 'https://example.com/list.txt',
            success: true,
            domainsLoaded: 42000,
            error: null,
            durationMs: 125.4,
        );

        self::assertTrue($result->isSuccess());
        self::assertSame(42000, $result->domainsLoaded);
        self::assertNull($result->error);
    }

    public function testSyncResultFailure(): void
    {
        $result = new SyncResult(
            url: 'https://broken.example.com/list.txt',
            success: false,
            domainsLoaded: 0,
            error: 'HTTP fetch failed.',
            durationMs: 30100.0,
        );

        self::assertFalse($result->isSuccess());
        self::assertSame('HTTP fetch failed.', $result->error);
    }

    public function testDisposableEmailCheckedEvent(): void
    {
        $result = new CheckResult('a@b.com', 'b.com', true, false, false, 'bundled');
        $event = new DisposableEmailCheckedEvent($result);

        self::assertSame($result, $event->getResult());
        self::assertTrue($event->isDisposable());
        self::assertSame(DisposableEmailCheckedEvent::NAME, 'disposable_email.checked');
    }

    public function testDomainListSyncedEvent(): void
    {
        $success = new SyncResult('https://a.com/list.txt', true, 5000, null, 80.0);
        $failure = new SyncResult('https://b.com/list.txt', false, 0, 'Timeout', 30000.0);

        $event = new DomainListSyncedEvent([$success, $failure], 5000);

        self::assertSame(5000, $event->getTotalDomains());
        self::assertTrue($event->hasFailures());
        self::assertFalse($event->isFullSuccess());
        self::assertCount(2, $event->getResults());
        self::assertSame(DomainListSyncedEvent::NAME, 'disposable_email.synced');
    }

    public function testDomainListSyncedEventFullSuccess(): void
    {
        $r1 = new SyncResult('https://a.com/list.txt', true, 1000, null, 50.0);
        $r2 = new SyncResult('https://b.com/list.txt', true, 2000, null, 70.0);

        $event = new DomainListSyncedEvent([$r1, $r2], 3000);

        self::assertFalse($event->hasFailures());
        self::assertTrue($event->isFullSuccess());
    }
}
