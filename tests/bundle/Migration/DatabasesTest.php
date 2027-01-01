<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\User\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\OraclePlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Platforms\SQLServerPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\Exception\SkipMigration;
use Ibexa\Bundle\User\Migration\InstallSchemaMigration;
use Ibexa\Contracts\DoctrineMigrations\Migrations\SqlPlatform;
use Ibexa\DoctrineSchema\Importer\SchemaImporter;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Every migration has to know every database the platform runs on. One that does not stops the installation.
 */
#[CoversNothing]
final class DatabasesTest extends TestCase
{
    private const string BUNDLE_DIR = __DIR__ . '/../../../src/bundle';

    /**
     * @param class-string<AbstractMigration> $class
     */
    #[DataProvider('provideMigrationsAndDatabases')]
    public function testMigrationKnowsTheDatabase(
        string $class,
        SqlPlatform $database
    ): void {
        $migration = $this->createMigration($class, $database);

        // AbortMigration, for a database that is not known, is not caught
        try {
            $migration->up(new Schema());
        } catch (SkipMigration) {
        }

        $this->addToAssertionCount(1);
    }

    #[DataProvider('provideDatabases')]
    public function testInstallationCreatesEveryTable(SqlPlatform $database): void
    {
        $migration = $this->createMigration(InstallSchemaMigration::class, $database);
        $migration->up(new Schema());

        $created = $this->getCreatedTables($migration);
        self::assertCount(count($this->getTableNames()), $created);
        if ($database === SqlPlatform::ORACLE || $database === SqlPlatform::SQLSERVER) {
            self::assertEqualsCanonicalizing($this->getTableNames(), $created);
        }
    }

    #[DataProvider('provideDatabases')]
    public function testInstallationLeavesExistingTablesAlone(SqlPlatform $database): void
    {
        $migration = $this->createMigration(InstallSchemaMigration::class, $database);
        $migration->up((new SchemaImporter())->importFromFile(self::BUNDLE_DIR . '/Resources/config/storage/schema.yaml'));

        self::assertSame([], $migration->getSql());
    }

    /**
     * An installation that stopped in the middle can have one table and not the other.
     */
    #[DataProvider('provideDatabasesWithoutSqlFile')]
    public function testInstallationCreatesOnlyTheMissingTables(SqlPlatform $database): void
    {
        foreach ($this->getTableNames() as $existing) {
            $schema = (new SchemaImporter())->importFromFile(self::BUNDLE_DIR . '/Resources/config/storage/schema.yaml');
            foreach ($this->getTableNames() as $name) {
                if ($name !== $existing) {
                    $schema->dropTable($name);
                }
            }

            $migration = $this->createMigration(InstallSchemaMigration::class, $database);
            $migration->up($schema);

            self::assertEqualsCanonicalizing(
                array_diff($this->getTableNames(), [$existing]),
                $this->getCreatedTables($migration)
            );
        }
    }

    /**
     * @return iterable<string, array{SqlPlatform}>
     */
    public static function provideDatabasesWithoutSqlFile(): iterable
    {
        yield 'oracle' => [SqlPlatform::ORACLE];
        yield 'sqlserver' => [SqlPlatform::SQLSERVER];
    }

    /**
     * @return iterable<string, array{SqlPlatform}>
     */
    public static function provideDatabases(): iterable
    {
        foreach (SqlPlatform::all() as $database) {
            yield $database->value => [$database];
        }
    }

    /**
     * @return iterable<string, array{class-string<AbstractMigration>, SqlPlatform}>
     */
    public static function provideMigrationsAndDatabases(): iterable
    {
        $files = glob(self::BUNDLE_DIR . '/Migration/*Migration.php');
        foreach ($files === false ? [] : $files as $file) {
            $name = basename($file, '.php');
            /** @var class-string<AbstractMigration> $class */
            $class = 'Ibexa\\Bundle\\User\\Migration\\' . $name;
            foreach (SqlPlatform::all() as $database) {
                yield $name . ' on ' . $database->value => [$class, $database];
            }
        }
    }

    /**
     * @param class-string<AbstractMigration> $class
     */
    private function createMigration(
        string $class,
        SqlPlatform $database
    ): AbstractMigration {
        $connection = self::createStub(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn($this->createPlatform($database));
        $connection->method('fetchOne')->willReturn(false);

        return new $class($connection, new NullLogger());
    }

    /**
     * @return list<string>
     */
    private function getCreatedTables(AbstractMigration $migration): array
    {
        $created = [];
        foreach ($migration->getSql() as $query) {
            if (preg_match('/^CREATE TABLE\s+["`\[]?(\w+)/i', $query->getStatement(), $match) === 1) {
                $created[] = strtolower($match[1]);
            }
        }

        return $created;
    }

    private function createPlatform(SqlPlatform $database): AbstractPlatform
    {
        return match ($database) {
            SqlPlatform::MYSQL => new MySQLPlatform(),
            SqlPlatform::MARIADB => new MariaDBPlatform(),
            SqlPlatform::POSTGRESQL => new PostgreSQLPlatform(),
            SqlPlatform::SQLITE => new SQLitePlatform(),
            SqlPlatform::ORACLE => new OraclePlatform(),
            SqlPlatform::SQLSERVER => new SQLServerPlatform(),
        };
    }

    /**
     * @return list<string>
     */
    private function getTableNames(): array
    {
        $schema = (new SchemaImporter())->importFromFile(self::BUNDLE_DIR . '/Resources/config/storage/schema.yaml');

        return array_map(
            static fn ($table): string => strtolower($table->getObjectName()->getUnqualifiedName()->getValue()),
            $schema->getTables()
        );
    }
}
