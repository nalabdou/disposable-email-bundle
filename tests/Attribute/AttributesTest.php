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

namespace Nalabdou\DisposableEmailBundle\Tests\Attribute;

use Nalabdou\DisposableEmailBundle\Attribute\AsDomain;
use Nalabdou\DisposableEmailBundle\Attribute\AsDomainList;
use Nalabdou\DisposableEmailBundle\Attribute\AsDomainLoader;
use Nalabdou\DisposableEmailBundle\Attribute\AsWhitelistedDomain;
use Nalabdou\DisposableEmailBundle\Attribute\AsWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Loader\AttributeDomainLoader;
use Nalabdou\DisposableEmailBundle\Provider\AttributeWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\ConstantDomainFixture;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\DisposableEmailEnum;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\InlineDomainListFixture;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\OverrideDomainFixture;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\OverrideWhitelistFixture;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\RepeatableDomainListFixture;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\StaticMethodDomainListFixture;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\TaggedLoaderFixture;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\TaggedWhitelistFixture;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\TrustedDomainEnum;
use Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute\WhitelistConstantFixture;
use PHPUnit\Framework\TestCase;

final class AttributesTest extends TestCase
{
    public function testAsDomainLoaderDefaultValues(): void
    {
        $attr = new AsDomainLoader();

        self::assertSame(0, $attr->priority);
        self::assertNull($attr->name);
    }

    public function testAsDomainLoaderCustomValues(): void
    {
        $attr = new AsDomainLoader(priority: 25, name: 'my_loader');

        self::assertSame(25, $attr->priority);
        self::assertSame('my_loader', $attr->name);
    }

    public function testAsDomainLoaderAttributeIsReadableViaReflection(): void
    {
        $ref = new \ReflectionClass(TaggedLoaderFixture::class);
        $attrs = $ref->getAttributes(AsDomainLoader::class);

        self::assertCount(1, $attrs);

        /** @var AsDomainLoader $attr */
        $attr = $attrs[0]->newInstance();

        self::assertSame(30, $attr->priority);
        self::assertSame('fixture_loader', $attr->name);
    }

    public function testAsWhitelistProviderDefaultValues(): void
    {
        $attr = new AsWhitelistProvider();

        self::assertNull($attr->description);
    }

    public function testAsWhitelistProviderWithDescription(): void
    {
        $attr = new AsWhitelistProvider(description: 'Company domains');

        self::assertSame('Company domains', $attr->description);
    }

    public function testAsWhitelistProviderIsReadableViaReflection(): void
    {
        $ref = new \ReflectionClass(TaggedWhitelistFixture::class);
        $attrs = $ref->getAttributes(AsWhitelistProvider::class);

        self::assertCount(1, $attrs);

        /** @var AsWhitelistProvider $attr */
        $attr = $attrs[0]->newInstance();

        self::assertSame('Fixture whitelist', $attr->description);
    }

    public function testAsDomainLoadsConstantValues(): void
    {
        $loader = new AttributeDomainLoader();
        $loader->registerDomainClass(ConstantDomainFixture::class);

        $domains = \iterator_to_array($loader->load(), false);

        self::assertContains('mailinator.com', $domains);
        self::assertContains('guerrillamail.com', $domains);
    }

    public function testAsDomainSkipsUntaggedConstants(): void
    {
        $loader = new AttributeDomainLoader();
        $loader->registerDomainClass(ConstantDomainFixture::class);

        $domains = \iterator_to_array($loader->load(), false);

        // 'gmail.com' is on SAFE with no attribute — must not appear
        self::assertNotContains('gmail.com', $domains);
    }

    public function testAsDomainRespectsExplicitDomainOverride(): void
    {
        $loader = new AttributeDomainLoader();
        $loader->registerDomainClass(OverrideDomainFixture::class);

        $domains = \iterator_to_array($loader->load(), false);

        self::assertContains('override-domain.com', $domains);
        self::assertNotContains('original-value.com', $domains);
    }

    public function testAsDomainNormalizesCase(): void
    {
        $loader = new AttributeDomainLoader();
        $loader->registerDomainClass(ConstantDomainFixture::class);

        $domains = \iterator_to_array($loader->load(), false);

        // All output must be lowercase
        foreach ($domains as $domain) {
            self::assertSame(\strtolower($domain), $domain);
        }
    }

