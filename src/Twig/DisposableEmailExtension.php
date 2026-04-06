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

namespace Nalabdou\DisposableEmailBundle\Twig;

use Nalabdou\DisposableEmailBundle\Contract\CheckResult;
use Nalabdou\DisposableEmailBundle\Service\DisposableEmailChecker;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;

/**
 * Provides Twig functions, filters, and tests for checking disposable emails
 * directly in templates.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
final class DisposableEmailExtension extends AbstractExtension
{
    public function __construct(
        private readonly DisposableEmailChecker $checker,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('disposable_email_check', $this->check(...)),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('is_disposable_email', $this->isDisposable(...)),
        ];
    }

    public function getTests(): array
    {
        return [
            new TwigTest('disposable_email', $this->isDisposable(...)),
        ];
    }

    public function check(string $emailOrDomain): CheckResult
    {
        return $this->checker->check($emailOrDomain);
    }

    public function isDisposable(string $emailOrDomain): bool
    {
        return $this->checker->isDisposable($emailOrDomain);
    }
}
