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

use Nalabdou\DisposableEmailBundle\Attribute\AsDomain;

enum DisposableEmailEnum: string
{
    #[AsDomain]
    case Trashmail = 'trashmail.com';

    #[AsDomain]
    case Tempmail = 'tempmail.io';

    // No attribute — must NOT be loaded
    case Safe = 'gmail.com';
}
