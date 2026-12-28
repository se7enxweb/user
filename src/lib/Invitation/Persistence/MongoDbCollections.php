<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\User\Invitation\Persistence;

use Ibexa\DoctrineSchema\MongoDb\CollectionProvider;

/**
 * @internal
 */
final class MongoDbCollections implements CollectionProvider
{
    public const string INVITATION = 'ibexa_user_invitation';
    public const string ASSIGNMENT = 'ibexa_user_invitation_assignment';

    public function getCollections(): array
    {
        return [
            self::INVITATION => [
                'counter' => 'id',
                'fields' => [
                    'id' => ['integer', null],
                    'email' => ['text', ''],
                    'site_access_name' => ['text', ''],
                    'hash' => ['text', ''],
                    'creation_date' => ['integer', 0],
                    'used' => ['integer', 0],
                ],
                'indexes' => [
                    'PRIMARY' => [['id'], true],
                    'ibexa_user_invitation_email_uindex' => [['email'], true],
                    'ibexa_user_invitation_hash_uindex' => [['hash'], true],
                ],
            ],
            self::ASSIGNMENT => [
                'counter' => 'id',
                'fields' => [
                    'id' => ['integer', null],
                    'invitation_id' => ['integer', 0],
                    'user_group_id' => ['integer', null],
                    'role_id' => ['integer', null],
                    'limitation_type' => ['text', null],
                    'limitation_value' => ['text', null],
                ],
                'indexes' => [
                    'PRIMARY' => [['id'], true],
                    'ibexa_user_invitation_assignment_invitation_idx' => [['invitation_id'], false],
                ],
            ],
        ];
    }
}
