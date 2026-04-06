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

namespace Nalabdou\DisposableEmailBundle\Contract;

/**
 * Immutable value object representing the outcome of syncing a single remote URL.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final readonly class SyncResult
{
    public function __construct(
        public readonly string $url,
        public readonly bool $success,
        public readonly int $domainsLoaded,
        public readonly ?string $error,
        public readonly float $durationMs,
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }
}
