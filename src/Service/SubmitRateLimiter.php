<?php

/*
 * This file is part of WSC Sulu Form Altcha Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

declare(strict_types=1);

namespace WSC\SuluFormAltchaBundle\Service;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\CacheStorage;

/**
 * Begrenzt, wie oft ein Client ein Formular absenden darf (pro Formular-Feld und IP-Adresse).
 */
final class SubmitRateLimiter
{
    public function __construct(
        private readonly CacheItemPoolInterface $storage,
        private readonly LockFactory $lockFactory,
        private readonly RequestStack $requestStack,
        private readonly bool $enabled,
        private readonly int $limit,
        private readonly int $intervalMinutes,
    ) {
    }

    /**
     * @param string   $scope           Kennung des Formular-Felds, jedes Formular hat einen eigenen Zähler
     * @param int|null $limit           Wert aus dem Formular, null = Standard aus der Konfiguration, 0 = aus
     * @param int|null $intervalMinutes Wert aus dem Formular, null oder kleiner 1 = Standard aus der Konfiguration
     *
     * @return bool false, wenn der Client sein Limit überschritten hat
     */
    public function accept(string $scope, ?int $limit, ?int $intervalMinutes): bool
    {
        if (null === $limit) {
            if (!$this->enabled) {
                return true;
            }

            $limit = $this->limit;
        }

        if ($limit < 1) {
            return true;
        }

        if (null === $intervalMinutes || $intervalMinutes < 1) {
            $intervalMinutes = $this->intervalMinutes;
        }

        // The limits are part of the id: changing them in the admin starts a fresh counter.
        $factory = new RateLimiterFactory(
            [
                'id' => sprintf('wsc_altcha_submit_%s_%d_%d', $scope, $limit, $intervalMinutes),
                'policy' => 'sliding_window',
                'limit' => $limit,
                'interval' => $intervalMinutes . ' minutes',
            ],
            new CacheStorage($this->storage),
            $this->lockFactory,
        );

        $ip = $this->requestStack->getCurrentRequest()?->getClientIp() ?? 'unknown';

        return $factory->create($ip)->consume()->isAccepted();
    }
}
