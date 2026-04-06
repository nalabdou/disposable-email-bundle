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

namespace Nalabdou\DisposableEmailBundle\Tests\Fixture\DependencyInjection;

use Nalabdou\DisposableEmailBundle\Attribute\AsDomainLoader;
use Nalabdou\DisposableEmailBundle\Contract\DomainLoaderInterface;

#[AsDomainLoader(priority: 5)]
final class PassTestLoaderNamed implements DomainLoaderInterface
{
    public function load(): iterable
    {
        return [];
    }

    public function getName(): string
    {
        return 'pass_test_named';
    }

    public function isEnabled(): bool
    {
        return true;
    }
}
