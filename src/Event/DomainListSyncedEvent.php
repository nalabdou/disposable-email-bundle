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

namespace Nalabdou\DisposableEmailBundle\Event;

use Nalabdou\DisposableEmailBundle\Contract\SyncResult;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched after the domain list sync command completes
 * (regardless of success/failure).
 *
 * Subscribe to this event to:
 *  - Notify a Slack channel when sync fails
 *  - Warm up your cache immediately after sync
 *  - Record sync metrics in your monitoring system
 *
 * Event name: disposable_email.synced
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class DomainListSyncedEvent extends Event
{
    public const NAME = 'disposable_email.synced';

    /** @param SyncResult[] $results */
    public function __construct(
        private readonly array $results,
        private readonly int $totalDomains,
    ) {
    }

    /** @return SyncResult[] */
    public function getResults(): array
    {
        return $this->results;
    }

    public function getTotalDomains(): int
    {
        return $this->totalDomains;
    }

    public function hasFailures(): bool
    {
        foreach ($this->results as $result) {
            if (!$result->isSuccess()) {
                return true;
            }
        }

        return false;
    }

    public function isFullSuccess(): bool
    {
        return !$this->hasFailures();
    }
}
