<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

/**
 * Keeps which store views and which customer groups a slider is for
 *
 * The rows say which ones; that a slider is for all of them is said in its own row. So a slider whose last store view
 * was deleted is for none, and does not turn up in all.
 */
class Audience
{
    private const SLIDER = 'slider_id';

    /**
     * @param Database $database
     */
    public function __construct(private readonly Database $database)
    {
    }

    /**
     * Read the store views of several sliders
     *
     * @param list<int> $sliderIds
     * @return array<int,list<int>> by the slider
     */
    public function storesOf(array $sliderIds): array
    {
        return $this->read('_store', 'store_id', $sliderIds);
    }

    /**
     * Read the customer groups of several sliders
     *
     * @param list<int> $sliderIds
     * @return array<int,list<int>> by the slider
     */
    public function groupsOf(array $sliderIds): array
    {
        return $this->read('_group', 'customer_group_id', $sliderIds);
    }

    /**
     * Write both for a slider; what the shop does not have any more goes, as it goes when it is deleted
     *
     * @param int $sliderId
     * @param list<int> $storeIds
     * @param list<int> $groupIds
     * @return void
     */
    public function write(int $sliderId, array $storeIds, array $groupIds): void
    {
        $this->replace('_store', 'store_id', $sliderId, $this->database->known('store', 'store_id', $storeIds));
        $this->replace(
            '_group',
            'customer_group_id',
            $sliderId,
            $this->database->known('customer_group', 'customer_group_id', $groupIds)
        );
    }

    /**
     * Read the ids of a table
     *
     * @param string $table
     * @param string $column
     * @param list<int> $sliderIds
     * @return array<int,list<int>>
     */
    private function read(string $table, string $column, array $sliderIds): array
    {
        $ids = [];
        if ($sliderIds === []) {
            return $ids;
        }
        $select = $this->database->connection()->select()
            ->from($this->database->table($table))
            ->where(self::SLIDER . ' IN (?)', $sliderIds)
            ->order($column);
        foreach ($this->database->rows($select) as $row) {
            $ids[(int) ($row[self::SLIDER] ?? 0)][] = (int) ($row[$column] ?? 0);
        }

        return $ids;
    }

    /**
     * Write the ids of a slider over those it had
     *
     * @param string $table
     * @param string $column
     * @param int $sliderId
     * @param list<int> $ids
     * @return void
     */
    private function replace(string $table, string $column, int $sliderId, array $ids): void
    {
        $connection = $this->database->connection();
        $connection->delete($this->database->table($table), [self::SLIDER . ' = ?' => $sliderId]);
        if ($ids !== []) {
            $connection->insertMultiple(
                $this->database->table($table),
                array_map(static fn (int $id): array => [self::SLIDER => $sliderId, $column => $id], $ids)
            );
        }
    }
}
