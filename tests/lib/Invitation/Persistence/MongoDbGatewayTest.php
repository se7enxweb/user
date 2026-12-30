<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\User\Invitation\Persistence;

use Ibexa\Contracts\User\Invitation\Persistence\InvitationUpdateStruct;
use Ibexa\Contracts\User\Invitation\Query\InvitationFilter;
use Ibexa\Core\Base\Exceptions\NotFoundException;
use Ibexa\Core\FieldType\User\UserStorage\Gateway\DoctrineStorage;
use Ibexa\Core\Persistence\Legacy\MongoDb\Storage;
use Ibexa\Core\Persistence\Legacy\SharedDatabase\ExponentialNames;
use Ibexa\Core\Repository\Values\User\Role;
use Ibexa\DoctrineSchema\MongoDb\CollectionDefinitions;
use Ibexa\DoctrineSchema\MongoDb\Connection;
use Ibexa\DoctrineSchema\MongoDb\ConnectionSettings;
use Ibexa\DoctrineSchema\MongoDb\IdGenerator;
use Ibexa\DoctrineSchema\MongoDb\SchemaInstaller;
use Ibexa\User\Audit\MongoDbGateway as AuditGateway;
use Ibexa\User\Invitation\Persistence\MongoDbCollections;
use Ibexa\User\Invitation\Persistence\MongoDbGateway;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MongoDbGateway::class)]
#[CoversClass(MongoDbCollections::class)]
#[CoversClass(AuditGateway::class)]
final class MongoDbGatewayTest extends TestCase
{
    private Storage $storage;

    private MongoDbGateway $gateway;

    protected function setUp(): void
    {
        $url = getenv('MONGODB_URL');
        if (!is_string($url) || $url === '') {
            self::markTestSkipped('The environment variable MONGODB_URL names no server');
        }
        $connection = new Connection(ConnectionSettings::fromUrl($url));
        $connection->runOutsideTransaction(['dropDatabase' => 1]);
        $definitions = new CollectionDefinitions((new MongoDbCollections())->getCollections());
        self::assertSame([], (new SchemaInstaller($connection, $definitions))->install());
        $this->storage = new Storage($connection, $definitions, new IdGenerator($connection), new ExponentialNames());
        $this->gateway = new MongoDbGateway($this->storage);
    }

    public function testInvitationsAreFound(): void
    {
        $added = $this->gateway->addInvitation('one@example.com', 'admin', 'first', 3, 12, 'Section', '[1]');
        $this->gateway->addInvitation('two@example.com', 'admin', 'second');

        self::assertSame($added, $this->gateway->getInvitation('first'));
        self::assertSame([3, 12, 'Section', '[1]'], [
            $added['role_id'],
            $added['user_group_id'],
            $added['limitation_type'],
            $added['limitation_value'],
        ]);
        self::assertNull($this->gateway->getInvitation('second')['role_id']);
        self::assertTrue($this->gateway->invitationExistsForEmail('two@example.com'));
        self::assertFalse($this->gateway->invitationExistsForEmail('three@example.com'));
        self::assertCount(2, $this->gateway->findInvitations());
        self::assertSame([$added], $this->gateway->findInvitations(new InvitationFilter(new Role(['id' => 3]))));
        self::assertSame([], $this->gateway->findInvitations(new InvitationFilter(new Role(['id' => 4]))));
        self::assertCount(2, $this->gateway->findInvitations(new InvitationFilter(null, null, false)));
        self::assertSame([], $this->gateway->findInvitations(new InvitationFilter(null, null, true)));
    }

    public function testAnInvitationIsUpdated(): void
    {
        $this->gateway->addInvitation('one@example.com', 'admin', 'first');
        $this->gateway->updateInvitation('first', new InvitationUpdateStruct(100, true, 'changed'));

        $row = $this->gateway->getInvitationByEmail('one@example.com');
        self::assertSame('changed', $row['hash']);
        self::assertSame(100, $row['creation_date']);
        self::assertTrue((bool)$row['used']);

        $this->expectException(NotFoundException::class);
        $this->gateway->getInvitation('first');
    }

    public function testSharedEmailsAreFound(): void
    {
        foreach (['a' => 'same@example.com', 'b' => 'same@example.com', 'c' => 'other@example.com'] as $login => $email) {
            $this->storage->insert(DoctrineStorage::USER_TABLE, [
                'contentobject_id' => ord($login),
                'login' => $login,
                'email' => $email,
            ]);
        }
        $audit = new AuditGateway($this->storage);

        self::assertSame(['same@example.com'], $audit->findSharedEmails());
        self::assertEqualsCanonicalizing(['a', 'b', 'c'], $audit->findLogins());
    }
}
