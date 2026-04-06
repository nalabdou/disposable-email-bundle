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

/**
 * Loads domain blacklist files from the user-configured blacklist directory
 * (default: %kernel.project_dir%/var/disposable/).
 *
 * Any .txt file in that directory is loaded.  This includes files written
 * by the sync command (remote_0.txt, remote_1.txt, …) as well as any
 * manually created files.
 *
 * Priority: 0 (after bundled, before nothing)
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class CustomBlacklistLoader extends AbstractFileLoader
{
    public function __construct(
        private readonly string $blacklistDirectory,
    ) {
    }

    public function load(): iterable
    {
        yield from $this->parseDirectory($this->blacklistDirectory);
    }

    public function getName(): string
    {
        return 'custom_blacklist';
    }

    public function isEnabled(): bool
    {
        return \is_dir($this->blacklistDirectory);
    }
}
