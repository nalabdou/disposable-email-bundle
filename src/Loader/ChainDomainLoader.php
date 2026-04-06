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

namespace Nalabdou\DisposableEmailBundle\Loader;

use Nalabdou\DisposableEmailBundle\Contract\DomainLoaderInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Aggregates all tagged DomainLoaderInterface implementations and merges
 * their output into a single de-duplicated hash-map.
 *
 * Loaders are iterated in priority order (highest first).
 * Each domain is tracked back to the first loader that produced it so
 * CheckResult::$detectedBy can identify the source.
 *
 * This is the only service that DisposableEmailChecker talks to.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class ChainDomainLoader
{
    private array $loaders = [];

    public function __construct(
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
    }

    public function addLoader(DomainLoaderInterface $loader, int $priority = 0): void
    {
        $this->loaders[] = ['loader' => $loader, 'priority' => $priority];
    }

    /**
     * Build and return the full domain → loader-name map.
     *
     * @return array<string, string> domain => loaderName
     */
    public function build(): array
    {
        $sorted = $this->getSortedLoaders();
        $domains = [];

        foreach ($sorted as $entry) {
            $loader = $entry['loader'];

            if (!$loader->isEnabled()) {
                $this->logger->debug('[DisposableEmail] Loader "{name}" is disabled, skipping.', [
                    'name' => $loader->getName(),
                ]);
                continue;
            }

            $count = 0;

            try {
                foreach ($loader->load() as $domain) {
                    if (!isset($domains[$domain])) {
                        $domains[$domain] = $loader->getName();
                    }
                    ++$count;
                }
            } catch (\Throwable $e) {
                $this->logger->error('[DisposableEmail] Loader "{name}" threw an exception: {message}', [
                    'name' => $loader->getName(),
                    'message' => $e->getMessage(),
                    'exception' => $e,
                ]);
            }

            $this->logger->debug('[DisposableEmail] Loader "{name}" contributed {count} domain(s).', [
                'name' => $loader->getName(),
                'count' => $count,
            ]);
        }

        return $domains;
    }

    private function getSortedLoaders(): array
    {
        $loaders = $this->loaders;

        \usort($loaders, static fn (array $a, array $b): int => $b['priority'] <=> $a['priority']);

        return $loaders;
    }

    /** @return DomainLoaderInterface[] */
    public function getLoaders(): array
    {
        return \array_column($this->loaders, 'loader');
    }
}
