<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

use Hryvinskyi\ContentSlider\Model\Store\Database;
use Magento\Framework\Model\CallbackPool;

/**
 * Leaves work to the commit of the connection the sliders are written through
 *
 * The platform runs what is left there after the outermost commit, and drops it when the transaction is rolled back.
 */
class CommitCallbacks implements AfterCommitInterface
{
    /**
     * @param Database $database
     */
    public function __construct(private readonly Database $database)
    {
    }

    /**
     * @inheritDoc
     */
    public function run(\Closure $work): void
    {
        $connection = $this->database->connection();
        if ($connection->getTransactionLevel() === 0) {
            $work();

            return;
        }
        CallbackPool::attach(spl_object_hash($connection), [$work, '__invoke']);
    }
}
