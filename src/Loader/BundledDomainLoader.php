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
 * Loads the 100K+ domain list that ships inside the bundle's
 * resources/domains/ directory.
 *
 * This loader always runs and acts as the baseline.
 * Priority: -10 (runs before custom loaders so custom additions win).
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class BundledDomainLoader extends AbstractFileLoader
{
    private readonly string $resourceDir;

    public function __construct()
    {
        $this->resourceDir = \dirname(__DIR__, 2).'/resources/domains';
    }

    public function load(): iterable
    {
        yield from $this->parseDirectory($this->resourceDir);
    }

    public function getName(): string
    {
        return 'bundled';
    }
}
