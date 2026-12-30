<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\User\Audit;

use Doctrine\DBAL\Connection;
use Ibexa\Core\FieldType\User\UserStorage\Gateway\DoctrineStorage;

/**
 * @internal
 */
final readonly class DoctrineGateway implements Gateway
{
    public function __construct(
        private Connection $connection
    ) {}

    public function findSharedEmails(): array
    {
        $query = $this->connection->createQueryBuilder();
        $query
            ->select('email')
            ->from(DoctrineStorage::USER_TABLE)
            ->groupBy('email')
            ->having('COUNT(email) > 1');

        return array_map('strval', $query->executeQuery()->fetchFirstColumn());
    }

    public function findLogins(): array
    {
        $query = $this->connection->createQueryBuilder();
        $query
            ->select('login')
            ->from(DoctrineStorage::USER_TABLE);

        return array_map('strval', $query->executeQuery()->fetchFirstColumn());
    }
}
