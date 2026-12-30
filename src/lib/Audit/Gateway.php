<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\User\Audit;

/**
 * @internal
 */
interface Gateway
{
    /**
     * @return list<string> e-mail addresses that several users have
     */
    public function findSharedEmails(): array;

    /**
     * @return list<string>
     */
    public function findLogins(): array;
}
