<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\User\Command;

use Ibexa\Bundle\User\Command\AuditUserDatabaseCommand;
use Ibexa\Tests\Integration\User\IbexaKernelTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(AuditUserDatabaseCommand::class)]
final class AuditUserDatabaseCommandTest extends IbexaKernelTestCase
{
    public function testLoginsAreChecked(): void
    {
        self::setAdministratorUser();
        $tester = new CommandTester(self::getServiceByClassName(AuditUserDatabaseCommand::class));

        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('Checking login format...', $tester->getDisplay());
    }
}
