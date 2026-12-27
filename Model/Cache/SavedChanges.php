<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ContentSliderApi\Api\ChangeWatchInterface;
use Hryvinskyi\ContentSliderApi\Api\TagCleanerInterface;
use Psr\Log\LoggerInterface;

/**
 * Has the storefront built again after a write
 *
 * A page that is built before the commit reads what was there before, so nothing is cleaned until then. By that time
 * the write is done and nothing here may fail it any more: when the caches do not answer, the tags are left to the job
 * of the next minute.
 */
class SavedChanges
{
    /**
     * @param TagCleanerInterface $cleaner
     * @param ChangeWatchInterface $watch
     * @param AfterCommitInterface $afterCommit
     * @param UtcClockInterface $clock
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly TagCleanerInterface $cleaner,
        private readonly ChangeWatchInterface $watch,
        private readonly AfterCommitInterface $afterCommit,
        private readonly UtcClockInterface $clock,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Clean tags once the write is there for everybody
     *
     * @param list<string> $tags
     * @return void
     */
    public function clean(array $tags): void
    {
        $this->afterCommit->run(function () use ($tags): void {
            try {
                $this->cleaner->clean($tags);
            } catch (\Throwable $failure) {
                $this->logger->error('The caches could not be cleaned after a slider was saved.', [
                    'tags' => $tags,
                    'exception' => $failure,
                ]);
                $this->watch->watch($tags, $this->clock->now()->getTimestamp());
            }
        });
    }
}
