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

use BackBeePlanet\Standalone\StandaloneHelper;
use Symfony\Component\Console\Style\StyleInterface;
use Symfony\Component\Finder\Finder;

/**
 * Class DistInstaller
 *
 * @package BackBee\Installer
 *
 * @author  Cédric Bouillot <cedric.bouillot@lp-digital.fr>
 */
class DistInstaller
{
    /**
     * Copy dist files to config directory if missing or forced
     *
     * @param StyleInterface $io
     * @param boolean $verbose
     * @param boolean $force
     * @return void
     */
    public static function install(StyleInterface $io, bool $verbose = false, $force = false): void
    {
        $finder = new Finder();
        $copies = [];
        $copied = 0;
        foreach ($finder->files()->name('*.yml.dist')->in(StandaloneHelper::distDir()) as $file) {
            $config = self::distToConfig($file->getRealPath());
            $copies[$config] = ['src' => str_replace(StandaloneHelper::distDir() . '/', '', $file->getRealPath()), 'dest' => '-'];
            if (!file_exists($config) || $force) {
                if (!is_dir(dirname($config))) {
                    mkdir(dirname($config), 0775, true);
                }
                copy($file->getRealPath(), $config);
                $copies[$config]['dest'] = $config;
                $copied++;
            }
        }
        if ($verbose) {
            $io->table(['Dist file', 'Config file'], $copies);
        }
        $io->success(sprintf('Files copied into %s : %d - Force copy : %s', StandaloneHelper::configDir(), $copied, ($force ? 'yes' : 'NO')));
    }

    /**
     * Convert provided dist file name to destination config filename
     *
     * @param string $distfile
     * @return string
     */
    public static function distToConfig(string $distfile): string {
        $confdir = StandaloneHelper::configDir();
        $distdir = StandaloneHelper::distDir();
        return sprintf('%s%s', $confdir, str_replace([$distdir, '.dist'], '', $distfile));
    }
}
