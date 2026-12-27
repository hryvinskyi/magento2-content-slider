<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Place;

use Hryvinskyi\ContentSliderApi\Api\PlaceInterface;
use Hryvinskyi\ContentSliderApi\Api\PlacePoolInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Holds the places the installed themes and modules registered; this module has none
 */
class PlacePool implements PlacePoolInterface
{
    /**
     * @param array<string,PlaceInterface> $places by the code
     */
    public function __construct(private readonly array $places = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function has(string $code): bool
    {
        return isset($this->places[$code]);
    }

    /**
     * @inheritDoc
     */
    public function get(string $code): PlaceInterface
    {
        return $this->places[$code] ?? throw new NoSuchEntityException(__('There is no place “%1”.', $code));
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        $places = $this->places;
        uasort($places, static fn (PlaceInterface $one, PlaceInterface $other): int
            => $one->getSortOrder() <=> $other->getSortOrder());

        return $places;
    }
}
