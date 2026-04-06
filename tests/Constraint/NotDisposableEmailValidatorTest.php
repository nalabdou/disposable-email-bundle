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

namespace Nalabdou\DisposableEmailBundle\Tests\Constraint;

use Nalabdou\DisposableEmailBundle\Constraint\NotDisposableEmail;
use Nalabdou\DisposableEmailBundle\Constraint\NotDisposableEmailValidator;
use Nalabdou\DisposableEmailBundle\Loader\ChainDomainLoader;
use Nalabdou\DisposableEmailBundle\Loader\InlineDomainsLoader;
use Nalabdou\DisposableEmailBundle\Provider\ChainWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Service\DisposableEmailChecker;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/**
 * @extends ConstraintValidatorTestCase<NotDisposableEmailValidator>
 */
final class NotDisposableEmailValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): ConstraintValidatorInterface
    {
        $chain = new ChainDomainLoader();
        $chain->addLoader(new InlineDomainsLoader(['mailinator.com', 'guerrillamail.com']));

        $checker = new DisposableEmailChecker(
            chainLoader: $chain,
            whitelistProvider: new ChainWhitelistProvider(),
            cacheEnabled: false,
            cacheTtl: 0,
            cacheKeyPrefix: 'test',
            dispatchEvents: false,
        );

        return new NotDisposableEmailValidator($checker);
    }

    public function testDisposableEmailAddsViolation(): void
    {
        $this->validator->validate('user@mailinator.com', new NotDisposableEmail());

        $this->buildViolation('The email address "{{ value }}" uses a disposable email service and is not allowed.')
            ->setParameter('{{ value }}', '"user@mailinator.com"')
            ->setCode(NotDisposableEmail::DISPOSABLE_EMAIL_DETECTED_ERROR)
            ->assertRaised();
    }

    public function testValidEmailPassesWithoutViolation(): void
    {
        $this->validator->validate('user@gmail.com', new NotDisposableEmail());

        $this->assertNoViolation();
    }

    public function testNullValueIsIgnored(): void
    {
        $this->validator->validate(null, new NotDisposableEmail());

        $this->assertNoViolation();
    }

    public function testEmptyStringIsIgnored(): void
    {
        $this->validator->validate('', new NotDisposableEmail());

        $this->assertNoViolation();
    }

    public function testCustomMessage(): void
    {
        $constraint = new NotDisposableEmail(message: 'Custom: disposable email.');

        $this->validator->validate('user@guerrillamail.com', $constraint);

        $this->buildViolation('Custom: disposable email.')
            ->setParameter('{{ value }}', '"user@guerrillamail.com"')
            ->setCode(NotDisposableEmail::DISPOSABLE_EMAIL_DETECTED_ERROR)
            ->assertRaised();
    }
}
