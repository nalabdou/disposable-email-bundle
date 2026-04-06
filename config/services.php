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

use Nalabdou\DisposableEmailBundle\Command\DebugDisposableEmailCommand;
use Nalabdou\DisposableEmailBundle\Command\SyncDisposableEmailListCommand;
use Nalabdou\DisposableEmailBundle\Constraint\NotDisposableEmailValidator;
use Nalabdou\DisposableEmailBundle\Loader\AttributeDomainLoader;
use Nalabdou\DisposableEmailBundle\Loader\BundledDomainLoader;
use Nalabdou\DisposableEmailBundle\Loader\ChainDomainLoader;
use Nalabdou\DisposableEmailBundle\Loader\CustomBlacklistLoader;
use Nalabdou\DisposableEmailBundle\Loader\InlineDomainsLoader;
use Nalabdou\DisposableEmailBundle\Provider\AttributeWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Provider\ChainWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Provider\ConfigWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Service\DisposableEmailChecker;
use Nalabdou\DisposableEmailBundle\Service\DomainListSyncer;
use Nalabdou\DisposableEmailBundle\Twig\DisposableEmailExtension as TwigExtension;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services
        ->set(ChainDomainLoader::class)
        ->arg('$logger', new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE))
        ->public();

    $services
        ->set('disposable_email.loader.bundled', BundledDomainLoader::class)
        ->tag('disposable_email.domain_loader', ['priority' => -10]);

    $services
        ->set('disposable_email.loader.custom', CustomBlacklistLoader::class)
        ->arg('$blacklistDirectory', '%disposable_email.blacklist_directory%')
        ->tag('disposable_email.domain_loader', ['priority' => 0]);

    $services
        ->set('disposable_email.loader.inline', InlineDomainsLoader::class)
        ->arg('$domains', '%disposable_email.extra_domains%')
        ->tag('disposable_email.domain_loader', ['priority' => 10]);

    $services
        ->set(AttributeDomainLoader::class)
        ->tag('disposable_email.domain_loader', ['priority' => 5]);

    $services
        ->set(ChainWhitelistProvider::class)
        ->public();

    $services
        ->set('disposable_email.whitelist.config', ConfigWhitelistProvider::class)
        ->arg('$whitelistedDomains', '%disposable_email.whitelist%')
        ->tag('disposable_email.whitelist_provider');

    $services
        ->set(AttributeWhitelistProvider::class)
        ->tag('disposable_email.whitelist_provider');

    $services
        ->set('disposable_email.checker', DisposableEmailChecker::class)
        ->args([
            '$chainLoader' => new Reference(ChainDomainLoader::class),
            '$whitelistProvider' => new Reference(ChainWhitelistProvider::class),
            '$cacheEnabled' => '%disposable_email.cache.enabled%',
            '$cacheTtl' => '%disposable_email.cache.ttl%',
            '$cacheKeyPrefix' => '%disposable_email.cache.key_prefix%',
            '$dispatchEvents' => '%disposable_email.dispatch_events%',
            '$cache' => null,
            '$eventDispatcher' => new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            '$logger' => new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
        ])
        ->public();

    $services->alias(DisposableEmailChecker::class, 'disposable_email.checker')->public();

    $services
        ->set('disposable_email.syncer', DomainListSyncer::class)
        ->args([
            '$blacklistDirectory' => '%disposable_email.blacklist_directory%',
            '$remoteSources' => '%disposable_email.remote_sources%',
            '$checker' => new Reference('disposable_email.checker'),
            '$eventDispatcher' => new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            '$logger' => new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
        ]);

    $services->alias(DomainListSyncer::class, 'disposable_email.syncer')->public();

    $services
        ->set(NotDisposableEmailValidator::class)
        ->arg('$checker', new Reference('disposable_email.checker'))
        ->tag('validator.constraint_validator');

    $services
        ->set(SyncDisposableEmailListCommand::class)
        ->args([
            '$syncer' => new Reference('disposable_email.syncer'),
            '$checker' => new Reference('disposable_email.checker'),
        ])
        ->tag('console.command');

    $services
        ->set(DebugDisposableEmailCommand::class)
        ->args([
            '$checker' => new Reference('disposable_email.checker'),
            '$chainLoader' => new Reference(ChainDomainLoader::class),
            '$whitelistProvider' => new Reference(ChainWhitelistProvider::class),
        ])
        ->tag('console.command');

    $services
        ->set(TwigExtension::class)
        ->arg('$checker', new Reference('disposable_email.checker'))
        ->tag('twig.extension');
};
