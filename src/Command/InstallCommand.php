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

use App\Application;
use App\Helper\StandaloneHelper;
use Symfony\Component\Yaml\Yaml;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Finder\Finder;
use BackBee\Installer\FolderInstaller;
use BackBee\Installer\DatabaseInstaller;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Question\Question;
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
    protected $configParameters = [
        'app_name' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Application name',
            'file' => 'config.yml',
            'path' => 'parameters:app_name'
        ],
        'server_name' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Application url (including protocol - ex : https://www.mysite.com)',
            'file' => null,
            'path' => null
        ],
        'db_host' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Database host',
            'file' => 'doctrine.yml',
            'path' => 'dbal:host'
        ],
        'db_name' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Database name',
            'file' => 'doctrine.yml',
            'path' => 'dbal:dbname'
        ],
        'db_username' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Database username',
            'file' => 'doctrine.yml',
            'path' => 'dbal:user'
        ],
        'db_password' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Database password',
            'file' => 'doctrine.yml',
            'path' => 'dbal:password'
        ],
        'elasticsearch_host' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Elasticsearch host (including port - ex : host:9200)',
            'file' => 'elasticsearch.yml',
            'path' => 'host'
        ],
        'redis_host' => [
            'mode' => InputOption::VALUE_REQUIRED,
            'desc' => 'Redis host',
            'file' => 'redis.yml',
            'path' => 'host'
        ],
        'mailer_host' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer host',
            'file' => 'mailer.yml',
            'path' => 'server'
        ],
        'mailer_port' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer port',
            'file' => 'mailer.yml',
            'path' => 'port'
        ],
        'mailer_from' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer from',
            'file' => 'mailer.yml',
            'path' => 'email_from'
        ],
        'mailer_username' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer username',
            'file' => 'mailer.yml',
            'path' => 'username'
        ],
        'mailer_password' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer password',
            'file' => 'mailer.yml',
            'path' => 'password'
        ],
        'mailer_encryption' => [
            'mode' => InputOption::VALUE_OPTIONAL,
            'desc' => 'Mailer encryption',
            'file' => 'mailer.yml',
            'path' => 'encryption'
        ],
        'admin_username' => [
            'mode' => InputOption::VALUE_REQUIRED, 
            'desc' => 'Superadmin username',
            'file' => null,
            'path' => null
        ],
        'admin_password' => [
            'mode' => InputOption::VALUE_REQUIRED, 
            'desc' => 'Superadmin password',
            'file' => null,
            'path' => null
        ]
    ];

    /**
     * Configuration required auto parameters
     *
     * @var array
     */
    protected $configAutoParameters = [
        'debug' => [
            'file' => 'config.yml',
            'path' => 'parameters:debug'
        ],
        'dump_directory' => [
            'file' => 'config.yml',
            'path' => 'parameters:container:dump_directory'
        ],
        'autogenerate' => [
            'file' => 'config.yml',
            'path' => 'parameters:container:autogenerate'
        ],
        'bbapp.cache.dir' => [
            'file' => 'services.yml',
            'path' => 'parameters:bbapp.cache.dir'
        ],
        'bbapp.log.dir' => [
            'file' => 'services.yml',
            'path' => 'parameters:bbapp.log.dir'
        ],
        'bbapp.data.dir' => [
            'file' => 'services.yml',
            'path' => 'parameters:bbapp.data.dir'
        ],
        'secret_key' => [
            'file' => 'services.yml',
            'path' => 'parameters:secret_key'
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
     * @var boolean
     */
    protected $overwrite = false;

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
                'overwrite',
                null,
                InputOption::VALUE_NONE,
                'Force copy of dist files even if config file already exists'
            );

        // add options
        foreach ($this->configParameters as $name => $param) {
            $this->addOption($name, null, $param['mode'], $param['desc']);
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
        $this->overwrite = self::getInput()->getOption('overwrite');

        $this->io = new SymfonyStyle($input, $output);
        $this->io->title(sprintf('BackBee 4.x - Standalone Installer%s', ($this->verbose ? ' [VERBOSE]' : '')));

        // create default system required folders
        $this->io->section(sprintf('Create Required System Folders'));
        FolderInstaller::install($this->io, $this->verbose);

        try {
            $this
                ->loadDistFiles()
                ->parseDistFiles()
                ->setConfigAutoParameters()
                ->loadDotenv()
                ->collectValuesFromExistingConfigFiles()
                ->collectValuesFromParameters()
                ->collectValuesFromEnv()
                ->collectValuesFromUserInput()
                ->substituteValues()
                ->writeConfigFiles();
        } catch (\Exception $e) {
            $this->io->error(sprintf('Warning : %s', $e->getMessage()));
            return 0;
        }

        // first create database, required to start application
        DatabaseInstaller::createDatabase($this->io);

        // create application
        Application::setRepositoryDir(StandaloneHelper::repositoryDir());
        $app = new Application();

        // update database schema
        $app->getContainer()->get('core.installer.database')->updateDatabaseSchema($this->io);

        // print_r([$username, $password]);
        $app->getContainer()->get('core.installer.sudoer')->createSudoer(
            $this->io, 
            $this->configParameters['admin_username']['value'],
            $this->configParameters['admin_password']['value']
        );

        // create default site
        $app->getContainer()->get('core.installer.site')->createSite(
            $this->io, 
            $this->configParameters['app_name']['value'], 
            $this->configParameters['server_name']['value']
        );
        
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
     * Undocumented function
     *
     * @return InstallCommand
     */
    protected function writeConfigFiles(): InstallCommand
    {
        $this->io->section(sprintf("Saving config files%s", ($this->overwrite ? ' [OVERWRITE]' : '')));

        $report = [];
        foreach ($this->files as $filename => $file) {
            $filename = sprintf('%s/%s', StandaloneHelper::configDir(), $filename);
            $line = ['file' => $filename, 'stored' => '-'];
            if (!file_exists($filename) || $this->overwrite) {
                if (!is_dir(dirname($filename))) {
                    mkdir(dirname($filename), 0775, true);
                }
                file_put_contents($filename, Yaml::dump($file['yml'], 3));
                $line['stored'] = 'stored';
            }
            $report[] = $line;
        }

        // report 
        if ($this->verbose) {
            $this->io->table(['File', 'Status'], $report);
        }
        
        $this->io->success(vsprintf('Config files saved : %d / %d', [
            count(array_filter($this->files, function($item) { return $item['saved']; })),
            count($this->files)
        ]));

        return $this;
    }

    /**
     * Substitute variables in config files yaml with collected values
     *
     * @return InstallCommand
     */
    protected function substituteValues(): InstallCommand
    {
        $this->io->section(sprintf("Store values in config files yaml content"));

        // Store variables without parts by reparsing files content
        foreach ($this->files as &$file) {
            if (empty($file['yml'])) {
                continue;
            }
            $options = array_merge($this->configParameters, $this->configAutoParameters);
            array_walk_recursive($file['yml'], function(&$item) use (&$options) {
                $match = [];
                if (is_string($item) && preg_match('/^%%(.*)%%$/', $item, $match)) {
                    $key = strtolower($match[1]);
                    if (!empty($options[$key])) {
                        $item = $options[$key]['value'];
                        $options[$key]['stored'] = 'placeholder';
                    }
                }
            });
            $this->configParameters = $options;
        }

        // Store variables with a path
        foreach ($this->configParameters as $key => $param) {
            if (empty($this->files[$param['file']]) || empty($param['path'])) {
                continue;
            }
            self::setValueFromPath($this->files[$param['file']]['yml'], explode(':', $param['path']), $param['value']);
            $this->configParameters[$key]['stored'] = 'path';
        }

        // report
        if ($this->verbose) {
            $this->io->table(['File', 'Path', 'Value', 'Stored'], array_map(function ($key, $param) {
                return ([$param['file'], ($param['path'] ?: $key), $param['value'], $param['stored']]);
            }, array_keys($this->configParameters), $this->configParameters));
        }

        $this->io->success(sprintf('Vars stored : %d', count($this->configParameters)));

        return $this;
    }

    /**
     * Undocumented function
     *
     * @return InstallCommand
     */
    protected function collectValuesFromUserInput(): InstallCommand
    {
        $this->io->section(sprintf("Collect missing values from user input"));

        $requested = 0;
        foreach ($this->configParameters as $key => $param) {
            if (InputOption::VALUE_REQUIRED === $param['mode'] && empty($param['value'])) {
                $this->configParameters[$key]['value'] = $this->requestValue(
                    sprintf('Please provide a value for config parameter <fg=cyan;options=bold>%s</> : ', $param['desc']),
                    InputOption::VALUE_REQUIRED === $param['mode'],
                    (false !== strpos(strtolower($key), 'password')),
                    $param['value']
                );
                $requested++;
            }
        }

        // report
        echo "\n";
        $this->io->success(sprintf('Input variables collected : %d', $requested));

        return $this;
    }

        /**
     * Collect values from env
     *
     * @return InstallCommand
     */
    protected function collectValuesFromParameters(): InstallCommand
    {
        $this->io->section(sprintf("Collect values from command parameters%s", ($this->overwrite ? ' [OVERWRITE]' : '')));

        $report = [];
        foreach ($this->configParameters as $key => $param) {
            if (!self::getInput()->hasOption($key) || empty(self::getInput()->getOption($key)) || (!empty($param['value']) && !$this->overwrite)) {
                continue;
            }
            $this->configParameters[$key]['value'] = self::getInput()->getOption($key);
            $report[] = [$key, $this->configParameters[$key]['value']];
        }


        // report
        if ($this->verbose) {
            $this->io->table(['Vars', 'Value'], $report);
        }
        $this->io->success(sprintf('Env variables collected : %d', count($report)));

        return $this;
    }

    /**
     * Collect values from env
     *
     * @return InstallCommand
     */
    protected function collectValuesFromEnv(): InstallCommand
    {
        $this->io->section(sprintf("Collect values from env%s", ($this->overwrite ? ' [OVERWRITE]' : '')));

        $report = [];
        foreach ($this->configParameters as $key => $param) {
            if (!empty($_SERVER[strtoupper($key)]) && (empty($param['value']) || $this->overwrite)) {
                $this->configParameters[$key]['value'] = $_SERVER[strtoupper($key)];
                $report[] = [$key, $this->configParameters[$key]['value']];
            }
        } 

        // report
        if ($this->verbose) {
            $this->io->table(['Vars', 'Value'], $report);
        }
        $this->io->success(sprintf('Env variables collected : %d', count($report)));

        return $this;
    }

    /**
     * Collect values from existing files if any
     *
     * @return InstallCommand
     */
    protected function collectValuesFromExistingConfigFiles(): InstallCommand
    {
        $this->io->section(sprintf("Collect values from existing config files"));

        $report = [];
        $files = [];
        foreach ($this->configParameters as $key => $param) {
            if (empty($param['file']) || !file_exists($file = sprintf('%s/%s', StandaloneHelper::configDir(), $param['file']))) {
                continue;
            }
            if (empty($files[$file])) {
                $files[$file] = Yaml::parse(file_get_contents($file));
            }
            $path = explode(':', $param['path']);
            if (!empty($this->configParameters[$key]['value'] = self::getValueFromPath($files[$file], $path))) {
                $report[] = [$key, $this->configParameters[$key]['value']];
            }
        }

        // report
        if ($this->verbose) {
            $this->io->table(['Vars', 'Value'], $report);
        }
        $this->io->success(sprintf('Existing variables collected : %d', count($report)));

        return $this;
    }

    /**
     * Parse config dist files content and search variables values placeholder %%VAR%%
     *
     * @return InstallCommand
     */
    protected function parseDistFiles(): InstallCommand
    {
        $this->io->section(sprintf("Parse dist files for placeholders"));

        $vars = [];
        foreach ($this->files as $path => $file) {
            if (empty($file['yml'])) {
                continue;
            }
            array_walk_recursive($file['yml'], function(&$item) use (&$vars, $path) {
                $match = [];
                if (preg_match('/^%%(.*)%%$/', $item, $match)) {
                    $key = strtolower($match[1]);
                    $vars[] = [$match[1], $path];
                    if (!in_array($key, array_keys($this->configParameters))) {
                        $this->configParameters[$key] = [
                            'file' => $path,
                            'mode' => InputOption::VALUE_REQUIRED, 
                            'desc' => ucwords(str_replace(['_', '-'], ' ', $key)), 
                            'path' => null
                        ];
                    }
                }
            });
        }

        if ($this->verbose) {
            $this->io->table(['Vars', 'File'], $vars);
        }
        $this->io->success(sprintf('Variables placeholder found : %d', count($vars)));

        return $this;
    }

    /**
     * Load dotenv file .backbee.xxx variables if any
     *
     * @return InstallCommand
     */
    protected function loadDotenv(): InstallCommand
    {
        $this->io->section(sprintf("Load Dotenv .backbee File"));

        $_SERVER['APP_ENV'] = $this->env ?: $_SERVER['APP_ENV'] ?: getenv('APP_ENV');
        putenv("APP_ENV=" . $_SERVER['APP_ENV']);

        $fileenv = sprintf('%s/.backbee', StandaloneHelper::rootDir());

        if (!file_exists($fileenv)) {
            $this->io->note(sprintf('No dotenv .backbee file found'));
            return $this;
        }

        (new Dotenv())->loadEnv($fileenv);

        // reporting
        if ($this->verbose && !empty($_SERVER['SYMFONY_DOTENV_VARS'])) {
            $vars = explode(',', $_SERVER['SYMFONY_DOTENV_VARS']);
            $envvars = array_map(function($val, $key) { return [$key, $val]; }, $_ENV, array_keys($_ENV));
            $this->io->table(['Dotenv variable(s)', 'Value'], array_filter($envvars, function($var) use($vars) {
                return in_array($var[0], $vars);
            }));

        }
        $this->io->success(sprintf('Vars loaded  : %s', (empty($_SERVER['SYMFONY_DOTENV_VARS']) ? '-' : $_SERVER['SYMFONY_DOTENV_VARS'])));

        return $this;
    }

    /**
     * Set config.yml and services.yml required system configuration values
     *
     * @return InstallCommand
     */
    protected function setConfigAutoParameters() : InstallCommand
    {
        $this->io->section(sprintf("Install Config Auto Parameters"));

        $this->configAutoParameters['debug']['value'] = false;
        $this->configAutoParameters['dump_directory']['value'] = StandaloneHelper::cacheDir();
        $this->configAutoParameters['autogenerate']['value'] = true;
        $this->configAutoParameters['bbapp.cache.dir']['value'] = StandaloneHelper::cacheDir();
        $this->configAutoParameters['bbapp.log.dir']['value'] = StandaloneHelper::logDir();
        $this->configAutoParameters['bbapp.data.dir']['value'] = sprintf('%s/Data', StandaloneHelper::repositoryDir());
        $this->configAutoParameters['secret_key']['value'] = md5(uniqid());

        // reporting
        if ($this->verbose) {
            $this->io->table(['File', 'Path', 'Value'], $this->configAutoParameters);
        }
        $this->io->success(sprintf('Config auto parameters set : %d', count($this->configAutoParameters)));

        return $this;
    }

    /**
     * Load dist config files YAML content
     *
     * @return InstallCommand
     */
    protected function loadDistFiles(): InstallCommand
    {
        $this->io->section(sprintf("Load Dist Config Files"));

        $finder = new Finder();
        $this->files = [];
        $distdir = StandaloneHelper::distDir() . ('/' === substr(StandaloneHelper::distDir(), -1) ? '' : '/');
        foreach ($finder->files()->name('*.yml.dist')->in($distdir) as $file) {
            $uid = str_replace([$distdir, '.dist'], '', $file->getRealPath());
            $this->files[$uid] = ['yml' => Yaml::parse(file_get_contents($file->getRealPath())), 'saved' => false];
        }

        // reporting
        if ($this->verbose) {
            $this->io->table(['Dist file'], array_map(function($item) { return [$item]; }, array_keys($this->files)));
        }
        $this->io->success(sprintf('Dist files loaded : %d', count($this->files)));
        return $this;
    }

    /**
     * Request parameters values from user
     *
     * @param string $msg
     * @param boolean|null $req
     * @param boolean|null $hidden
     * @param string|null $default
     * @return string|null
     */
    protected function requestValue(string $msg, ?bool $req = false, ?bool $hidden = null, ?string $default = null) : ?string
    {
        $question = new Question($msg, $default);
        if ($req) {
            $question->setValidator(function ($answer) {
                if (empty($answer)) {
                    throw new \RuntimeException('This value is required');
                }
                return $answer;
            });
        }
        $question->setHidden($hidden);
        return self::$command->getHelper('question')->ask(self::$input, self::$output, $question);
    }

    /**
     * Get a value in array from path segments
     *
     * @param array $ayml
     * @param array $path
     * @param mixed $value
     * @return mixed
     */
    protected static function getValueFromPath(array &$yaml, array $path)
    {
        $key = array_shift($path);
        if (empty(count($path))) {
            return (isset($yaml[$key]) ? $yaml[$key] : null);
        } else {
            return self::getValueFromPath($yaml[$key], $path);
        }
    }

    /**
     * Set a value in array from path segments
     *
     * @param array $ayml
     * @param array $path
     * @param mixed $value
     * @return void
     */
    protected static function setValueFromPath(array &$yaml, array $path, $value): void
    {
        $key = array_shift($path);
        if (empty(count($path))) {
            $yaml[$key] = $value;
        } else {
            self::setValueFromPath($yaml[$key], $path, $value);
        }
    }

}
