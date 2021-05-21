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

namespace BackBee\Command;

use BackBee\Installer\DistInstaller;
use BackBee\Installer\ConfigInstaller;
use BackBee\Installer\FolderInstaller;
use BackBee\Installer\ContextInstaller;
use BackBee\Installer\DatabaseInstaller;
use App\Application;
use App\Helper\StandaloneHelper;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class InstallCommand
 *
 * @package BackBee\Command
 *
 * @author  Djoudi Bensid <djoudi.bensid@lp-digital.fr>
 * @author  Cédric Bouillot <cedric.bouillot@lp-digital.fr>
 */
class InstallCommand extends AbstractCommand
{
    public const CONFIG_DIST_YAML = [StandaloneHelper::class, 'distDir'];
    public const CONFIG_REGULAR_YAML = [StandaloneHelper::class, 'configDir'];

    /**
     * Configuration command options
     */
    protected const CONFIG_OPTIONS = [
        'app_name' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Application name',
            'path' => 'config.yml->parameters->app_name',
            'legacy' => true
        ],
        'server_name' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Application url (including protocol - ex : https://www.mysite.com)',
            'path' => null,
            'legacy' => true
        ],
        'db_host' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Database host',
            'path' => 'doctrine.yml->dbal->host',
            'legacy' => true
        ],
        'db_name' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Database name',
            'path' => 'doctrine.yml->dbal->dbname',
            'legacy' => true
        ],
        'db_username' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Database username',
            'path' => 'doctrine.yml->dbal->user',
            'legacy' => true
        ],
        'db_password' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Database password',
            'path' => 'doctrine.yml->dbal->password',
            'legacy' => true
        ],
        'elasticsearch_host' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Elasticsearch host (including port - ex : host:9200)',
            'path' => 'elasticsearch.yml->host',
            'legacy' => true
        ],
        'redis_host' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Redis host',
            'path' => 'redis.yml->host',
            'legacy' => true
        ],
        'mailer_host' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer host',
            'path' => 'mailer.yml->server',
            'legacy' => true
        ],
        'mailer_port' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer port',
            'path' => 'mailer.yml->port',
            'legacy' => true
        ],
        'mailer_from' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer from',
            'path' => 'mailer.yml->email_from',
            'legacy' => true
        ],
        'mailer_username' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer username',
            'path' => 'mailer.yml->username',
            'legacy' => true
        ],
        'mailer_password' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer password',
            'path' => 'mailer.yml->password',
            'legacy' => true
        ],
        'mailer_encryption' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer encryption',
            'path' => 'mailer.yml->encryption',
            'legacy' => true
        ],
        'admin_username' => [
            'mode' => InputOption::VALUE_REQUIRED, 
            'desc' => 'Superadmin username',
            'path' => null,
            'legacy' => true
        ],
        'admin_password' => [
            'mode' => InputOption::VALUE_REQUIRED, 
            'desc' => 'Superadmin password',
            'path' => null,
            'legacy' => true
        ]
    ];

    /**
     * @var SymfonyStyle
     */
    protected $io = null;

    /**
     * @var boolean
     */
    protected $verbose = false;

    /**
     * @var array
     */
    protected $configs = [];

    /**
     * {@inheritDoc}
     */
    protected function configure(): void
    {
        $this->setName('backbee:install')
            ->setDescription('BackBee 4.x Standalone installer')
            ->addOption(
                'env',
                null,
                InputOption::VALUE_OPTIONAL,
                'Environment conetxt (defaults to APP_ENV envvar or null).',
                getenv('APP_ENV')
            )
            ->addOption(
                'force-copy',
                null,
                InputOption::VALUE_NONE,
                'Force copy of dist files even if config file already exists'
            )
            ->addOption(
                'force-optional',
                null,
                InputOption::VALUE_NONE,
                'Force requirement of optional parameters'
            );

        foreach (self::CONFIG_OPTIONS as $name => $opt) {
            $this->addOption($name, null, $opt['mode'], $opt['desc']);
        }
    }

    /**
     * {@inheritDoc}
     */
    protected function execute(InputInterface $input, OutputInterface $output): ?int
    {
        self::setCommand($this);
        self::setInput($input);
        self::setOutput($output);

        $this->verbose = self::getInput()->getOption('verbose');

        $this->io = new SymfonyStyle($input, $output);
        $this->io->title('BackBee 4.x - Standalone Installer');

        // copy dist files to config folder if not found or --force
        $this->io->section(sprintf('Distribution Files Copy'));
        DistInstaller::install(
            $this->io, 
            $this->verbose, 
            self::getInput()->getOption('force-copy')
        );

        // create default system required folders
        $this->io->section(sprintf('Create Required System Folders'));
        FolderInstaller::install(
            $this->io, 
            $this->verbose
        );

        // map system required config values
        $this->io->section(sprintf('Map Required System Values'));
        ConfigInstaller::installSystemValues(
            $this->io, 
            $this->verbose
        );

        // update environment variables according context
        $this->io->section(sprintf('Set Environment Context'));
        ContextInstaller::install(
            $this->io, 
            $this->verbose, 
            self::getInput()->getOption('env')
        );

        // merge options from params, $_ENV, getenv
        $options = self::mergeOptionsValues();

        // map custom placeholder config values
        $this->io->section(sprintf('Config Files Mapping'));
        ConfigInstaller::installCustomValues(
            self::$command->getHelper('question'), 
            self::$input, 
            self::$output, 
            $options
        );


        // retro-compatibility check to ensure required data are set even if not parametrized
        $this->io->section(sprintf('Retro-compatibility check'));
        ConfigInstaller::ensureRetroCompatibility(
            self::$command->getHelper('question'), 
            self::$input, 
            self::$output, 
            $options,
            self::getInput()->getOption('force-optional')
        );

        // first create database, required to start application
        DatabaseInstaller::createDatabase($this->io);

        // create application
        Application::setRepositoryDir(StandaloneHelper::repositoryDir());
        $app = new Application();

        // update database schema
        $app->getContainer()->get('core.installer.database')->updateDatabaseSchema(
            $this->io
        );

        // create superadmin
        $username = $options['admin_username']['value'];
        $password = $options['admin_password']['value'];
        $app->getContainer()->get('core.installer.sudoer')->createSudoer($this->io, $username , $password);

        // create default site
        $appname = $options['app_name']['value'];
        $server = $options['server_name']['value'];
        $app->getContainer()->get('core.installer.site')->createSite($this->io, $appname, $server);
        
        // create default layouts
        $app->getContainer()->get('core.installer.layout')->createCleanLayout($this->io);

        // create root page
        $app->getContainer()->get('core.installer.page')->createRootPage($this->io);

        // create root keyword
        $app->getContainer()->get('core.installer.keyword')->createRootKeyword($this->io);

        // set rights
        $app->getContainer()->get('core.installer.user_rights')->install($this->io);

        // set elasticsearch
        $app->getContainer()->get('core.installer.elasticsearch')->index($this->io);

        // install back-office assets
        $app->getContainer()->get('core.installer.assets')->install($this->io);

        // do some cleanup
        $this->cleanup();

        $this->io->success('Installation of BackBee Standalone is now done.');

        return 0;
    }

    /**
     * Merge options definitions with input options values
     *
     * @return array
     */
    protected static function mergeOptionsValues() : array 
    {
        $options = self::CONFIG_OPTIONS;

        // collect values from command parameters
        $values = self::getInput()->getOptions();
        foreach (self::CONFIG_OPTIONS as $key => $option) {
            $options[strtolower($key)] = array_merge($option, ['value' => (isset($values[$key]) ? $values[$key]: null)]);
        }

        // then collect options values from environement (getenv) if not set
        foreach (getenv() as $key => $value) {
            $k = strtolower($key);
            if (!isset($options[$k])) {
                $options[$k] = ['mode' => InputOption::VALUE_NONE, 'desc' => $key];
            }
            $options[$k]['value'] = (isset($options[$k]['value']) ? $options[$k]['value'] : $value);
        }

        // then collect options values from $_ENV
        foreach ($_ENV as $key => $value) {
            $k = strtolower($key);
            if (!isset($options[$k])) {
                $options[$k] = ['mode' => InputOption::VALUE_NONE, 'desc' => $key];
            }
            $options[$k]['value'] = (isset($options[$k]['value']) ? $options[$k]['value'] : $value);
        }

        return $options;
    }
}
