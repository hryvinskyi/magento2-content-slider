<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSettingsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSourceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOrderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;

/**
 * A slider with everything that belongs to it; it is the root of its items, texts and settings
 */
class Slider implements SliderInterface
{
    /**
     * @param int $id
     * @param int $revision
     * @param string $name
     * @param string $code
     * @param bool $isOn
     * @param PeriodInterface $period
     * @param StoreTextInterface $heading
     * @param StoreTextInterface $screenReaderName
     * @param string $sourceCode
     * @param list<KeptSourceInterface> $sources
     * @param string $typeCode
     * @param list<KeptSettingsInterface> $types
     * @param list<OwnFieldInterface> $ownFields
     * @param list<SliderItemInterface> $items
     * @param list<string> $places
     * @param list<PlaceOrderInterface> $placeOrders
     * @param string $cssClass
     * @param string $css
     * @param list<int>|null $storeIds
     * @param list<int>|null $customerGroupIds
     * @param ChangeInterface|null $lastChange
     */
    public function __construct(
        private int $id,
        private int $revision,
        private string $name,
        private string $code,
        private bool $isOn,
        private readonly PeriodInterface $period,
        private readonly StoreTextInterface $heading,
        private readonly StoreTextInterface $screenReaderName,
        private readonly string $sourceCode,
        private array $sources,
        private readonly string $typeCode,
        private array $types,
        private readonly array $ownFields,
        private array $items,
        private array $places,
        private array $placeOrders,
        private readonly string $cssClass,
        private readonly string $css,
        private readonly ?array $storeIds = null,
        private readonly ?array $customerGroupIds = null,
        private ?ChangeInterface $lastChange = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @inheritDoc
     */
    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function isOn(): bool
    {
        return $this->isOn;
    }

    /**
     * @inheritDoc
     */
    public function getPeriod(): PeriodInterface
    {
        return $this->period;
    }

    /**
     * @inheritDoc
     */
    public function getStoreIds(): ?array
    {
        return $this->storeIds;
    }

    /**
     * @inheritDoc
     */
    public function getCustomerGroupIds(): ?array
    {
        return $this->customerGroupIds;
    }

    /**
     * @inheritDoc
     */
    public function getHeading(): StoreTextInterface
    {
        return $this->heading;
    }

    /**
     * @inheritDoc
     */
    public function getScreenReaderName(): StoreTextInterface
    {
        return $this->screenReaderName;
    }

    /**
     * @inheritDoc
     */
    public function getSourceCode(): string
    {
        return $this->sourceCode;
    }

    /**
     * @inheritDoc
     */
    public function getSource(string $code): ?KeptSourceInterface
    {
        return $this->find($this->sources, $code);
    }

    /**
     * @inheritDoc
     */
    public function getSources(): array
    {
        return $this->sources;
    }

    /**
     * @inheritDoc
     */
    public function getTypeCode(): string
    {
        return $this->typeCode;
    }

    /**
     * @inheritDoc
     */
    public function getType(string $code): ?KeptSettingsInterface
    {
        return $this->find($this->types, $code);
    }

    /**
     * @inheritDoc
     */
    public function getTypes(): array
    {
        return $this->types;
    }

    /**
     * @inheritDoc
     */
    public function getOwnFields(): array
    {
        return $this->ownFields;
    }

    /**
     * @inheritDoc
     */
    public function getItems(): array
    {
        return $this->items;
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
    public function getPlaceOrders(): array
    {
        return $this->placeOrders;
    }

    /**
     * @inheritDoc
     */
    public function getCssClass(): string
    {
        return $this->cssClass;
    }

    /**
     * @inheritDoc
     */
    public function getCss(): string
    {
        return $this->css;
    }

    /**
     * @inheritDoc
     */
    public function getLastChange(): ?ChangeInterface
    {
        return $this->lastChange;
    }

    /**
     * @inheritDoc
     */
    public function getMarkupTexts(): array
    {
        return array_merge(
            ...array_map(static fn (SliderItemInterface $item): array => $item->getMarkupTexts(), $this->items)
        );
    }

    /**
     * @inheritDoc
     */
    public function withMarkupTexts(\Closure $change): static
    {
        $changed = clone $this;
        $changed->items = array_map(
            static fn (SliderItemInterface $item): SliderItemInterface => $item->withMarkupTexts($change),
            $this->items
        );

        return $changed;
    }

    /**
     * @inheritDoc
     */
    public function switched(bool $isOn): SliderInterface
    {
        $switched = clone $this;
        $switched->isOn = $isOn;

        return $switched;
    }

    /**
     * @inheritDoc
     */
    public function withItems(array $items): SliderInterface
    {
        $changed = clone $this;
        $changed->items = $items;

        return $changed;
    }

    /**
     * @inheritDoc
     */
    public function withSources(array $sources): SliderInterface
    {
        $changed = clone $this;
        $changed->sources = $sources;

        return $changed;
    }

    /**
     * @inheritDoc
     */
    public function beginning(string $code): static
    {
        $new = clone $this;
        $new->code = $code;
        $new->items = $this->itemsKnownIn([]);

        return $new;
    }

    /**
     * @inheritDoc
     */
    public function following(SliderInterface $stored): SliderInterface
    {
        $next = clone $this;
        $next->code = $stored->getCode();
        $next->sources = $this->withKept($this->sources, $stored->getSources());
        $next->types = $this->withKept($this->types, $stored->getTypes());
        $next->items = $this->itemsKnownIn($stored->getItems());

        return $next;
    }

    /**
     * @inheritDoc
     */
    public function copy(string $name, string $code): SliderInterface
    {
        $copy = $this->beginning($code);
        $copy->id = 0;
        $copy->revision = 0;
        $copy->name = $name;
        $copy->isOn = false;
        $copy->places = [];
        $copy->placeOrders = [];
        $copy->lastChange = null;

        return $copy;
    }

    /**
     * Find what is kept under a code
     *
     * @template T of KeptSettingsInterface
     * @param list<T> $kept
     * @param string $code
     * @return T|null
     */
    private function find(array $kept, string $code): ?KeptSettingsInterface
    {
        foreach ($kept as $settings) {
            if ($settings->getCode() === $code) {
                return $settings;
            }
        }

        return null;
    }

    /**
     * Add what was kept before under codes that are not named now
     *
     * @template T of KeptSettingsInterface
     * @param list<T> $given
     * @param list<T> $before
     * @return list<T>
     */
    private function withKept(array $given, array $before): array
    {
        foreach ($before as $settings) {
            if ($this->find($given, $settings->getCode()) === null) {
                $given[] = $settings;
            }
        }

        return $given;
    }

    /**
     * Get the items, with those that are not among the known ones as new
     *
     * An id somebody made up would otherwise take an item away from the slider it belongs to.
     *
     * @param list<SliderItemInterface> $known
     * @return list<SliderItemInterface>
     */
    private function itemsKnownIn(array $known): array
    {
        $ids = array_map(static fn (SliderItemInterface $item): int => $item->getId(), $known);

        return array_map(
            static fn (SliderItemInterface $item): SliderItemInterface => in_array($item->getId(), $ids, true)
                ? $item
                : $item->copy(),
            $this->items
        );
    }
}
