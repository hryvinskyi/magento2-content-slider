<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterface;

/**
 * Two days, or one, or none; each is a day of the calendar
 */
class Period implements PeriodInterface
{
    private const DAY = '~^(\d{4})-(\d{2})-(\d{2})$~D';

    /**
     * @param string|null $from
     * @param string|null $until
     * @throws \InvalidArgumentException when one of them is no day
     */
    public function __construct(private readonly ?string $from = null, private readonly ?string $until = null)
    {
        foreach ([$from, $until] as $day) {
            if ($day !== null && !$this->isDay($day)) {
                throw new \InvalidArgumentException(sprintf('"%s" is no day.', $day));
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function getFrom(): ?string
    {
        return $this->from;
    }

    /**
     * @inheritDoc
     */
    public function getUntil(): ?string
    {
        return $this->until;
    }

    /**
     * @inheritDoc
     */
    public function isInOrder(): bool
    {
        return $this->from === null || $this->until === null || $this->from <= $this->until;
    }

    /**
     * Whether a text is a day of the calendar
     *
     * @param string $day
     * @return bool
     */
    private function isDay(string $day): bool
    {
        return preg_match(self::DAY, $day, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
