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

use Symfony\Component\Dotenv\Dotenv;
use BackBeePlanet\Standalone\StandaloneHelper;
use Symfony\Component\Console\Style\StyleInterface;
use Symfony\Component\Dotenv\Exception\PathException;
use Symfony\Component\Dotenv\Exception\FormatException;

/**
 * Class ContextInstaller
 *
 * @package BackBee\Installer
 *
 * @author  Cédric Bouillot <cedric.bouillot@lp-digital.fr>
 */
class ContextInstaller
{
    /**
     * Set $_ENV vars from .backbee[.ENV] if provided
     *
     * @param StyleInterface $io
     * @param boolean $verbose
     * @param boolean $force
     * @param string|null $env
     * @return void
     */
    public static function install(StyleInterface $io, bool $verbose = false, string $env = null): void
    {

        $_SERVER['APP_ENV'] = $env ?: $_SERVER['APP_ENV'] ?: getenv('APP_ENV');
        putenv("APP_ENV=" . $_SERVER['APP_ENV']);

        $fileenv = sprintf('%s/.backbee', StandaloneHelper::rootDir());

        try {

            (new Dotenv())->loadEnv($fileenv);

            if ($verbose && !empty($_SERVER['SYMFONY_DOTENV_VARS'])) {
                $vars = explode(',', $_SERVER['SYMFONY_DOTENV_VARS']);
                $envvars = array_map(function($val, $key) { return [$key, $val]; }, $_ENV, array_keys($_ENV));
                $io->table(['Variable', 'Value'], array_filter($envvars, function($var) use($vars) {
                    return in_array($var[0], $vars);
                }));
            }

            $io->success(sprintf('Context : %s', $_SERVER['APP_ENV']));

        } catch (\Exception | FormatException | PathException  $e) {
            $io->note(sprintf('Warning : %s', $e->getMessage()));
        }
    }
}
