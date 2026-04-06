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

use Nalabdou\DisposableEmailBundle\Attribute\AsWhitelistedDomain;

final class WhitelistConstantFixture
{
    #[AsWhitelistedDomain]
    public const COMPANY = 'mycompany.com';

    #[AsWhitelistedDomain]
    public const PARTNER = 'trusted-partner.org';

    // No attribute — must NOT be whitelisted
    public const RANDOM = 'some-other.com';
}
