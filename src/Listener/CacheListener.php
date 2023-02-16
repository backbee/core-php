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

namespace BackBeeCloud\Listener;

use BackBee\Cache\RedisManager;
use BackBee\Controller\Event\PostResponseEvent;
use BackBee\Event\Event;
use BackBee\HttpClient\UserAgent;
use BackBee\Site\Site;
use Predis\ClientInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\FilterResponseEvent;

/**
 * Class CacheListener
 *
 * @author  Eric Chau <eric.chau@lp-digital.fr>
 * @author  Djoudi Bensid <d.bensid@team-one.fr>
 */
class CacheListener
{
    public const COOKIE_DISABLE_CACHE = 'DISABLECACHE';

    /**
     * @var ClientInterface
     */
    protected static ClientInterface $redisClient;

    /**
     * @var RedisManager
     */
    protected static RedisManager $redisManager;

    /**
     * @var \BackBee\Site\Site
     */
    protected static Site $site;

    /**
     * CacheListener constructor.
     *
     * @param RedisManager       $redisManager
     * @param \BackBee\Site\Site $site
     */
    public function __construct(RedisManager $redisManager, Site $site)
    {
        self::$redisManager = $redisManager;
        self::$redisClient = self::$redisManager->getClient();
        self::$site = $site;
    }

    /**
     * Called on `rest.controller.securitycontroller.authenticateaction.postcall` event.
     *
     * @param PostResponseEvent $event
     */
    public static function onAuthenticationPostCall(PostResponseEvent $event): void
    {
        $response = $event->getResponse();
        if (Response::HTTP_CREATED !== $response->getStatusCode()) {
            return;
        }

        self::setCacheCookie($response);
    }

    /**
     * On get category post call.
     *
     * @param PostResponseEvent $event
     */
    public static function onGetCategoryPostCall(PostResponseEvent $event): void
    {
        $response = $event->getResponse();
        if (Response::HTTP_OK !== $response->getStatusCode()) {
            return;
        }

        self::setCacheCookie($response);
    }

    /**
     * On logout post call.
     *
     * @param PostResponseEvent $event
     */
    public static function onLogoutPostCall(PostResponseEvent $event): void
    {
        $event->getResponse()->headers->clearCookie(self::COOKIE_DISABLE_CACHE);
    }

    /**
     * On kernel response.
     *
     * @param FilterResponseEvent $event
     */
    public static function onKernelResponse(FilterResponseEvent $event): void
    {
        $app = $event->getKernel()->getApplication();
        $request = $event->getRequest();
        $response = $event->getResponse();

        if (
            $response instanceof JsonResponse
            || Response::HTTP_OK !== $response->getStatusCode()
            || !$request->isMethod('get')
            || $request->attributes->get('_route') !== 'default'
            || (null !== $app->getBBUserToken())
        ) {
            return;
        }

        self::$redisClient->set(
            $key = sprintf(
                '%s:%s[%s]',
                self::$site->getLabel(),
                $request->getRequestUri(),
                UserAgent::getDeviceType()
            ),
            $response->getContent()
        );

        self::$redisClient->expire($key, 60 * 60 * 24);
    }

    /**
     * On publish post call.
     *
     * @param PostResponseEvent $event
     */
    public static function onPublishPostCall(PostResponseEvent $event): void
    {
        if (Response::HTTP_NO_CONTENT !== $event->getResponse()->getStatusCode()) {
            return;
        }

        if ($event->getResponse()->headers->get('x-published-count') === 0) {
            return;
        }

        self::$redisManager->removePageCache(
            self::$site->getLabel()
        );
    }

    /**
     * On publish all post call.
     *
     * @param PostResponseEvent $event
     */
    public static function onPublishAllPostCall(PostResponseEvent $event): void
    {
        if (Response::HTTP_NO_CONTENT !== $event->getResponse()->getStatusCode()) {
            return;
        }

        dump('aaaaaaaaaaaaaaaaa'); die;

        if ($event->getResponse()->headers->get('x-published-page-count') === 0) {
            return;
        }

        self::$redisManager->removePageCache(self::$site->getLabel());
    }

    /**
     * On change post call.
     *
     * @param PostResponseEvent $event
     */
    public static function onChangePostCall(PostResponseEvent $event): void
    {
        if (Response::HTTP_NO_CONTENT !== $event->getResponse()->getStatusCode()) {
            return;
        }

        self::$redisManager->removePageCache(self::$site->getLabel());
    }

    /**
     * Set cache cookie.
     *
     * @param Response $response
     */
    protected static function setCacheCookie(Response $response): void
    {
        $response->headers->setCookie(new Cookie(self::COOKIE_DISABLE_CACHE, '1', time() + (60 * 30)));
    }
}
