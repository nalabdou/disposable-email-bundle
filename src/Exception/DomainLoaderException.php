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
 * Thrown when a DomainLoader fails to load domains.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class DomainLoaderException extends DisposableEmailException
{
    public static function forLoader(string $loaderName, string $reason, ?\Throwable $previous = null): self
    {
        return new self(
            \sprintf('Domain loader "%s" failed: %s', $loaderName, $reason),
            0,
            $previous,
        );
    }
}
