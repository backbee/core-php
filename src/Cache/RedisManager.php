<?php

/*
 * Copyright (c) 2022 Obione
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

namespace BackBee\Cache;

use BackBee\Config\Config;
use BackBee\DependencyInjection\ContainerInterface;
use BackBee\HttpClient\UserAgent;
use Exception;
use Predis\Client;
use Predis\ClientInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class RedisManager
 *
 * @author  Eric Chau <eriic.chau@gmail.com>
 * @author  Djoudi Bensid <d.bensid@team-one.fr>
 */
class RedisManager
{
    /**
     * @var \Predis\ClientInterface
     */
    private ClientInterface $redisClient;

    /**
     * @var Config
     */
    private Config $config;

    /**
     * @var \BackBee\DependencyInjection\ContainerInterface
     */
    private ContainerInterface $container;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * RedisManager constructor.
     *
     * @param Config                                          $config
     * @param \BackBee\DependencyInjection\ContainerInterface $container
     * @param LoggerInterface                                 $logger
     */
    public function __construct(Config $config, ContainerInterface $container, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->container = $container;
        $this->logger = $logger;
        $this->initializeClient();
    }

    /**
     * Initialize redis client.
     *
     * @return void
     */
    public function initializeClient(): void
    {
        $settings = $this->getConfig();
        $client = new Client($settings);
        try {
            $client->connect();
            $client->select($settings['page_cache_db'] ?? 0);
        } catch (Exception $exception) {
            $this->logger->error(
                sprintf(
                    '%s : %s :%s',
                    __CLASS__,
                    __FUNCTION__,
                    $exception->getMessage()
                )
            );
        }

        $this->redisClient = $client;
        $this->container->set('redis.client', $client);
    }

    /**
     * @return array
     */
    public function getConfig(): array
    {
        return $this->config->getSection('redis');
    }

    /**
     * Remove page cache.
     *
     * @param string $siteId
     */
    public function removePageCache(string $siteId): void
    {
        if ($keys = $this->redisClient->keys(sprintf('%s:*', $siteId))) {
            $this->redisClient->del($keys);
        }
    }

    /**
     * Get redis client.
     *
     * @return \Predis\Client
     */
    public function getClient(): object
    {
        return $this->container->get('redis.client');
    }

    /**
     * Get page key.
     *
     * @param string $requestUri
     *
     * @return string
     */
    public function getPageKey(string $requestUri): string
    {
        return sprintf(
            '%s:%s[%s]',
            $this->container->getParameter('app_name'),
            $requestUri,
            UserAgent::getDeviceType()
        );
    }

    /**
     * Remove key.
     *
     * @param string $requestUri
     *
     * @return void
     */
    public function removeKey(string $requestUri): void
    {
        try {
            $this->redisClient->del(
                $this->getPageKey($requestUri)
            );
        } catch (Exception $exception) {
            $this->logger->error(
                sprintf(
                    '%s : %s : %s',
                    __CLASS__,
                    __FUNCTION__,
                    $exception->getMessage()
                )
            );
        }
    }

    /**
     * Set key.
     *
     * @param string $requestUri
     * @param string $content
     *
     * @return void
     */
    public function setKey(string $requestUri, string $content): void
    {
        try {
            $this->redisClient->set(
                $this->getPageKey($requestUri),
                $content
            );
        } catch (Exception $exception) {
            $this->logger->error(
                sprintf(
                    '%s : %s : %s',
                    __CLASS__,
                    __FUNCTION__,
                    $exception->getMessage()
                )
            );
        }
    }

    /**
     * Get key.
     *
     * @param string $requestUri
     *
     * @return null|\Symfony\Component\HttpFoundation\Response
     */
    public function getKey(string $requestUri): ?Response
    {
        if ($result = $this->getClient()->get($this->getPageKey($requestUri))) {
            $contentType = 'text/html';
            if (preg_match('~\.css$~', $requestUri) === 1) {
                $contentType = 'text/css';
            }

            $response = new Response(
                $result,
                Response::HTTP_OK,
                [
                    'Content-Type' => $contentType,
                ]
            );
        }

        return $response ?? null;
    }
}
