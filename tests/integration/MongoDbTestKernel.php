<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\User;

use Ibexa\Bundle\Core\IbexaCoreBundle;
use Ibexa\Tests\Integration\Core\Persistence\MongoDb\TestDataTrait;
use ReflectionClass;
use Symfony\Component\Config\Loader\LoaderInterface;

/**
 * The same kernel for a DATABASE_URL of MongoDB, which gets its data anew before each test.
 */
final class MongoDbTestKernel extends IbexaTestKernel
{
    use TestDataTrait;

    #[\Override]
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        parent::registerContainerConfiguration($loader);

        $core = dirname((string)(new ReflectionClass(IbexaCoreBundle::class))->getFileName(), 4);
        $loader->load($core . '/tests/bundle/Core/Resources/services/mongodb-services.yaml');
    }
}
