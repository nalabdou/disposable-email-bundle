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

namespace Nalabdou\DisposableEmailBundle\Service;

use Nalabdou\DisposableEmailBundle\Contract\CheckResult;
use Nalabdou\DisposableEmailBundle\Event\DisposableEmailCheckedEvent;
use Nalabdou\DisposableEmailBundle\Loader\ChainDomainLoader;
use Nalabdou\DisposableEmailBundle\Provider\ChainWhitelistProvider;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * The primary service. Inject this anywhere you need to check an email.
 *
 *   if ($checker->isDisposable($email)) { ... }
 *   $result = $checker->check($email);          // rich CheckResult VO
 *
 * Domain resolution order:
 *   1. In-memory cache (per-request, cleared on reload())
 *   2. PSR-6 cache pool (cross-request, if configured)
 *   3. ChainDomainLoader → all tagged DomainLoaderInterface services
 *
 * Whitelist providers are applied after the domain set is built.
 * A whitelisted domain is NEVER disposable, regardless of loader output.
 *
 * An optional EventDispatcher is used to dispatch CheckResult events,
 * enabling logging, auditing, and metrics without coupling.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class DisposableEmailChecker
{
    private const CACHE_KEY_DOMAINS = 'disposable_email.domains';
    private const CACHE_KEY_WHITELIST = 'disposable_email.whitelist';

    /**
     * In-memory domain map: domain => loaderName
     * Populated lazily on first check; cleared by reload().
     *
     * @var array<string, string>|null
     */
    private ?array $domainMap = null;

    /**
     * In-memory whitelist set: domain => true.
     *
     * @var array<string, true>|null
     */
    private ?array $whitelist = null;

    public function __construct(
        private readonly ChainDomainLoader $chainLoader,
        private readonly ChainWhitelistProvider $whitelistProvider,
        private readonly bool $cacheEnabled,
        private readonly int $cacheTtl,
        private readonly string $cacheKeyPrefix,
        private readonly bool $dispatchEvents,
        private readonly ?CacheItemPoolInterface $cache = null,
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * Quick boolean check — the most common call pattern.
     */
    public function isDisposable(string $emailOrDomain): bool
    {
        return $this->check($emailOrDomain)->isDisposable();
    }

    /**
     * Convenience inverse of isDisposable().
     */
    public function isValid(string $emailOrDomain): bool
    {
        return !$this->isDisposable($emailOrDomain);
    }

    /**
     * Rich check — returns a CheckResult value object with full metadata.
     */
    public function check(string $emailOrDomain): CheckResult
    {
        $domain = $this->extractDomain($emailOrDomain);

        if (null === $domain) {
            $result = new CheckResult(
                input: $emailOrDomain,
                domain: '',
                disposable: false,
                whitelisted: false,
                fromCache: false,
                detectedBy: null,
            );

            $this->dispatch($result);

            return $result;
        }

        [$domainMap, $whitelist, $fromCache] = $this->resolveData();

        $whitelisted = isset($whitelist[$domain]);
        $detectedBy = $domainMap[$domain] ?? null;
        $disposable = null !== $detectedBy && !$whitelisted;

        $result = new CheckResult(
            input: $emailOrDomain,
            domain: $domain,
            disposable: $disposable,
            whitelisted: $whitelisted,
            fromCache: $fromCache,
            detectedBy: $detectedBy,
        );

        $this->dispatch($result);

        return $result;
    }

    /**
     * Force a full reload: clears the in-memory cache and, if a PSR-6 pool
     * is configured, also invalidates the cache entries.
     *
     * Call this after syncing a new domain list.
     */
    public function reload(): void
    {
        $this->domainMap = null;
        $this->whitelist = null;

        if ($this->cacheEnabled && null !== $this->cache) {
            $this->cache->deleteItems([
                $this->cacheKeyPrefix.'.'.self::CACHE_KEY_DOMAINS,
                $this->cacheKeyPrefix.'.'.self::CACHE_KEY_WHITELIST,
            ]);

            $this->logger->info('[DisposableEmail] PSR-6 cache invalidated.');
        }
    }

    /**
     * Return the total number of loaded disposable domains.
     * Triggers domain loading if not yet done.
     */
    public function count(): int
    {
        [$domainMap] = $this->resolveData();

        return \count($domainMap);
    }

    /**
     * Return all loaded disposable domains (domain => loaderName).
     * Use for debugging or admin UIs.
     *
     * @return array<string, string>
     */
    public function getDomainMap(): array
    {
        [$domainMap] = $this->resolveData();

        return $domainMap;
    }

    /**
     * Resolve the domain map and whitelist, using cache when configured.
     *
     * @return array{array<string, string>, array<string, true>, bool}
     *                                                                 [domainMap, whitelist, fromCache]
     */
    private function resolveData(): array
    {
        // Fast path: already loaded in this request
        if (null !== $this->domainMap && null !== $this->whitelist) {
            return [$this->domainMap, $this->whitelist, false];
        }

        if ($this->cacheEnabled && null !== $this->cache) {
            return $this->resolveFromCache();
        }

        $this->domainMap = $this->chainLoader->build();
        $this->whitelist = $this->whitelistProvider->build();

        return [$this->domainMap, $this->whitelist, false];
    }

    /**
     * @return array{array<string, string>, array<string, true>, bool}
     */
    private function resolveFromCache(): array
    {
        $domainsKey = $this->cacheKeyPrefix.'.'.self::CACHE_KEY_DOMAINS;
        $whitelistKey = $this->cacheKeyPrefix.'.'.self::CACHE_KEY_WHITELIST;

        $domainItem = $this->cache->getItem($domainsKey);
        $whitelistItem = $this->cache->getItem($whitelistKey);

        if ($domainItem->isHit() && $whitelistItem->isHit()) {
            /** @var array<string, string> $domainMap */
            $domainMap = $domainItem->get();
            /** @var array<string, true> $whitelist */
            $whitelist = $whitelistItem->get();

            $this->domainMap = $domainMap;
            $this->whitelist = $whitelist;

            return [$this->domainMap, $this->whitelist, true];
        }

        $this->domainMap = $this->chainLoader->build();
        $this->whitelist = $this->whitelistProvider->build();

        $domainItem->set($this->domainMap)->expiresAfter($this->cacheTtl);
        $whitelistItem->set($this->whitelist)->expiresAfter($this->cacheTtl);

        $this->cache->saveDeferred($domainItem);
        $this->cache->saveDeferred($whitelistItem);
        $this->cache->commit();

        $this->logger->info('[DisposableEmail] Domain list built and stored in PSR-6 cache ({count} domains).', [
            'count' => \count($this->domainMap),
        ]);

        return [$this->domainMap, $this->whitelist, false];
    }

    /**
     * Extract the domain part from an email address or bare domain string.
     * Returns null for empty or un-parseable input.
     */
    private function extractDomain(string $input): ?string
    {
        $input = \trim($input);

        if ('' === $input) {
            return null;
        }

        $atPos = \strrpos($input, '@');

        $domain = false !== $atPos
            ? \substr($input, $atPos + 1)
            : $input;

        $domain = \strtolower(\trim($domain));

        return '' !== $domain ? $domain : null;
    }

    private function dispatch(CheckResult $result): void
    {
        if (!$this->dispatchEvents || null === $this->eventDispatcher) {
            return;
        }

        $this->eventDispatcher->dispatch(
            new DisposableEmailCheckedEvent($result),
            DisposableEmailCheckedEvent::NAME,
        );
    }
}
