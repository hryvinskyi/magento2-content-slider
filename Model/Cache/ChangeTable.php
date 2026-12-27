<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

use Hryvinskyi\ContentSlider\Model\Store\Database;

/**
 * Keeps in the database which tags are cleaned at which moment
 */
class ChangeTable implements ChangeStoreInterface
{
    private const TABLE = '_change';

    /**
     * @param Database $database
     */
    public function __construct(private readonly Database $database)
    {
    }

    /**
     * @inheritDoc
     */
    public function add(array $tags, int $moment): void
    {
        if ($tags === []) {
            return;
        }
        // Every print of a slider tells its moment again, so most rows are there already
        $this->database->connection()->insertOnDuplicate(
            $this->database->table(self::TABLE),
            array_map(
                static fn (string $tag): array => ['tag' => $tag, 'moment' => $moment],
                array_values(array_unique($tags))
            ),
            ['moment']
        );
    }

    /**
     * @inheritDoc
     */
    public function due(int $now): array
    {
        $select = $this->database->connection()->select()
            ->distinct()
            ->from($this->database->table(self::TABLE), 'tag')
            ->where('moment <= ?', $now)
            ->order('tag');

        return array_column($this->database->rows($select), 'tag');
    }

    /**
     * @inheritDoc
     */
    public function forget(int $until): void
    {
        $this->database->connection()->delete($this->database->table(self::TABLE), ['moment <= ?' => $until]);
    }
}
