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

namespace Nalabdou\DisposableEmailBundle\Event;

use Nalabdou\DisposableEmailBundle\Contract\CheckResult;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched after every call to DisposableEmailChecker::check().
 *
 * Subscribe to this event to:
 *  - Log or audit every disposable-email check
 *  - Collect metrics / analytics
 *  - Trigger custom side-effects (e.g. rate-limiting repeated offenders)
 *
 * Event name: disposable_email.checked
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class DisposableEmailCheckedEvent extends Event
{
    public const NAME = 'disposable_email.checked';

    public function __construct(
        private readonly CheckResult $result,
    ) {
    }

    public function getResult(): CheckResult
    {
        return $this->result;
    }

    public function isDisposable(): bool
    {
        return $this->result->isDisposable();
    }
}
