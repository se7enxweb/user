<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Bundle\User\Command;

use Doctrine\DBAL\Connection;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\Exceptions\InvalidArgumentException;
use Ibexa\Contracts\Core\Repository\UserService;
use Ibexa\Contracts\Core\Repository\Values\ContentType\FieldDefinition;
use Ibexa\Core\FieldType\User\Type;
use Ibexa\User\Audit\DoctrineGateway;
use Ibexa\User\Audit\Gateway;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'ibexa:user:audit-database', description: 'Checks the emails and logins of all users.')]
final class AuditUserDatabaseCommand extends Command
{
    private readonly Gateway $gateway;

    public function __construct(
        private readonly ContentTypeService $contentTypeService,
        private readonly UserService $userService,
        Gateway|Connection $gateway
    ) {
        // The container a site in production has built before the update still passes the connection
        $this->gateway = $gateway instanceof Connection ? new DoctrineGateway($gateway) : $gateway;

        parent::__construct();
    }

    /**
     * @throws InvalidArgumentException
     */
    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $userFieldDefinitions = $this->getUserFieldDefinitions();

        if ($this->isUniqueEmailRequired($userFieldDefinitions)) {
            $output->writeln('<question>Checking email uniqueness...</question>');

            $nonUniqueEmails = $this->gateway->findSharedEmails();

            if (!empty($nonUniqueEmails)) {
                $output->writeln('');
                $output->writeln(sprintf('<error>%d non-unique emails found.</error>', count($nonUniqueEmails)));
                $output->writeln('');

                foreach ($nonUniqueEmails as $email) {
                    $output->writeln(sprintf("<info>Users with '%s' email:</info>", $email));

                    $users = $this->userService->loadUsersByEmail($email);
                    foreach ($users as $user) {
                        $output->writeln(sprintf(' - %s [Login: %s]', $user->getName(), $user->login));
                    }
                }
            }
        }

        $output->writeln('');

        $logins = $this->gateway->findLogins();

        $output->writeln('<question>Checking login format...</question>');

        foreach ($userFieldDefinitions as $userFieldDefinition) {
            $pattern = $userFieldDefinition->fieldSettings[Type::USERNAME_PATTERN];

            $output->writeln('');
            $output->writeln(sprintf("<info>Pattern '%s':</info>", $pattern));

            foreach ($logins as $login) {
                if (!preg_match(sprintf('/%s/', $pattern), $login)) {
                    $output->writeln(sprintf(' - Login %s does not match', $login));
                }
            }
        }

        $output->writeln('');
        $output->writeln('Done.');

        return Command::SUCCESS;
    }

    /**
     * @return list<FieldDefinition>
     */
    private function getUserFieldDefinitions(): array
    {
        $userFieldDefinitions = [];

        $contentTypeGroups = $this->contentTypeService->loadContentTypeGroups();
        foreach ($contentTypeGroups as $contentTypeGroup) {
            $contentTypes = $this->contentTypeService->loadContentTypes($contentTypeGroup);

            foreach ($contentTypes as $contentType) {
                $fieldDefinitions = $contentType->getFieldDefinitionsOfType('ibexa_user');
                if (!$fieldDefinitions->isEmpty()) {
                    $userFieldDefinitions[] = $fieldDefinitions->first();
                }
            }
        }

        return $userFieldDefinitions;
    }

    /**
     * @param list<FieldDefinition> $userFieldDefinitions
     */
    private function isUniqueEmailRequired(array $userFieldDefinitions): bool
    {
        foreach ($userFieldDefinitions as $userFieldDefinition) {
            if ($userFieldDefinition->fieldSettings[Type::REQUIRE_UNIQUE_EMAIL]) {
                return true;
            }
        }

        return false;
    }
}
