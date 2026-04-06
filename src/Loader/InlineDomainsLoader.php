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

/**
 * Loads domains declared directly in the bundle configuration under
 * `disposable_email.extra_domains`. Useful for quick one-off additions
 * without needing a separate .txt file.
 *
 * Priority: 10 (runs after file loaders so it always wins)
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class InlineDomainsLoader implements DomainLoaderInterface
{
    /** @param string[] $domains */
    public function __construct(
        private readonly array $domains,
    ) {
    }

    public function load(): iterable
    {
        foreach ($this->domains as $domain) {
            $clean = \strtolower(\trim($domain));

            if ('' !== $clean && \str_contains($clean, '.')) {
                yield $clean;
            }
        }
    }

    public function getName(): string
    {
        return 'inline_config';
    }

    public function isEnabled(): bool
    {
        return [] !== $this->domains;
    }
}
