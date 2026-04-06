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

use Nalabdou\DisposableEmailBundle\Service\DisposableEmailChecker;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

/**
 * Validator for the NotDisposableEmail constraint. Uses the
 * DisposableEmailChecker service to determine if a given email is disposable.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class NotDisposableEmailValidator extends ConstraintValidator
{
    public function __construct(
        private readonly DisposableEmailChecker $checker,
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof NotDisposableEmail) {
            throw new UnexpectedTypeException($constraint, NotDisposableEmail::class);
        }

        // Null/empty are handled by NotBlank / Email constraints upstream
        if (null === $value || '' === $value) {
            return;
        }

        if (!\is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }

        $result = $this->checker->check($value);

        if (!$result->isDisposable()) {
            return;
        }

        $violation = $this->context
            ->buildViolation($constraint->message)
            ->setParameter('{{ value }}', $this->formatValue($value))
            ->setCode(NotDisposableEmail::DISPOSABLE_EMAIL_DETECTED_ERROR);

        if ($constraint->includeSource && null !== $result->detectedBy) {
            $violation->setParameter('{{ source }}', $result->detectedBy);
        }

        $violation->addViolation();
    }
}
