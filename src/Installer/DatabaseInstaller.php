<?php

/*
 * Copyright (c) 2011-2021 Lp Digital
 *
 * This file is part of BackBee Standalone.
 *
 * BackBee is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with BackBee Standalone. If not, see <https://www.gnu.org/licenses/>.
 */

namespace BackBee\Installer;

use BackBee\Command\AbstractCommand;
use BackBee\Command\InstallCommand;
use BackBee\Event\Event;
use App\Helper\StandaloneHelper;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\MySqlPlatform;
use Exception;
use Symfony\Component\Console\Style\StyleInterface;
use function in_array;

/**
 * Class DatabaseInstaller
 *
 * @package BackBee\Installer
 *
 * @author  Djoudi Bensid <djoudi.bensid@lp-digital.fr>
 */
class DatabaseInstaller extends AbstractInstaller
{
    /**
     * Create database.
     *
     * @param StyleInterface $io
     *
     * @return int|void
     */
    public static function createDatabase(StyleInterface $io)
    {
        $io->section('Create database');

        $config = AbstractCommand::parseYaml('doctrine.yml', InstallCommand::CONFIG_REGULAR_YAML)['dbal'];
        $dbname = $config['dbname'];
        unset($config['dbname']);

        try {
            $tmpConn = DriverManager::getConnection($config);
            if (!($tmpConn->getDriver()->getDatabasePlatform() instanceof MySqlPlatform)) {
                $io->error(
                    'BackBee Standalone only support MySQL database, installation aborted.'
                );

                throw new Exception();
            }
        } catch (Exception $exception) {
            $io->error(
                sprintf(
                    '%s : %s :%s',
                    __CLASS__,
                    __FUNCTION__,
                    $exception->getMessage()
                )
            );

            unlink(StandaloneHelper::configDir() . DIRECTORY_SEPARATOR . 'doctrine.yml');

            return 1;
        }

        if (in_array($dbname, $tmpConn->getSchemaManager()->listDatabases(), true)) {
            $io->note(sprintf('Database "%s" already exists.', $dbname));

            return 0;
        }

        $sql = sprintf('CREATE DATABASE `%s`', $dbname);

        if (isset($config['collation'], $config['charset'])) {
            $sql = sprintf('%s CHARACTER SET %s COLLATE %s', $sql, $config['charset'], $config['collation']);
        }

        try {
            $tmpConn->executeUpdate($sql);
        } catch (Exception $exception) {
            $io->error(
                sprintf(
                    '%s : %s :%s',
                    __CLASS__,
                    __FUNCTION__,
                    $exception->getMessage()
                )
            );
        }

        $io->text(sprintf('"%s" has been created.', $dbname));
    }

    /**
     * Update database schema.
     *
     * @param StyleInterface $io
     */
    public function updateDatabaseSchema(StyleInterface $io): void
    {
        $io->section('Update database schema');

        $installer = new Database($this->getApplication());
        $installer->updateBackBeeSchema();
        $installer->updateBundlesSchema();

        $this->getApplication()->getEventDispatcher()->dispatch(
            'database.schema.updated',
            new Event($this->getEntityManager())
        );

        $io->success('Database\'s schema has been updated.');
    }
}
