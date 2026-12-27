<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Save;

use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * Writes a moment by the time zone of the shop and in the language of the page
 */
class ShopMomentWords implements MomentWordsInterface
{
    /**
     * @param TimezoneInterface $timezone
     */
    public function __construct(private readonly TimezoneInterface $timezone)
    {
    }

    /**
     * @inheritDoc
     */
    public function of(\DateTimeImmutable $moment): string
    {
        return $this->timezone->formatDateTime($moment, \IntlDateFormatter::MEDIUM, \IntlDateFormatter::SHORT);
    }
}
