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

namespace BackBeeCloud\Translation;

use Exception;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * Class TranslatorFactory
 *
 * @package BackBeeCloud\Translation
 *
 * @author Eric Chau <eric.chau@lp-digital.fr>
 */
class TranslatorFactory
{
    /**
     * Get translator.
     *
     * @param ContainerBuilder $container
     *
     * @return Translator
     * @throws Exception
     */
    public static function getTranslator(ContainerBuilder $container): Translator
    {
        $translator = new Translator(
            $container->getParameter('bbapp.locale'),
            null,
            $container->getParameter('bbapp.cache.dir')
        );

        $translator->addLoader('yaml', new YamlFileLoader());

        $translationDirs = [];

        try {
            foreach ($container->findTaggedServiceIds('bundle') as $serviceId => $tagData) {
                if (
                    $container->has($serviceId)
                    && $container->get($serviceId) instanceof HasTranslatableResourceInterface
                ) {
                    $translationDirs[] = $container->get($serviceId)->getTranslationDirectory();
                }
            }
        } catch (Exception $exception) {
            $container->get('logger')->error(
                sprintf(
                    '%s : %s :%s',
                    __CLASS__,
                    __FUNCTION__,
                    $exception->getMessage()
                )
            );
        }

        $translationDirs[] = $container->getParameter('bbapp.root.dir') . '/translations';
        $translationDirs[] = $container->getParameter('bbapp.res.dir') . '/translations';
        foreach ($translationDirs as $directory) {
            if (is_dir($directory)) {
                $finder = new Finder();
                $finder->files()->in($directory);
                foreach ($finder as $file) {
                    if (1 === preg_match('/^messages\.([a-z]{2})\.ya?ml$/', $file->getFilename(), $matches)) {
                        $translator->addResource('yaml', $file->getPathname(), $matches[1]);
                    }
                }
            }
        }

        return $translator;
    }
}
