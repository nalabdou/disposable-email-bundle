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
 * Thrown when a remote sync fails completely (all URLs failed).
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class SyncException extends DisposableEmailException
{
    public static function allUrlsFailed(): self
    {
        return new self('All remote domain list URLs failed to sync. Check network connectivity and remote_urls configuration.');
    }
}
