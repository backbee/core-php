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

use Symfony\Component\Yaml\Yaml;
use Symfony\Component\Finder\Finder;
use BackBeePlanet\Standalone\StandaloneHelper;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\StyleInterface;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class ConfigInstaller
 *
 * @package BackBee\Installer
 *
 * @author  Cédric Bouillot <cedric.bouillot@lp-digital.fr>
 */
class ConfigInstaller
{
    /**
     * Set system required config values
     *
     * @param StyleInterface $io
     * @param boolean $verbose
     * @param boolean $force
     * @return void
     */
    public static function installSystemValues(StyleInterface $io, bool $verbose = false): void
    {
        $report_config = self::installsystemConfigValues();
        $report_services = self::installsystemServicesValues();

        if ($verbose) {
            $io->table(['File', 'Parameter' ,'Value'], array_merge($report_config, $report_services));
        }
        $io->success('Done');
    }

    /**
     * Set config.yml required system configuration values
     *
     * @return array
     */
    protected static function installsystemConfigValues() : array
    {
        if (!file_exists($filename = sprintf(sprintf('%s/config.yml', StandaloneHelper::configDir())))) {
            throw new \Exception(sprintf('Config file not found : %s', $filename));
        }

        $yaml = Yaml::parse(file_get_contents($filename));

        $report['parameters->debug'] = [basename($filename), 'parameters->debug', 'N.A'];
        if (is_null($yaml['parameters']['debug'])) {
            $yaml['parameters']['debug'] = false;
            $report['parameters->debug'][2] = ($yaml['parameters']['debug'] ? 'true' : 'false');
        }

        $report['parameters->container.dump_directory'] = [basename($filename), 'parameters->container.dump_directory', 'N.A'];
        if (is_null($yaml['parameters']['container']['dump_directory'])) {
            $yaml['parameters']['container']['dump_directory'] = StandaloneHelper::cacheDir();
            $report['parameters->container.dump_directory'][2] = $yaml['parameters']['container']['dump_directory'];
        }

        $report['parameters->container->autogenerate'] = [basename($filename), 'parameters->container->autogenerate', 'N.A'];
        if (is_null($yaml['parameters']['container']['autogenerate'])) {
            $yaml['parameters']['container']['autogenerate'] = true;
            $report['parameters->container->autogenerate'][2] = ($yaml['parameters']['container']['autogenerate'] ? 'true' : 'false');
        }

        file_put_contents($filename, Yaml::dump($yaml, 3));
        return $report;
    }

    /**
     * Set services.yml required system configuration values
     *
     * @return array
     */
    protected static function installsystemServicesValues() : array
    {
        if (!file_exists($filename = sprintf(sprintf('%s/services.yml', StandaloneHelper::configDir())))) {
            throw new \Exception(sprintf('Services file not found : %s', $filename));
        }

        $yaml = Yaml::parse(file_get_contents($filename));

        $report['parameters->bbapp.cache.dir'] = [basename($filename), 'parameters->bbapp.cache.dir', 'N.A'];
        if (is_null($yaml['parameters']['bbapp.cache.dir'])) {
            $yaml['parameters']['bbapp.cache.dir'] = StandaloneHelper::cacheDir();
            $report['parameters->bbapp.cache.dir'][2] = $yaml['parameters']['bbapp.cache.dir'];
        }

        $report['parameters->bbapp.log.dir'] = [basename($filename), 'parameters->bbapp.log.dir', 'N.A'];
        if (is_null($yaml['parameters']['bbapp.log.dir'])) {
            $yaml['parameters']['bbapp.log.dir'] = StandaloneHelper::logDir();
            $report['parameters->bbapp.log.dir'][2] = $yaml['parameters']['bbapp.log.dir'];
        }

        $report['parameters->bbapp.data.dir'] = [basename($filename), 'parameters->bbapp.data.dir', 'N.A'];
        if (is_null($yaml['parameters']['bbapp.data.dir'])) {
            $yaml['parameters']['bbapp.data.dir'] = sprintf('%s/Data', StandaloneHelper::repositoryDir());
            $report['parameters->bbapp.data.dir'][2] = $yaml['parameters']['bbapp.data.dir'];
        }


        $report['parameters->secret_key'] = [basename($filename), 'parameters->secret_key', 'N.A'];
        if (is_null($yaml['parameters']['secret_key'])) {
            $yaml['parameters']['secret_key'] = md5(uniqid());
            $report['parameters->secret_key'][2] = $yaml['parameters']['secret_key'];
        }

        file_put_contents($filename, Yaml::dump($yaml, 3));
        return $report;
    }

