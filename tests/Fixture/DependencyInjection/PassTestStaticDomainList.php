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

use Nalabdou\DisposableEmailBundle\Attribute\AsDomainList;

#[AsDomainList(method: 'getDomains', priority: 20)]
final class PassTestStaticDomainList
{
    public static function getDomains(): array
    {
        return ['pass-static-a.com'];
    }
}
