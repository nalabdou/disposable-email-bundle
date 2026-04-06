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
 * Implement this interface and tag your service with
 * `disposable_email.whitelist_provider` to declare domains that should
 * NEVER be flagged as disposable, regardless of what the domain loaders return.
 *
 * Use-cases:
 *  - Internal company domains accidentally appearing in upstream lists
 *  - Customer-specific allowlists stored in a database
 *  - Environment-based allow rules (e.g. allow test domains in dev)
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
interface WhitelistProviderInterface
{
    /**
     * Return an iterable of lowercase domain strings that are whitelisted.
     *
     * @return iterable<string> e.g. ['mycompany.com', 'partner.org']
     */
    public function getWhitelistedDomains(): iterable;
}
