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

namespace Nalabdou\DisposableEmailBundle\Contract;

/**
 * Immutable value object returned by DisposableEmailChecker::check().
 * Carries the verdict plus contextual metadata useful for logging/auditing.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final readonly class CheckResult
{
    public function __construct(
        public readonly string $input,
        public readonly string $domain,
        public readonly bool $disposable,
        public readonly bool $whitelisted,
        public readonly bool $fromCache,
        public readonly ?string $detectedBy,
    ) {
    }

    public function isDisposable(): bool
    {
        return $this->disposable;
    }

    public function isValid(): bool
    {
        return !$this->disposable;
    }

    public function isWhitelisted(): bool
    {
        return $this->whitelisted;
    }

    public function __toString(): string
    {
        $status = $this->disposable ? 'DISPOSABLE' : 'VALID';

        if ($this->whitelisted) {
            $status = 'WHITELISTED';
        }

        return \sprintf(
            '[%s] %s (domain: %s, cache: %s, detected_by: %s)',
            $status,
            $this->input,
            $this->domain,
            $this->fromCache ? 'yes' : 'no',
            $this->detectedBy ?? 'n/a',
        );
    }
}
