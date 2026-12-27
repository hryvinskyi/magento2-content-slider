<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * The connection to the tables of the sliders
 */
class Database implements AllOrNothingInterface
{
    private const PREFIX = 'hryvinskyi_content_slider';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * Get the connection
     *
     * @return AdapterInterface
     */
    public function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * Get the full name of a table of the sliders
     *
     * @param string $end what follows the common beginning, such as `_item`; '' for the sliders themselves
     * @return string
     */
    public function table(string $end): string
    {
        return $this->resource->getTableName(self::PREFIX . $end);
    }

    /**
     * Read rows
     *
     * @param Select $select
     * @return list<array<string,string>> a column without a value is absent
     */
    public function rows(Select $select): array
    {
        $rows = [];
        foreach ($this->connection()->fetchAll($select) as $row) {
            $columns = [];
            foreach (is_array($row) ? $row : [] as $name => $value) {
                if (is_scalar($value)) {
                    $columns[(string) $name] = (string) $value;
                }
            }
            $rows[] = $columns;
        }

        return $rows;
    }

    /**
     * Add a row and get the id the database gave it
     *
     * @param string $end of the table's name
     * @param array<string,int|string|null> $row
     * @return int
     */
    public function add(string $end, array $row): int
    {
        $connection = $this->connection();
        $connection->insert($this->table($end), $row);
        $id = $connection->fetchOne('SELECT LAST_INSERT_ID()');

        return is_numeric($id) ? (int) $id : 0;
    }

    /**
     * Get those of some ids that a table of the shop has
     *
     * @param string $table
     * @param string $column
     * @param list<int> $ids
     * @return list<int>
     */
    public function known(string $table, string $column, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $select = $this->connection()->select()
            ->from($this->resource->getTableName($table), $column)
            ->where($this->connection()->quoteIdentifier($column) . ' IN (?)', $ids)
            ->order($column);

        return array_map(static fn (array $row): int => (int) ($row[$column] ?? 0), $this->rows($select));
    }

    /**
     * @inheritDoc
     */
    public function together(\Closure $work): mixed
    {
        try {
            return $this->once($work);
        } catch (CodeTakenException $taken) {
            // What stands around it has lost what it wrote before as well, so only the outermost work begins again.
            return $this->connection()->getTransactionLevel() === 0 ? $this->once($work) : throw $taken;
        }
    }

    /**
     * Do a piece of work in a transaction
     *
     * @template T
     * @param \Closure():T $work
     * @return T
     */
    private function once(\Closure $work): mixed
    {
        $connection = $this->connection();
        $connection->beginTransaction();
        try {
            $done = $work();
            $connection->commit();

            return $done;
        } catch (\Throwable $failure) {
            $connection->rollBack();
            throw $failure;
        }
    }
}
