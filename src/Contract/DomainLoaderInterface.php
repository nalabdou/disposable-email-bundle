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
 * Implement this interface and tag your service with
 * `disposable_email.domain_loader` to contribute disposable domains
 * to the master list from any data source (database, API, Redis, …).
 *
 * Higher priority loaders run first. Bundled loaders use priority 0.
 * Custom loaders should use priority > 0 to override or extend.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
interface DomainLoaderInterface
{
    /**
     * Return an iterable of lowercase domain strings.
     *
     * Implementations MUST be idempotent and SHOULD be as fast as possible,
     * as they are called every time the domain set is (re)built unless caching
     * is enabled.
     *
     * @return iterable<string> e.g. ['mailinator.com', 'guerrillamail.com']
     */
    public function load(): iterable;

    /**
     * A short, unique identifier for this loader (used in debug output).
     *
     * Examples: 'bundled_txt', 'database', 'redis', 'my_api'
     */
    public function getName(): string;

    /**
     * Whether this loader should be skipped during the current request.
     * Useful for loaders with heavy I/O that should only run during sync.
     */
    public function isEnabled(): bool;
}
