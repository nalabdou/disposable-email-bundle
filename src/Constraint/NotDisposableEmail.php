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

namespace Nalabdou\DisposableEmailBundle\Constraint;

use Symfony\Component\Validator\Constraint;

/**
 * Symfony Validator constraint that rejects disposable email addresses.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class NotDisposableEmail extends Constraint
{
    public const DISPOSABLE_EMAIL_DETECTED_ERROR = 'c7f9e1a4-3b2d-4f6a-9c8e-1d5a7b2c4e90';
    public string $message = 'The email address "{{ value }}" uses a disposable email service and is not allowed.';
    /**
     * Optional: explicitly pass the detected-by loader name into the violation.
     * Useful when you want to surface the source in error messages.
     */
    public bool $includeSource = false;

    public function __construct(
        ?string $message = null,
        bool $includeSource = false,
        mixed $options = null,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct($options ?? [], $groups, $payload);

        if (null !== $message) {
            $this->message = $message;
        }

        $this->includeSource = $includeSource;
    }

    public function getTargets(): string|array
    {
        return self::PROPERTY_CONSTRAINT;
    }
}
