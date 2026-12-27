<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Showing;

use Hryvinskyi\Clock\Api\StoreClocksInterface;

/**
 * Tells the days of a store view by its clock
 */
class StoreDays
{
    private const DAY = 'Y-m-d';

    /**
     * @param StoreClocksInterface $clocks
     */
    public function __construct(private readonly StoreClocksInterface $clocks)
    {
    }

    /**
     * Get the day it is
     *
     * @param int $storeId 0 for the default scope
     * @return string `Y-m-d`
     */
    public function today(int $storeId): string
    {
        return $this->clocks->forStore($storeId)->now()->format(self::DAY);
    }

    /**
     * Get the earliest moment still to come at which one of some periods begins, or the day after its last one does
     *
     * @param int $storeId
     * @param list<string|null> $firstDays `Y-m-d`; null where there is none
     * @param list<string|null> $lastDays the same
     * @return int|null in seconds of Unix time; null when nothing is to come
     */
    public function nextChange(int $storeId, array $firstDays, array $lastDays): ?int
    {
        $now = $this->clocks->forStore($storeId)->now();
        $moments = [];
        foreach (array_filter($firstDays) as $day) {
            $moments[] = $this->midnight($now, $day, 0);
        }
        foreach (array_filter($lastDays) as $day) {
            $moments[] = $this->midnight($now, $day, 1);
        }
        $toCome = array_filter($moments, static fn (\DateTimeImmutable $moment): bool => $moment > $now);

        return $toCome === [] ? null : min($toCome)->getTimestamp();
    }

    /**
     * Get the moment a day begins in the time zone of a clock
     *
     * @param \DateTimeImmutable $now what the clock tells
     * @param string $day `Y-m-d`
     * @param int $later how many days after it
     * @return \DateTimeImmutable
     */
    private function midnight(\DateTimeImmutable $now, string $day, int $later): \DateTimeImmutable
    {
        [$year, $month, $date] = explode('-', $day) + ['', '1', '1'];

        return $now->setDate((int) $year, (int) $month, (int) $date + $later)->setTime(0, 0);
    }
}
