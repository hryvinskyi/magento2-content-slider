<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;

/**
 * Keeps the items of the sliders with their texts
 */
class ItemTable
{
    private const ITEMS = '_item';
    private const TEXTS = '_item_text';
    private const ID = 'item_id';
    private const SLIDER = 'slider_id';
    private const RANK = 'sort_order';

    /**
     * @param Database $database
     * @param ItemRow $rows
     * @param OwnTexts $texts
     */
    public function __construct(
        private readonly Database $database,
        private readonly ItemRow $rows,
        private readonly OwnTexts $texts
    ) {
    }

    /**
     * Read the items of several sliders, with two queries for all of them
     *
     * @param list<int> $sliderIds
     * @return array<int,list<SliderItemInterface>> by the slider, in their order
     */
    public function itemsOf(array $sliderIds): array
    {
        $items = [];
        if ($sliderIds === []) {
            return $items;
        }
        $rows = $this->database->rows(
            $this->database->connection()->select()
                ->from($this->database->table(self::ITEMS))
                ->where(self::SLIDER . ' IN (?)', $sliderIds)
                ->order([self::SLIDER, self::RANK, self::ID])
        );
        $texts = $this->texts->read(
            self::TEXTS,
            self::ID,
            array_map(static fn (array $row): int => (int) ($row[self::ID] ?? 0), $rows)
        );
        foreach ($rows as $row) {
            $items[(int) ($row[self::SLIDER] ?? 0)][] = $this->rows->read(
                $row,
                $texts[(int) ($row[self::ID] ?? 0)] ?? []
            );
        }

        return $items;
    }

    /**
     * Write the items of a slider; an item it had and has no more is deleted
     *
     * @param int $sliderId
     * @param list<SliderItemInterface> $items
     * @return void
     */
    public function write(int $sliderId, array $items): void
    {
        $connection = $this->database->connection();
        $table = $this->database->table(self::ITEMS);
        $gone = [self::SLIDER . ' = ?' => $sliderId];
        $kept = array_filter(array_map(static fn (SliderItemInterface $item): int => $item->getId(), $items));
        $connection->delete($table, $kept === [] ? $gone : $gone + [self::ID . ' NOT IN (?)' => $kept]);
        $texts = [];
        foreach ($items as $rank => $item) {
            $id = $item->getId();
            $row = $this->rows->write($item) + [self::RANK => $rank];
            if ($id === 0) {
                $id = $this->database->add(self::ITEMS, $row + [self::SLIDER => $sliderId]);
            } else {
                $connection->update($table, $row, [self::ID . ' = ?' => $id, self::SLIDER . ' = ?' => $sliderId]);
            }
            $texts[$id] = [
                ItemRow::TITLE => $item->getTitle(),
                ItemRow::TEXT => $item->getText(),
                ItemRow::BADGE => $item->getBadge(),
                ItemRow::BUTTON => $item->getButton(),
            ];
        }
        $this->texts->write(self::TEXTS, self::ID, $texts);
    }
}
