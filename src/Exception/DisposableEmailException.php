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

namespace Nalabdou\DisposableEmailBundle\Exception;

/**
 * Base exception for all DisposableEmailBundle exceptions.
 * Catch this type to handle any bundle-specific error.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
class DisposableEmailException extends \RuntimeException
{
}
