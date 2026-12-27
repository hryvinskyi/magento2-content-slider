<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlacedInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderRowInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingState;

/**
 * A slider with what the list says of it
 */
class SliderRow implements SliderRowInterface
{
    /**
     * @param SliderInterface $slider
     * @param StandingState $state
     * @param list<ItemPictureInterface> $pictures
     * @param list<string> $waitingDays
     * @param list<PlacedInterface> $places
     * @param list<PageUseInterface> $pages
     * @param string|null $stateDay
     * @param int|null $itemCount
     */
    public function __construct(
        private readonly SliderInterface $slider,
        private readonly StandingState $state,
        private readonly array $pictures,
        private readonly array $waitingDays,
        private readonly array $places,
        private readonly array $pages,
        private readonly ?string $stateDay = null,
        private readonly ?int $itemCount = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getSlider(): SliderInterface
    {
        return $this->slider;
    }

    /**
     * @inheritDoc
     */
    public function getState(): StandingState
    {
        return $this->state;
    }

    /**
     * @inheritDoc
     */
    public function getStateDay(): ?string
    {
        return $this->stateDay;
    }

    /**
     * @inheritDoc
     */
    public function isShownToVisitors(): bool
    {
        return $this->state === StandingState::Shown && ($this->places !== [] || $this->pages !== []);
    }

    /**
     * @inheritDoc
     */
    public function getPictures(): array
    {
        return $this->pictures;
    }

    /**
     * @inheritDoc
     */
    public function getItemCount(): ?int
    {
        return $this->itemCount;
    }

    /**
     * @inheritDoc
     */
    public function getWaitingDays(): array
    {
        return $this->waitingDays;
    }

    /**
     * @inheritDoc
     */
    public function getPlaces(): array
    {
        return $this->places;
    }

    /**
     * @inheritDoc
     */
    public function getPages(): array
    {
        return $this->pages;
    }
}