    public function testAsDomainWorksOnStringBackedEnum(): void
    {
        $loader = new AttributeDomainLoader();
        $loader->registerDomainClass(DisposableEmailEnum::class);

        $domains = \iterator_to_array($loader->load(), false);

        self::assertContains('trashmail.com', $domains);
        self::assertContains('tempmail.io', $domains);
        self::assertNotContains('gmail.com', $domains);
    }

    public function testAsDomainListInlineDomainsAreLoaded(): void
    {
        $loader = new AttributeDomainLoader();
        $loader->registerDomainList(
            InlineDomainListFixture::class,
            new AsDomainList(domains: ['fakeinbox.com', 'throwaway.email', 'MAILNULL.COM']),
        );

        $domains = \iterator_to_array($loader->load(), false);

        self::assertContains('fakeinbox.com', $domains);
        self::assertContains('throwaway.email', $domains);
        // Must be lowercased
        self::assertContains('mailnull.com', $domains);
        self::assertNotContains('MAILNULL.COM', $domains);
    }

    public function testAsDomainListStaticMethodDomainsAreLoaded(): void
    {
        $loader = new AttributeDomainLoader();
        $loader->registerDomainList(
            StaticMethodDomainListFixture::class,
            new AsDomainList(method: 'getDomains'),
        );

        $domains = \iterator_to_array($loader->load(), false);

        self::assertContains('spambox.info', $domains);
        self::assertContains('discard.email', $domains);
    }

    public function testAsDomainListFiltersDomainsWithoutDot(): void
    {
        $loader = new AttributeDomainLoader();
        $loader->registerDomainList(
            InlineDomainListFixture::class,
            new AsDomainList(domains: ['nodot', 'valid.com', '']),
        );

        $domains = \iterator_to_array($loader->load(), false);

        self::assertContains('valid.com', $domains);
        self::assertNotContains('nodot', $domains);
        self::assertNotContains('', $domains);
    }

    public function testAsDomainListRepeatableOnSameClass(): void
    {
        $loader = new AttributeDomainLoader();

        // Simulate two #[AsDomainList] on RepeatableDomainListFixture
        $loader->registerDomainList(RepeatableDomainListFixture::class, new AsDomainList(domains: ['first-list.com']));
        $loader->registerDomainList(RepeatableDomainListFixture::class, new AsDomainList(domains: ['second-list.com']));

        $domains = \iterator_to_array($loader->load(), false);

        self::assertContains('first-list.com', $domains);
        self::assertContains('second-list.com', $domains);
    }

    public function testAsDomainListAttributeDefaults(): void
    {
        $attr = new AsDomainList();

        self::assertSame([], $attr->domains);
        self::assertNull($attr->method);
        self::assertSame(0, $attr->priority);
        self::assertNull($attr->name);
    }

    public function testAsDomainListAttributeCustomValues(): void
    {
        $attr = new AsDomainList(
            domains: ['a.com'],
            method: null,
            priority: 99,
            name: 'my_list',
        );

        self::assertSame(['a.com'], $attr->domains);
        self::assertSame(99, $attr->priority);
        self::assertSame('my_list', $attr->name);
    }

    public function testAttributeDomainLoaderIsDisabledWhenEmpty(): void
    {
        $loader = new AttributeDomainLoader();

        self::assertFalse($loader->isEnabled());
    }

    public function testAttributeDomainLoaderIsEnabledAfterRegisteringClass(): void
    {
        $loader = new AttributeDomainLoader();
        $loader->registerDomainClass(ConstantDomainFixture::class);

        self::assertTrue($loader->isEnabled());
    }

    public function testAttributeDomainLoaderIsEnabledAfterRegisteringList(): void
    {
        $loader = new AttributeDomainLoader();
        $loader->registerDomainList(InlineDomainListFixture::class, new AsDomainList(domains: ['x.com']));

        self::assertTrue($loader->isEnabled());
    }

    public function testAttributeDomainLoaderNameIsAttribute(): void
    {
        $loader = new AttributeDomainLoader();

        self::assertSame('attribute', $loader->getName());
    }

