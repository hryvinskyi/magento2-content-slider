<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;

/**
 * A person and a moment
 */
class Change implements ChangeInterface
{
    /**
     * @param string $person
     * @param \DateTimeImmutable $moment
     */
    public function __construct(private readonly string $person, private readonly \DateTimeImmutable $moment)
    {
    }

    /**
     * @inheritDoc
     */
    public function getPerson(): string
    {
        return $this->person;
    }

    /**
     * @inheritDoc
     */
    public function getMoment(): \DateTimeImmutable
    {
        return $this->moment;
    }
}
