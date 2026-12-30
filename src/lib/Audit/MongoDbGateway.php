<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\User\Audit;

use Ibexa\Core\FieldType\User\UserStorage\Gateway\DoctrineStorage;
use Ibexa\Core\Persistence\Legacy\MongoDb\Storage;

/**
 * @internal
 */
final readonly class MongoDbGateway implements Gateway
{
    public function __construct(
        private Storage $storage
    ) {}

    public function findSharedEmails(): array
    {
        return array_map(
            'strval',
            array_column($this->storage->findGroups(DoctrineStorage::USER_TABLE, ['email'], [], 1), 'email')
        );
    }

    public function findLogins(): array
    {
        return array_map('strval', array_values($this->storage->findColumn(DoctrineStorage::USER_TABLE, 'login')));
    }
}
