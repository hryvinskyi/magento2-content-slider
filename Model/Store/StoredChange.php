<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;

/**
 * Who changed something and when, as the tables keep it: the time in UTC, to the second
 */
class StoredChange
{
    private const PERSON = 'changed_by';
    private const MOMENT = 'changed_at';
    private const FORMAT = 'Y-m-d H:i:s';

    /**
     * @param SliderPartsInterface $parts
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly SliderPartsInterface $parts,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Get the columns of a change
     *
     * @param ChangeInterface $change
     * @return array<string,string>
     */
    public function write(ChangeInterface $change): array
    {
        $utc = $this->clock->now()->getTimezone();

        return [
            self::MOMENT => $change->getMoment()->setTimezone($utc)->format(self::FORMAT),
            self::PERSON => $change->getPerson(),
        ];
    }

    /**
     * Read a change
     *
     * @param array<string,string> $row
     * @return ChangeInterface|null null when nobody changed it yet
     */
    public function read(array $row): ?ChangeInterface
    {
        $moment = \DateTimeImmutable::createFromFormat(
            '!' . self::FORMAT,
            $row[self::MOMENT] ?? '',
            $this->clock->now()->getTimezone()
        );

        return $moment === false ? null : $this->parts->change($row[self::PERSON] ?? '', $moment);
    }
}
