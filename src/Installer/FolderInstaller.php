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

/**
 * Class FolderInstaller
 *
 * @package BackBee\Installer
 *
 * @author  Djoudi Bensid <djoudi.bensid@lp-digital.fr>
 * @author  Cédric Bouillot <cedric.bouillot@lp-digital.fr>
 */
class FolderInstaller
{
    /**
     * Undocumented function
     *
     * @param StyleInterface $io
     * @param boolean $verbose
     * @return void
     */
    public static function install(StyleInterface $io, bool $verbose = false): void
    {
        $report = [];
        $created = 0;

        foreach (self::defaultFolders() as $folder) {
            $report[] = [$folder, is_dir($folder) ? 'N.A.' : 'created'];
            if (!is_dir($folder)) {
                mkdir($folder, 0775, true);
                $created++;
            }
        }

        if ($verbose) {
            $io->table(['Folder', 'Status'], $report);
        }
        $io->success(sprintf('Folders created : %d', $created));
    }

    /**
     * Return default system folders
     *
     * @return array
     */
    public static function defaultFolders() : array
    {
        return [
            'media' => sprintf('%s/Data/Media', StandaloneHelper::repositoryDir()),
            'storage' => sprintf('%s/Data/Storage', StandaloneHelper::repositoryDir()),
            'tmp' => sprintf('%s/Data/Tmp', StandaloneHelper::repositoryDir())
        ];
    }
}
