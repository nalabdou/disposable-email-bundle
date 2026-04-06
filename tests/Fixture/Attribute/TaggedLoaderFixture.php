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

namespace Nalabdou\DisposableEmailBundle\Tests\Fixture\Attribute;

use Nalabdou\DisposableEmailBundle\Attribute\AsDomainLoader;
use Nalabdou\DisposableEmailBundle\Contract\DomainLoaderInterface;

#[AsDomainLoader(priority: 30, name: 'fixture_loader')]
final class TaggedLoaderFixture implements DomainLoaderInterface
{
    public function load(): iterable
    {
        return ['tagged-loader.com'];
    }

    public function getName(): string
    {
        return 'fixture_loader_internal';
    }

    public function isEnabled(): bool
    {
        return true;
    }
}
