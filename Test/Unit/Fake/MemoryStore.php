<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Fake;

use Hryvinskyi\ContentSlider\Model\Data\SliderFactoryInterface;
use Hryvinskyi\ContentSlider\Model\Data\SliderItemFactoryInterface;
use Hryvinskyi\ContentSlider\Model\Store\AllOrNothingInterface;
use Hryvinskyi\ContentSlider\Model\Store\CodeTakenException;
use Hryvinskyi\ContentSlider\Model\Store\PlaceStoreInterface;
use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;

/**
 * Keeps sliders and places in memory
 */
class MemoryStore implements SliderStoreInterface, PlaceStoreInterface, AllOrNothingInterface
{
    /**
     * @var array<int,SliderInterface>
     */
    private array $sliders = [];

    /**
     * @var array<string,list<int>>
     */
    private array $orders = [];

    /**
     * @var array<string,ChangeInterface>
     */
    private array $changes = [];

    /**
     * @var int
     */
    private int $lastId = 0;

    /**
     * @var int
     */
    private int $lastItemId = 100;

    /**
     * @var SliderInterface|null
     */
    private ?SliderInterface $first = null;

    /**
     * @param SliderFactoryInterface $factory
     * @param SliderItemFactoryInterface $items
     */
    public function __construct(
        private readonly SliderFactoryInterface $factory,
        private readonly SliderItemFactoryInterface $items
    ) {
    }

    /**
     * Let somebody else write a new slider just before the next write
     *
     * @param SliderInterface $slider
     * @return void
     */
    public function comeFirst(SliderInterface $slider): void
    {
        $this->first = $slider;
    }

    /**
     * @inheritDoc
     */
    public function find(int $sliderId): ?SliderInterface
    {
        $slider = $this->sliders[$sliderId] ?? null;

        return $slider === null ? null : $this->written($slider, $sliderId, $slider->getRevision(), null);
    }

    /**
     * @inheritDoc
     */
    public function findByCode(string $code): ?SliderInterface
    {
        foreach ($this->getAll() as $slider) {
            if ($slider->getCode() === $code) {
                return $slider;
            }
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function findMany(array $sliderIds): array
    {
        return array_values(array_filter(array_map($this->find(...), $sliderIds)));
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        return $this->findMany(array_keys($this->sliders));
    }

    /**
     * @inheritDoc
     */
    public function hold(int $sliderId): ?SliderInterface
    {
        return $this->find($sliderId);
    }

    /**
     * @inheritDoc
     */
    public function hasCode(string $code): bool
    {
        return $this->findByCode($code) !== null;
    }

    /**
     * @inheritDoc
     */
    public function put(SliderInterface $slider, ChangeInterface $change): int
    {
        if ($this->first !== null) {
            throw new CodeTakenException('Somebody else took the code.');
        }
        $id = $slider->getId() === 0 ? ++$this->lastId : $slider->getId();
        $revision = isset($this->sliders[$id]) ? $this->sliders[$id]->getRevision() + 1 : 1;
        $this->sliders[$id] = $this->written($slider, $id, $revision, $change);

        return $id;
    }

    /**
     * @inheritDoc
     */
    public function remove(int $sliderId): void
    {
        unset($this->sliders[$sliderId]);
    }

    /**
     * @inheritDoc
     */
    public function getOrder(string $place): array
    {
        return $this->orders[$place] ?? [];
    }

    /**
     * @inheritDoc
     */
    public function holdOrder(string $place): array
    {
        return $this->getOrder($place);
    }

    /**
     * @inheritDoc
     */
    public function getLastChange(string $place): ?ChangeInterface
    {
        return $this->changes[$place] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function putOrder(string $place, array $sliderIds, ChangeInterface $change): void
    {
        $this->orders[$place] = $sliderIds;
        $this->changes[$place] = $change;
    }

    /**
     * @inheritDoc
     */
    public function together(\Closure $work): mixed
    {
        try {
            return $this->once($work);
        } catch (CodeTakenException) {
            return $this->once($work);
        }
    }

    /**
     * Do a piece of work, and forget what it wrote when it throws
     *
     * @template T
     * @param \Closure():T $work
     * @return T
     */
    private function once(\Closure $work): mixed
    {
        $before = [$this->sliders, $this->orders, $this->changes, $this->lastId];
        try {
            return $work();
        } catch (\Throwable $failure) {
            [$this->sliders, $this->orders, $this->changes, $this->lastId] = $before;
            if ($this->first !== null) {
                $this->sliders[++$this->lastId] = $this->written($this->first, $this->lastId, 1, null);
                $this->first = null;
            }
            throw $failure;
        }
    }

    /**
     * Get a slider as a store gives it: with ids, the places it stands in and no wishes
     *
     * @param SliderInterface $slider
     * @param int $id
     * @param int $revision
     * @param ChangeInterface|null $change null leaves the one it has
     * @return SliderInterface
     */
    private function written(
        SliderInterface $slider,
        int $id,
        int $revision,
        ?ChangeInterface $change
    ): SliderInterface {
        return $this->factory->create(
            $id,
            $revision,
            $slider->getName(),
            $slider->getCode(),
            $slider->isOn(),
            $slider->getPeriod(),
            $slider->getStoreIds(),
            $slider->getCustomerGroupIds(),
            $slider->getHeading(),
            $slider->getScreenReaderName(),
            $slider->getSourceCode(),
            $slider->getSources(),
            $slider->getTypeCode(),
            $slider->getTypes(),
            $slider->getOwnFields(),
            array_map($this->writtenItem(...), $slider->getItems()),
            array_keys(array_filter($this->orders, static fn (array $ids): bool => in_array($id, $ids, true))),
            [],
            $slider->getCssClass(),
            $slider->getCss(),
            $change ?? $slider->getLastChange()
        );
    }

    /**
     * Get an item with an id
     *
     * @param SliderItemInterface $item
     * @return SliderItemInterface
     */
    private function writtenItem(SliderItemInterface $item): SliderItemInterface
    {
        return $item->getId() !== 0 ? $item : $this->items->create(
            ++$this->lastItemId,
            $item->isShown(),
            $item->getTitle(),
            $item->getText(),
            $item->getBadge(),
            $item->getButton(),
            $item->getLink(),
            $item->opensNewTab(),
            $item->getTags(),
            $item->getPicture(),
            $item->getMorePictures(),
            $item->getVideo(),
            $item->getLook(),
            $item->getPeriod(),
            $item->getOwnValues()
        );
    }
}
