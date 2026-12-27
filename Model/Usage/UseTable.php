<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Usage;

use Hryvinskyi\ContentSlider\Model\Store\Database;
use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;
use Hryvinskyi\ContentSliderApi\Api\SliderUsesInterface;
use Magento\Framework\DB\Select;

/**
 * Keeps in the database which page or block names which sliders
 *
 * A row is written before those that do not hold any more are deleted. No transaction is needed for that, and none is
 * begun: one that is rolled back inside the save of a page would undo the page too.
 */
class UseTable implements UseStoreInterface, SliderUsesInterface
{
    private const TABLE = '_use';

    /**
     * The longest code a slider can have; a text may name anything
     */
    private const LONGEST_CODE = 64;

    /**
     * @param Database $database
     * @param CmsTexts $texts
     * @param PageUseFactoryInterface $uses
     */
    public function __construct(
        private readonly Database $database,
        private readonly CmsTexts $texts,
        private readonly PageUseFactoryInterface $uses
    ) {
    }

    /**
     * @inheritDoc
     */
    public function put(PageKind $kind, int $entityId, string $title, array $codes): void
    {
        $codes = array_values(array_filter(
            $codes,
            static fn (string $code): bool => mb_strlen($code) <= self::LONGEST_CODE
        ));
        if ($codes === []) {
            $this->remove($kind, $entityId);

            return;
        }
        $connection = $this->database->connection();
        $table = $this->database->table(self::TABLE);
        $connection->insertOnDuplicate($table, array_map(static fn (string $code): array => [
            'kind' => $kind->value,
            'entity_id' => $entityId,
            'slider_code' => $code,
            'title' => $title,
        ], $codes), ['title']);
        $connection->delete($table, [
            'kind = ?' => $kind->value,
            'entity_id = ?' => $entityId,
            'slider_code NOT IN (?)' => $codes,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function remove(PageKind $kind, int $entityId): void
    {
        $this->database->connection()->delete(
            $this->database->table(self::TABLE),
            ['kind = ?' => $kind->value, 'entity_id = ?' => $entityId]
        );
    }

    /**
     * @inheritDoc
     */
    public function forgetGone(): void
    {
        foreach (PageKind::cases() as $kind) {
            $this->database->connection()->delete(
                $this->database->table(self::TABLE),
                ['kind = ?' => $kind->value, 'entity_id NOT IN ?' => $this->texts->ids($kind)]
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        return $this->read($this->select());
    }

    /**
     * @inheritDoc
     */
    public function ofSlider(string $code): array
    {
        return $this->read($this->select()->where('slider_code = ?', $code))[$code] ?? [];
    }

    /**
     * Begin to read what is kept, by the title
     *
     * @return Select
     */
    private function select(): Select
    {
        return $this->database->connection()->select()
            ->from($this->database->table(self::TABLE))
            ->order(['title', 'kind', 'entity_id']);
    }

    /**
     * Read what is kept
     *
     * @param Select $select
     * @return array<string,list<\Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterface>> by the code of the slider
     */
    private function read(Select $select): array
    {
        $uses = [];
        foreach ($this->database->rows($select) as $row) {
            $kind = PageKind::tryFrom($row['kind'] ?? '');
            if ($kind !== null) {
                $uses[$row['slider_code'] ?? ''][] = $this->uses->create(
                    $kind,
                    (int) ($row['entity_id'] ?? 0),
                    $row['title'] ?? ''
                );
            }
        }

        return $uses;
    }
}