    /**
     * Merge vars pool => $_ENV | getenv | $options (lowercasing all keys)
     * Try to match placeholders in the pool and ask user if no match was found
     *
     * @param QuestionHelper $helper
     * @param InputInterface $in
     * @param OutputInterface $out
     * @param array $options
     * @return void
     */
    public static function installCustomValues(
        QuestionHelper $helper, 
        InputInterface $in, 
        OutputInterface $out, 
        array $options): void
    {
        $io = new SymfonyStyle($in, $out);
        $verbose = $in->getOption('verbose');

        $files = (new Finder)->files()->name('*.yml')->in(StandaloneHelper::configDir());
        $report = [];

        foreach ($files as $file) {
            if (empty($yaml = Yaml::parse($file->getRealPath()))) {
                continue;
            }
            array_walk_recursive($yaml, function(&$item) use ($file, $options, $helper, $in, $out, &$report) {
                $match = [];
                if (preg_match('/^%%(.*)%%$/', $item, $match)) {
                    $key = strtolower($match[1]);
                    $option = (isset($options[$key]) ? $options[$key] : null);
                    $msg = sprintf('Please provide a value for config parameter <fg=cyan;options=bold>%s</> : ', ($option ? $option['desc'] : $key));
                    $req = ($option ? InputOption::VALUE_REQUIRED === $option['mode'] : true); 
                    $hidden = (false !== strpos(strtolower($key), 'password'));
                    $default = ($option ? $option['value'] : null);
                    $options[$key]['value'] = $item = ($option ? $option['value']: self::requestValue($helper, $in, $out, $msg, $req, $hidden, $default));
                    $report[] = [$file->getRelativePathname(), $key, $item];
                }
            });
            file_put_contents($file->getRealPath(), Yaml::dump($yaml, 3));
        }

        if ($verbose) {
            $io->table(['File', 'Placeholder', 'Value'], $report);
        }
        $io->success(sprintf('Files parsed : %d - Variables processed : %d', count($files), count($report)));
    }

    /**
     * Check if required compatibility vars are set, else ask and set
     *
     * @param QuestionHelper $helper
     * @param InputInterface $in
     * @param OutputInterface $out
     * @param array $options
     * @param bool $force
     * @return void
     */
    public static function ensureRetroCompatibility(
        QuestionHelper $helper, 
        InputInterface $in, 
        OutputInterface $out, 
        array &$options, 
        bool $force = false) : void
    {
        $io = new SymfonyStyle($in, $out);

        foreach ($options as $key => &$option) {

            // get value from user if not set
            $req = (InputOption::VALUE_REQUIRED === $option['mode']);
            if (empty(trim($option['value'])) && isset($option['legacy']) && ($force || $req)) {
                $msg = sprintf('Please provide a value for => <fg=cyan;options=bold>%s</> : ', $option['desc']);
                $hidden = (false !== strpos($key, 'password'));
                $option['value'] = self::requestValue($helper, $in, $out, $msg, $req, $hidden);
            }

            // update config file value if not set
            $path = (trim($option['path']) ? explode('->', $option['path']) : null);
            if (!empty($path)) {
                $filename = sprintf('%s/%s', StandaloneHelper::configDir(), $path[0]);
                $yaml = (file_exists($filename) ? Yaml::parse($filename) : []);
                array_shift($path);
                self::setArrayPathValue($yaml, $path, $option['value'] ?: null);
                file_put_contents($filename, Yaml::dump($yaml, 3));
            }
        }

        $io->success(sprintf('Done'));

    }

    /**
     * Undocumented function
     *
     * @param QuestionHelper $helper
     * @param InputInterface $in
     * @param OutputInterface $out
     * @param string $msg
     * @param boolean|null $req
     * @param boolean|null $hidden
     * @param string|null $default
     * @return string|null
     */
    protected static function requestValue(
        QuestionHelper $helper, 
        InputInterface $in, 
        OutputInterface $out, 
        string $msg, 
        ?bool $req = false, 
        ?bool $hidden = null, 
        ?string $default = null) : ?string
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
        return $helper->ask($in, $out, $question);
    }

    /**
     * Get a value in array from path segments
     *
     * @param array $ayml
     * @param array $path
     * @param mixed $value
     * @return mixed
     */
    protected static function getArrayPathValue(array &$yaml, array $path) : ?mixed
    {
        $key = array_shift($path);
        if (empty(count($path))) {
            return (isset($yaml[$key]) ? $yaml[$key] : null);
        } else {
            self::getArrayPathValue($yaml[$key], $path);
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
    protected static function setArrayPathValue(array &$yaml, array $path, $value): void
    {
        $key = array_shift($path);
        if (empty(count($path))) {
            $yaml[$key] = $value;
        } else {
            self::setArrayPathValue($yaml[$key], $path, $value);
        }

    }
}
