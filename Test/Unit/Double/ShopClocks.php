<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\Clock\Api\UtcClockInterface;
use Psr\Clock\ClockInterface;

/**
 * The clocks of a shop at one moment: that of the world, and those of store views in their time zones
 */
class ShopClocks implements StoreClocksInterface, UtcClockInterface
{
    /**
     * @param string $utc the moment
     * @param array<int,string> $zones by the store view; without one it is UTC
     */
    public function __construct(private readonly string $utc, private readonly array $zones = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): ClockInterface
    {
        $now = $this->now()->setTimezone(new \DateTimeZone($this->zones[$storeId] ?? 'UTC'));

        return new class ($now) implements ClockInterface {
            /**
             * @param \DateTimeImmutable $now
             */
            public function __construct(private readonly \DateTimeImmutable $now)
            {
            }

            /**
             * @inheritDoc
             */
            public function now(): \DateTimeImmutable
            {
                return $this->now;
            }
        };
    }

    /**
     * @inheritDoc
     */
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->utc, new \DateTimeZone('UTC'));
    }
}
