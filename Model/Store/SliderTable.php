<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Magento\Framework\DB\Adapter\DuplicateException;
use Magento\Framework\DB\Select;

/**
 * Keeps the sliders in the database
 *
 * One slider, several or all of them are read with seven queries: the sliders, their items, the texts of the items
 * by store view, their own texts by store view, the store views, the customer groups and the places.
 */
class SliderTable implements SliderStoreInterface
{
    private const TEXTS = '_text';
    private const ID = 'slider_id';

    /**
     * @param Database $database
     * @param SliderRow $rows
     * @param ItemTable $items
     * @param OwnTexts $texts
     * @param Audience $audience
     * @param PlaceTable $places
     */
    public function __construct(
        private readonly Database $database,
        private readonly SliderRow $rows,
        private readonly ItemTable $items,
        private readonly OwnTexts $texts,
        private readonly Audience $audience,
        private readonly PlaceTable $places
    ) {
    }

    /**
     * @inheritDoc
     */
    public function find(int $sliderId): ?SliderInterface
    {
        return $this->read($this->select()->where(self::ID . ' = ?', $sliderId))[0] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function findByCode(string $code): ?SliderInterface
    {
        return $this->read($this->select()->where('code = ?', $code))[0] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function findMany(array $sliderIds): array
    {
        if ($sliderIds === []) {
            return [];
        }
        $found = [];
        foreach ($this->read($this->select()->where(self::ID . ' IN (?)', $sliderIds)) as $slider) {
            $found[$slider->getId()] = $slider;
        }

        return array_values(array_filter(array_map(
            static fn (int $id): ?SliderInterface => $found[$id] ?? null,
            $sliderIds
        )));
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        return $this->read($this->select()->order(['name', self::ID]));
    }

    /**
     * @inheritDoc
     */
    public function hold(int $sliderId): ?SliderInterface
    {
        return $this->read($this->select()->where(self::ID . ' = ?', $sliderId)->forUpdate())[0] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function hasCode(string $code): bool
    {
        $select = $this->database->connection()->select()
            ->from($this->database->table(''), self::ID)
            ->where('code = ?', $code);

        return $this->database->rows($select) !== [];
    }

    /**
     * @inheritDoc
     */
    public function put(SliderInterface $slider, ChangeInterface $change): int
    {
        $row = $this->rows->write($slider, $change);
        $id = $slider->getId();
        if ($id === 0) {
            $id = $this->add($row + ['revision' => 1]);
        } else {
            $this->database->connection()->update(
                $this->database->table(''),
                $row + ['revision' => $slider->getRevision() + 1],
                [self::ID . ' = ?' => $id]
            );
        }
        $this->texts->write(self::TEXTS, self::ID, [$id => [
            SliderRow::HEADING => $slider->getHeading(),
            SliderRow::SCREEN_READER_NAME => $slider->getScreenReaderName(),
        ]]);
        $this->audience->write($id, $slider->getStoreIds() ?? [], $slider->getCustomerGroupIds() ?? []);
        $this->items->write($id, $slider->getItems());

        return $id;
    }

    /**
     * @inheritDoc
     */
    public function remove(int $sliderId): void
    {
        // What belongs to the slider goes with its row: the tables beside it are bound to it
        $this->database->connection()->delete($this->database->table(''), [self::ID . ' = ?' => $sliderId]);
    }

    /**
     * Add the row of a new slider
     *
     * @param array<string,int|string|null> $row
     * @return int
     * @throws CodeTakenException
     */
    private function add(array $row): int
    {
        try {
            return $this->database->add('', $row);
        } catch (DuplicateException $taken) {
            throw new CodeTakenException('Another slider took the code.', 0, $taken);
        }
    }

    /**
     * Begin to read rows of sliders
     *
     * @return Select
     */
    private function select(): Select
    {
        return $this->database->connection()->select()->from($this->database->table(''));
    }

    /**
     * Read sliders with all that belongs to them
     *
     * @param Select $select
     * @return list<SliderInterface>
     */
    private function read(Select $select): array
    {
        $rows = $this->database->rows($select);
        $ids = array_map(static fn (array $row): int => (int) ($row[self::ID] ?? 0), $rows);
        $items = $this->items->itemsOf($ids);
        $texts = $this->texts->read(self::TEXTS, self::ID, $ids);
        $stores = $this->audience->storesOf($ids);
        $groups = $this->audience->groupsOf($ids);
        $places = $this->places->placesOf($ids);

        return array_map(fn (array $row, int $id): SliderInterface => $this->rows->read(
            $row,
            $stores[$id] ?? [],
            $groups[$id] ?? [],
            $texts[$id] ?? [],
            $items[$id] ?? [],
            $places[$id] ?? []
        ), $rows, $ids);
    }
}
