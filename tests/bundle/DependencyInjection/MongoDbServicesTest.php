<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\User\DependencyInjection;

use Ibexa\Bundle\User\DependencyInjection\IbexaUserExtension;
use Ibexa\Core\Persistence\Legacy\MongoDb\Storage;
use Ibexa\DoctrineSchema\MongoDb\CollectionProvider;
use Ibexa\User\Invitation\Persistence\MongoDbCollections;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class MongoDbServicesTest extends TestCase
{
    private const string CONFIG = __DIR__ . '/../../../src/bundle/Resources/config';

    /**
     * The interface of the collections is missing in older versions of doctrine-schema. A service whose class cannot be
     * loaded stops every start of a site, also of one on SQL.
     */
    public function testServicesForMongoDbAreNotInTheFilesThatAreAlwaysLoaded(): void
    {
        $container = new ContainerBuilder();
        (new YamlFileLoader($container, new FileLocator(self::CONFIG)))->load('services.yaml');

        self::assertSame([], $this->findServicesForMongoDb($container));
    }

    public function testServicesForMongoDbAreLoadedWhenCoreKnowsThatDatabase(): void
    {
        $container = new ContainerBuilder();
        (new IbexaUserExtension())->load([], $container);

        $isKnown = class_exists(Storage::class) && interface_exists(CollectionProvider::class);

        self::assertSame($isKnown, $container->hasDefinition(MongoDbCollections::class));
        self::assertSame($isKnown, $this->findServicesForMongoDb($container) !== []);
    }

    /**
     * @return list<string>
     */
    private function findServicesForMongoDb(ContainerBuilder $container): array
    {
        return array_keys(
            $container->findTaggedServiceIds('ibexa.mongodb.collections')
            + $container->findTaggedServiceIds('ibexa.mongodb.replaces')
        );
    }
}
