<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\Carousel\Api\EngineInterface;
use Hryvinskyi\ContentProvider\Api\Data\ItemListInterface;
use Hryvinskyi\ContentProvider\Api\Data\MappedItemInterface;
use Hryvinskyi\ContentProvider\Api\SourceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\DisplayTypeInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;
use Hryvinskyi\UiFormElements\Api\Settings\SettingValuesInterface;

/**
 * A slider with everything the checks ask about it
 */
class CheckSubject implements CheckSubjectInterface
{
    /**
     * @param SliderInterface $slider
     * @param int $storeId
     * @param string $day
     * @param Screen $screen
     * @param DisplayTypeInterface $type
     * @param SettingValuesInterface $settings
     * @param EngineInterface $engine
     * @param SourceInterface|null $source
     * @param ItemListInterface|null $list
     * @param list<MappedItemInterface> $items
     */
    public function __construct(
        private readonly SliderInterface $slider,
        private readonly int $storeId,
        private readonly string $day,
        private readonly Screen $screen,
        private readonly DisplayTypeInterface $type,
        private readonly SettingValuesInterface $settings,
        private readonly EngineInterface $engine,
        private readonly ?SourceInterface $source = null,
        private readonly ?ItemListInterface $list = null,
        private readonly array $items = []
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
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getDay(): string
    {
        return $this->day;
    }

    /**
     * @inheritDoc
     */
    public function getScreen(): Screen
    {
        return $this->screen;
    }

    /**
     * @inheritDoc
     */
    public function getType(): DisplayTypeInterface
    {
        return $this->type;
    }

    /**
     * @inheritDoc
     */
    public function getSettings(): SettingValuesInterface
    {
        return $this->settings;
    }

    /**
     * @inheritDoc
     */
    public function getEngine(): EngineInterface
    {
        return $this->engine;
    }

    /**
     * @inheritDoc
     */
    public function getOwnItems(): array
    {
        if ($this->slider->getSourceCode() !== SliderInterface::SOURCE_CUSTOM) {
            return [];
        }
        $items = [];
        foreach ($this->slider->getItems() as $position => $item) {
            $items[$position + 1] = $item;
        }

        return $items;
    }

    /**
     * @inheritDoc
     */
    public function getSource(): ?SourceInterface
    {
        return $this->source;
    }

    /**
     * @inheritDoc
     */
    public function getFound(): ?ItemListInterface
    {
        return $this->list;
    }

    /**
     * @inheritDoc
     */
    public function getFoundItems(): array
    {
        return $this->items;
    }

    /**
     * @inheritDoc
     */
    public function getPictures(): array
    {
        $pictures = array_map(
            static fn (MappedItemInterface $item): string => $item->getPicture(),
            $this->items
        );
        foreach ($this->getOwnItems() as $item) {
            $picture = $item->getPicture();
            if ($picture !== null && $this->isInView($item)) {
                $pictures[] = $this->getPathOnScreen($picture);
            }
        }

        return array_values(array_filter($pictures, static fn (string $path): bool => $path !== ''));
    }

    /**
     * Whether a visitor sees an item on the day
     *
     * @param SliderItemInterface $item
     * @return bool
     */
    private function isInView(SliderItemInterface $item): bool
    {
        $from = $item->getPeriod()->getFrom() ?? $this->day;
        $until = $item->getPeriod()->getUntil() ?? $this->day;

        return $item->isShown() && $from <= $this->day && $this->day <= $until;
    }

    /**
     * Get the file of a picture for the screen
     *
     * @param ItemPictureInterface $picture
     * @return string
     */
    private function getPathOnScreen(ItemPictureInterface $picture): string
    {
        $own = [
            Screen::Tablet->value => $picture->getTabletPath(),
            Screen::Phone->value => $picture->getPhonePath(),
        ];

        return $own[$this->screen->value] ?? $picture->getPath();
    }
}
