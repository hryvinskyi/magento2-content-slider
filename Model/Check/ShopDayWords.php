<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * Writes a day in the language of the person who is signed in
 */
class ShopDayWords implements DayWordsInterface
{
    private const DAY_AND_MONTH = 'd MMM';
    private const NO_SHIFT = 'UTC';

    /**
     * @param TimezoneInterface $timezone
     */
    public function __construct(private readonly TimezoneInterface $timezone)
    {
    }

    /**
     * @inheritDoc
     */
    public function of(string $day): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d T', $day . ' ' . self::NO_SHIFT);

        return $date === false ? $day : $this->timezone->formatDateTime(
            $date,
            \IntlDateFormatter::MEDIUM,
            \IntlDateFormatter::NONE,
            null,
            self::NO_SHIFT,
            self::DAY_AND_MONTH
        );
    }
}
