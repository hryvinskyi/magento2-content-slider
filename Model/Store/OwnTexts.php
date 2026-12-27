<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;

/**
 * Keeps the texts that store views have of their own, beside the row of the slider or the item they belong to
 *
 * A store view without a row follows the shared text, which is kept in the row of the slider or the item.
 */
class OwnTexts
{
    private const STORE = 'store_id';
    private const FIELD = 'field';
    private const VALUE = 'value';

    /**
     * @param Database $database
     */
    public function __construct(private readonly Database $database)
    {
    }

    /**
     * Read the texts of several sliders or items
     *
     * @param string $table the end of its name
     * @param string $owner the column of the slider or the item
     * @param list<int> $ids
     * @return array<int,array<string,array<int,string>>> by the owner, the field and the store view
     */
    public function read(string $table, string $owner, array $ids): array
    {
        $texts = [];
        if ($ids === []) {
            return $texts;
        }
        $select = $this->database->connection()->select()
            ->from($this->database->table($table))
            ->where($owner . ' IN (?)', $ids)
            ->order(self::STORE);
        foreach ($this->database->rows($select) as $row) {
            $texts[(int) ($row[$owner] ?? 0)][$row[self::FIELD] ?? ''][(int) ($row[self::STORE] ?? 0)]
                = $row[self::VALUE] ?? '';
        }

        return $texts;
    }

    /**
     * Write the texts of several sliders or items over those they had
     *
     * A text of a store view that is not there any more goes, as it goes when a store view is deleted.
     *
     * @param string $table
     * @param string $owner
     * @param array<int,array<string,StoreTextInterface>> $texts by the owner and the field
     * @return void
     */
    public function write(string $table, string $owner, array $texts): void
    {
        if ($texts === []) {
            return;
        }
        $rows = [];
        $storeIds = [];
        foreach ($texts as $id => $fields) {
            foreach ($fields as $field => $text) {
                foreach ($text->getOwn() as $storeId => $value) {
                    $storeIds[$storeId] = $storeId;
                    $rows[] = [$owner => $id, self::STORE => $storeId, self::FIELD => $field, self::VALUE => $value];
                }
            }
        }
        $known = $this->database->known('store', self::STORE, array_values($storeIds));
        $rows = array_filter($rows, static fn (array $row): bool => in_array($row[self::STORE], $known, true));
        $connection = $this->database->connection();
        $connection->delete($this->database->table($table), [$owner . ' IN (?)' => array_keys($texts)]);
        if ($rows !== []) {
            $connection->insertMultiple($this->database->table($table), array_values($rows));
        }
    }
}
