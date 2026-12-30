<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\User\Invitation\Persistence;

use Ibexa\Contracts\User\Invitation\Persistence\Gateway;
use Ibexa\Contracts\User\Invitation\Persistence\InvitationUpdateStruct;
use Ibexa\Contracts\User\Invitation\Query\InvitationFilter;
use Ibexa\Core\Base\Exceptions\NotFoundException;
use Ibexa\Core\Persistence\Legacy\MongoDb\Storage;

/**
 * @internal
 *
 * @phpstan-import-type TInvitationData from \Ibexa\Contracts\User\Invitation\Persistence\Gateway
 */
final readonly class MongoDbGateway implements Gateway
{
    private const array INVITATION_COLUMNS = ['id', 'email', 'hash', 'site_access_name', 'creation_date', 'used'];
    private const array ASSIGNMENT_COLUMNS = [
        'invitation_id',
        'role_id',
        'user_group_id',
        'limitation_type',
        'limitation_value',
    ];

    public function __construct(
        private Storage $storage
    ) {}

    public function addInvitation(
        string $email,
        string $siteAccessName,
        string $hash,
        ?int $roleId = null,
        ?int $userGroupId = null,
        ?string $limitation = null,
        ?string $limitationValue = null
    ): array {
        $invitationId = $this->storage->insert(MongoDbCollections::INVITATION, [
            'email' => $email,
            'site_access_name' => $siteAccessName,
            'hash' => $hash,
            'creation_date' => time(),
            'used' => false,
        ]);
        $this->storage->insert(MongoDbCollections::ASSIGNMENT, [
            'invitation_id' => $invitationId,
            'user_group_id' => $userGroupId,
            'role_id' => $roleId,
            'limitation_type' => $limitation,
            'limitation_value' => $limitationValue,
        ]);

        return $this->getInvitationByEmail($email);
    }

    public function getInvitation(string $hash): array
    {
        return $this->findRows(['hash' => $hash])[0] ?? throw new NotFoundException('invitation', $hash);
    }

    public function invitationExistsForEmail(string $email): bool
    {
        return $this->storage->count(MongoDbCollections::INVITATION, ['email' => $email]) > 0;
    }

    /**
     * @phpstan-return TInvitationData
     */
    public function getInvitationByEmail(string $email): array
    {
        return $this->findRows(['email' => $email])[0] ?? throw new NotFoundException('invitation', $email);
    }

    public function findInvitations(?InvitationFilter $filter = null): array
    {
        $assignment = [];
        if ($filter?->getRole() !== null) {
            $assignment['role_id'] = $filter->getRole()->id;
        }
        if ($filter?->getUserGroup() !== null) {
            $assignment['user_group_id'] = $filter->getUserGroup()->id;
        }

        $invitation = [];
        if ($filter?->getIsUsed() !== null) {
            $invitation['used'] = $filter->getIsUsed();
        }
        if ($assignment === []) {
            return $this->findRows($invitation);
        }

        return $this->storage->readAtOnce(fn (): array => $this->findRows($invitation + ['id' => [
            'in' => $this->storage->findColumn(MongoDbCollections::ASSIGNMENT, 'invitation_id', $assignment),
        ]]));
    }

    public function updateInvitation(
        string $hash,
        InvitationUpdateStruct $updateStruct
    ): void {
        $values = array_filter(
            [
                'creation_date' => $updateStruct->getCreatedAt(),
                'used' => $updateStruct->getIsUsed(),
                'hash' => $updateStruct->getHash(),
            ],
            static fn (mixed $value): bool => $value !== null
        );
        if ($values !== []) {
            $this->storage->update(MongoDbCollections::INVITATION, ['hash' => $hash], $values);
        }
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @phpstan-return list<TInvitationData>
     */
    private function findRows(array $filter): array
    {
        return $this->storage->readAtOnce(fn (): array => $this->readRows($filter));
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @phpstan-return list<TInvitationData>
     */
    private function readRows(array $filter): array
    {
        $invitations = $this->storage->findColumns(
            MongoDbCollections::INVITATION,
            self::INVITATION_COLUMNS,
            $filter,
            ['id' => 1]
        );
        $assignments = $invitations === [] ? [] : array_column($this->storage->findColumns(
            MongoDbCollections::ASSIGNMENT,
            self::ASSIGNMENT_COLUMNS,
            ['invitation_id' => ['in' => array_column($invitations, 'id')]]
        ), null, 'invitation_id');

        $rows = [];
        foreach ($invitations as $invitation) {
            $assignment = $assignments[$invitation['id']] ?? array_fill_keys(self::ASSIGNMENT_COLUMNS, null);
            unset($invitation['id'], $assignment['invitation_id']);
            $rows[] = $invitation + $assignment;
        }

        /** @phpstan-var list<TInvitationData> */
        return $rows;
    }
}
