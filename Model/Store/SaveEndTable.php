<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\ContentSliderApi\Api\Exception\SaveRunningException;
use Magento\Framework\DB\Adapter\DuplicateException;
use Magento\Framework\DB\Adapter\LockWaitException;

/**
 * Keeps in the database which slider was saved under the id of which request
 *
 * The row of a save that is at work is locked by its transaction. A reader does not wait for it: that the row is
 * locked is the answer.
 */
class SaveEndTable implements SaveEndStoreInterface
{
    private const TABLE = '_save';

    /** What MySQL says of a locked row to who does not wait; MariaDB says it as a wait that ended */
    private const LOCKED = 3572;

    /**
     * @param Database $database
     */
    public function __construct(private readonly Database $database)
    {
    }

    /**
     * @inheritDoc
     */
    public function begin(string $requestId, int $moment): bool
    {
        try {
            $this->database->connection()->insert(
                $this->database->table(self::TABLE),
                ['request_id' => $requestId, 'moment' => $moment]
            );
        } catch (DuplicateException) {
            return false;
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    public function end(string $requestId, int $sliderId): void
    {
        $this->database->connection()->update(
            $this->database->table(self::TABLE),
            ['slider_id' => $sliderId],
            ['request_id = ?' => $requestId]
        );
    }

    /**
     * @inheritDoc
     */
    public function find(string $requestId): ?int
    {
        $connection = $this->database->connection();
        $select = $connection->select()
            ->from($this->database->table(self::TABLE), 'slider_id')
            ->where('request_id = ?', $requestId);
        try {
            $sliderId = $connection->fetchOne($select->assemble() . ' FOR UPDATE NOWAIT');
        } catch (LockWaitException $locked) {
            $this->refuse($locked);
        } catch (\Zend_Db_Statement_Exception $failure) {
            if ($this->isLocked($failure)) {
                $this->refuse($failure);
            }
            throw $failure;
        }

        return is_numeric($sliderId) ? (int) $sliderId : null;
    }

    /**
     * @inheritDoc
     */
    public function forget(int $until): void
    {
        $this->database->connection()->delete($this->database->table(self::TABLE), ['moment <= ?' => $until]);
    }

    /**
     * Whether a query failed because the row is locked
     *
     * @param \Throwable $failure
     * @return bool
     */
    private function isLocked(\Throwable $failure): bool
    {
        $cause = $failure->getPrevious();

        return $cause instanceof \PDOException && ($cause->errorInfo[1] ?? null) === self::LOCKED;
    }

    /**
     * Refuse to say how a save ended that is at work
     *
     * @param \Exception $locked
     * @return never
     * @throws SaveRunningException
     */
    private function refuse(\Exception $locked): never
    {
        throw new SaveRunningException(__('This save has not ended yet.'), $locked);
    }
}
