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

use Nalabdou\DisposableEmailBundle\Attribute\AsDomain;

final class PassTestConstantDomains
{
    #[AsDomain]
    public const A = 'pass-test-a.com';

    #[AsDomain]
    public const B = 'pass-test-b.com';

    public const IGNORED = 'not-disposable.com';
}
