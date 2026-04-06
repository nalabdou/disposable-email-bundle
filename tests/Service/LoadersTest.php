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

use Nalabdou\DisposableEmailBundle\Loader\BundledDomainLoader;
use Nalabdou\DisposableEmailBundle\Loader\CustomBlacklistLoader;
use Nalabdou\DisposableEmailBundle\Loader\InlineDomainsLoader;
use PHPUnit\Framework\TestCase;

final class LoadersTest extends TestCase
{
    public function testInlineLoaderYieldsCleanDomains(): void
    {
        $loader = new InlineDomainsLoader(['  Mailinator.COM  ', 'guerrillamail.com', '']);
        $result = \iterator_to_array($loader->load(), false);

        self::assertContains('mailinator.com', $result);
        self::assertContains('guerrillamail.com', $result);
        self::assertNotContains('', $result);
    }

    public function testInlineLoaderIsDisabledWhenEmpty(): void
    {
        $loader = new InlineDomainsLoader([]);
        self::assertFalse($loader->isEnabled());
    }

    public function testInlineLoaderSkipsDomainWithoutDot(): void
    {
        $loader = new InlineDomainsLoader(['nodot', 'valid.com']);
        $result = \iterator_to_array($loader->load(), false);

        self::assertNotContains('nodot', $result);
        self::assertContains('valid.com', $result);
    }

    public function testBundledLoaderIsAlwaysEnabled(): void
    {
        $loader = new BundledDomainLoader();
        self::assertTrue($loader->isEnabled());
    }

    public function testBundledLoaderYieldsDomains(): void
    {
        $loader = new BundledDomainLoader();
        $domains = \iterator_to_array($loader->load(), false);

        // The bundled file has at least one entry
        self::assertNotEmpty($domains);

        // Every entry must be a lowercase string with a dot
        foreach ($domains as $domain) {
            self::assertStringNotContainsString(' ', $domain);
            self::assertStringContainsString('.', $domain);
            self::assertSame(\strtolower($domain), $domain);
        }
    }

    public function testBundledLoaderNameIsCorrect(): void
    {
        $loader = new BundledDomainLoader();
        self::assertSame('bundled', $loader->getName());
    }

    public function testCustomLoaderIsDisabledWhenDirDoesNotExist(): void
    {
        $loader = new CustomBlacklistLoader('/non/existent/path');
        self::assertFalse($loader->isEnabled());
    }

    public function testCustomLoaderReadsFilesFromDirectory(): void
    {
        $tmpDir = \sys_get_temp_dir().'/disposable_test_'.\uniqid('', true);
        \mkdir($tmpDir);
        \file_put_contents($tmpDir.'/custom.txt', "fake-domain.com\ntest-temp.org\n");

        $loader = new CustomBlacklistLoader($tmpDir);
        $domains = \iterator_to_array($loader->load(), false);

        self::assertContains('fake-domain.com', $domains);
        self::assertContains('test-temp.org', $domains);

        // cleanup
        \unlink($tmpDir.'/custom.txt');
        \rmdir($tmpDir);
    }

    public function testCustomLoaderIgnoresNonTxtFiles(): void
    {
        $tmpDir = \sys_get_temp_dir().'/disposable_test_'.\uniqid('', true);
        \mkdir($tmpDir);
        \file_put_contents($tmpDir.'/domains.csv', "fake.com\n");
        \file_put_contents($tmpDir.'/domains.txt', "real.com\n");

        $loader = new CustomBlacklistLoader($tmpDir);
        $domains = \iterator_to_array($loader->load(), false);

        self::assertContains('real.com', $domains);
        self::assertNotContains('fake.com', $domains);

        \unlink($tmpDir.'/domains.csv');
        \unlink($tmpDir.'/domains.txt');
        \rmdir($tmpDir);
    }
}