    public function testAsWhitelistedDomainLoadsConstantValues(): void
    {
        $provider = new AttributeWhitelistProvider();
        $provider->registerClass(WhitelistConstantFixture::class);

        $domains = \iterator_to_array($provider->getWhitelistedDomains(), false);

        self::assertContains('mycompany.com', $domains);
        self::assertContains('trusted-partner.org', $domains);
    }

    public function testAsWhitelistedDomainSkipsUntaggedConstants(): void
    {
        $provider = new AttributeWhitelistProvider();
        $provider->registerClass(WhitelistConstantFixture::class);

        $domains = \iterator_to_array($provider->getWhitelistedDomains(), false);

        self::assertNotContains('some-other.com', $domains);
    }

    public function testAsWhitelistedDomainRespectsExplicitOverride(): void
    {
        $provider = new AttributeWhitelistProvider();
        $provider->registerClass(OverrideWhitelistFixture::class);

        $domains = \iterator_to_array($provider->getWhitelistedDomains(), false);

        self::assertContains('real-override.com', $domains);
        self::assertNotContains('not-this-value.com', $domains);
    }

    public function testAsWhitelistedDomainWorksOnStringBackedEnum(): void
    {
        $provider = new AttributeWhitelistProvider();
        $provider->registerClass(TrustedDomainEnum::class);

        $domains = \iterator_to_array($provider->getWhitelistedDomains(), false);

        self::assertContains('staging.mycompany.com', $domains);
        self::assertNotContains('unknown.com', $domains);
    }

    public function testAsWhitelistedDomainWithEmptyProviderYieldsNothing(): void
    {
        $provider = new AttributeWhitelistProvider();

        $domains = \iterator_to_array($provider->getWhitelistedDomains(), false);

        self::assertSame([], $domains);
    }

    public function testAsWhitelistedDomainNormalizesCase(): void
    {
        // Simulate a constant value with mixed case
        $provider = new AttributeWhitelistProvider();
        $provider->registerClass(WhitelistConstantFixture::class);

        foreach (\iterator_to_array($provider->getWhitelistedDomains(), false) as $domain) {
            self::assertSame(\strtolower($domain), $domain, "Domain '$domain' is not lowercase");
        }
    }

    public function testAsDomainAttributeTargetsClassConstants(): void
    {
        $ref = new \ReflectionClass(AsDomain::class);
        $attrs = $ref->getAttributes(\Attribute::class);

        self::assertCount(1, $attrs);

        $flags = $attrs[0]->getArguments()[0];

        self::assertSame(\Attribute::TARGET_CLASS_CONSTANT, $flags);
    }

    public function testAsDomainListIsRepeatable(): void
    {
        $ref = new \ReflectionClass(AsDomainList::class);
        $attrs = $ref->getAttributes(\Attribute::class);

        $flags = $attrs[0]->getArguments()[0];

        self::assertTrue(
            (bool) ($flags & \Attribute::IS_REPEATABLE),
            '#[AsDomainList] must be repeatable',
        );
    }

    public function testAsWhitelistedDomainAttributeTargetsClassConstants(): void
    {
        $ref = new \ReflectionClass(AsWhitelistedDomain::class);
        $attrs = $ref->getAttributes(\Attribute::class);

        $flags = $attrs[0]->getArguments()[0];

        self::assertSame(\Attribute::TARGET_CLASS_CONSTANT, $flags);
    }

    public function testAsDomainLoaderAttributeTargetsClass(): void
    {
        $ref = new \ReflectionClass(AsDomainLoader::class);
        $attrs = $ref->getAttributes(\Attribute::class);

        $flags = $attrs[0]->getArguments()[0];

        self::assertSame(\Attribute::TARGET_CLASS, $flags);
    }

    public function testAsWhitelistProviderAttributeTargetsClass(): void
    {
        $ref = new \ReflectionClass(AsWhitelistProvider::class);
        $attrs = $ref->getAttributes(\Attribute::class);

        $flags = $attrs[0]->getArguments()[0];

        self::assertSame(\Attribute::TARGET_CLASS, $flags);
    }
}
