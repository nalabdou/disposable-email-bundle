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

use Nalabdou\DisposableEmailBundle\Contract\SyncResult;
use Nalabdou\DisposableEmailBundle\Event\DomainListSyncedEvent;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Downloads remote disposable-domain lists and persists them to the configured
 * blacklist directory, where the CustomBlacklistLoader picks them up.
 *
 * Each remote URL produces a file: remote_<index>_<urlhash>.txt
 *
 * After syncing, DisposableEmailChecker::reload() is called automatically
 * so the new list takes effect immediately in the same process.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class DomainListSyncer
{
    private const USER_AGENT = 'naldbou/DisposableEmailBundle/1.0 (Symfony; +https://github.com/nalabdou/disposable-email-bundle)';
    private const MAX_REDIRECTS = 5;

    public function __construct(
        private readonly string $blacklistDirectory,
        /** @var array<int, array{url: string, timeout: int}> */
        private readonly array $remoteSources,
        private readonly DisposableEmailChecker $checker,
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * Execute the sync for all configured remote sources.
     *
     * @return SyncResult[]
     */
    public function sync(): array
    {
        $this->ensureDirectory($this->blacklistDirectory);

        $results = [];
        $totalDomains = 0;

        foreach ($this->remoteSources as $index => $source) {
            $result = $this->syncSource($index, $source['url'], $source['timeout']);
            $results[] = $result;
            $totalDomains += $result->domainsLoaded;

            if ($result->isSuccess()) {
                $this->logger->info('[DisposableEmail] Synced {url}: {count} domains in {ms}ms.', [
                    'url' => $result->url,
                    'count' => $result->domainsLoaded,
                    'ms' => \round($result->durationMs, 1),
                ]);
            } else {
                $this->logger->error('[DisposableEmail] Failed to sync {url}: {error}', [
                    'url' => $result->url,
                    'error' => $result->error,
                ]);
            }
        }

        // Bust in-memory + PSR-6 cache so changes take effect immediately
        $this->checker->reload();

        $event = new DomainListSyncedEvent($results, $totalDomains);

        $this->eventDispatcher?->dispatch($event, DomainListSyncedEvent::NAME);

        return $results;
    }

    private function syncSource(int $index, string $url, int $timeout): SyncResult
    {
        $start = \microtime(true);

        $context = \stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $timeout,
                'follow_location' => 1,
                'max_redirects' => self::MAX_REDIRECTS,
                'user_agent' => self::USER_AGENT,
                'ignore_errors' => false,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $raw = @\file_get_contents($url, false, $context);
        $ms = (\microtime(true) - $start) * 1000;

        if (false === $raw) {
            return new SyncResult(
                url: $url,
                success: false,
                domainsLoaded: 0,
                error: \sprintf('HTTP fetch failed for URL: %s', $url),
                durationMs: $ms,
            );
        }

        $domains = $this->parseRaw($raw);

        if ([] === $domains) {
            return new SyncResult(
                url: $url,
                success: false,
                domainsLoaded: 0,
                error: 'Remote file contained no valid domain entries.',
                durationMs: $ms,
            );
        }

        $filename = \sprintf('remote_%d_%s.txt', $index, \substr(\md5($url), 0, 8));
        $destPath = \rtrim($this->blacklistDirectory, '/\\').\DIRECTORY_SEPARATOR.$filename;

        if (false === \file_put_contents($destPath, \implode("\n", $domains)."\n", \LOCK_EX)) {
            return new SyncResult(
                url: $url,
                success: false,
                domainsLoaded: 0,
                error: \sprintf('Could not write file: %s', $destPath),
                durationMs: $ms,
            );
        }

        return new SyncResult(
            url: $url,
            success: true,
            domainsLoaded: \count($domains),
            error: null,
            durationMs: $ms,
        );
    }

    /**
     * Parse raw text into a sorted, deduplicated array of lowercase domains.
     *
     * @return string[]
     */
    private function parseRaw(string $raw): array
    {
        $lines = \preg_split('/\r?\n/', $raw) ?: [];
        $domains = [];

        foreach ($lines as $line) {
            $domain = \strtolower(\trim($line));

            if ('' === $domain || '#' === $domain[0]) {
                continue;
            }

            if (!\str_contains($domain, '.') || \preg_match('/\s/', $domain)) {
                continue;
            }

            $domains[$domain] = true;
        }

        $result = \array_keys($domains);
        \sort($result);

        return $result;
    }

    private function ensureDirectory(string $path): void
    {
        if (!\is_dir($path) && !\mkdir($path, 0o775, true) && !\is_dir($path)) {
            throw new \RuntimeException(\sprintf('Unable to create blacklist directory: %s', $path));
        }
    }
}
