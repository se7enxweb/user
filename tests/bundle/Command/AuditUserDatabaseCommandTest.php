<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\User\Command;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Table;
use Ibexa\Bundle\User\Command\AuditUserDatabaseCommand;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\UserService;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentTypeGroup;
use Ibexa\Core\FieldType\User\Type;
use Ibexa\Core\FieldType\User\UserStorage\Gateway\DoctrineStorage;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinitionCollection;
use Ibexa\User\Audit\DoctrineGateway;
use Ibexa\User\Audit\Gateway;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class AuditUserDatabaseCommandTest extends TestCase
{
    public function testChecksLoginsWithGateway(): void
    {
        $this->assertAudit(new DoctrineGateway($this->createDatabase()));
    }

    /**
     * The container a site in production has built before the update passes the connection.
     */
    public function testChecksLoginsWithConnectionOfOlderContainer(): void
    {
        $this->assertAudit($this->createDatabase());
    }

    /**
     * Without a name in the attribute, Symfony creates the command at every start of the console.
     */
    public function testNameIsKnownWithoutCreatingCommand(): void
    {
        $attributes = (new ReflectionClass(AuditUserDatabaseCommand::class))->getAttributes(AsCommand::class);

        self::assertCount(1, $attributes);
        self::assertSame('ibexa:user:audit-database', $attributes[0]->newInstance()->name);
    }

    private function assertAudit(Gateway|Connection $gateway): void
    {
        $contentType = $this->createMock(ContentType::class);
        $contentType->method('getFieldDefinitionsOfType')->willReturn(new FieldDefinitionCollection([
            new FieldDefinition([
                'identifier' => 'user_account',
                'fieldTypeIdentifier' => 'ibexa_user',
                'fieldSettings' => [Type::REQUIRE_UNIQUE_EMAIL => false, Type::USERNAME_PATTERN => '^[a-z]+$'],
            ]),
        ]));

        $contentTypeService = $this->createMock(ContentTypeService::class);
        $contentTypeService->method('loadContentTypeGroups')->willReturn([$this->createMock(ContentTypeGroup::class)]);
        $contentTypeService->method('loadContentTypes')->willReturn([$contentType]);

        $tester = new CommandTester(new AuditUserDatabaseCommand(
            $contentTypeService,
            $this->createMock(UserService::class),
            $gateway
        ));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('Login No Match does not match', $tester->getDisplay());
        self::assertStringNotContainsString('Login editor does not match', $tester->getDisplay());
    }

    private function createDatabase(): Connection
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        $table = new Table(DoctrineStorage::USER_TABLE);
        $table->addColumn('login', 'string', ['length' => 150]);
        $connection->createSchemaManager()->createTable($table);

        foreach (['editor', 'No Match'] as $login) {
            $connection->insert(DoctrineStorage::USER_TABLE, ['login' => $login]);
        }

        return $connection;
    }
}
