<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

use Hryvinskyi\ContentSliderApi\Api\ChangeWatchInterface;
use Psr\Log\LoggerInterface;

/**
 * Keeps the moments that whoever prints a slider tells
 *
 * A page is printed whether its moment could be kept or not.
 */
class ChangeWatch implements ChangeWatchInterface
{
    /**
     * @param ChangeStoreInterface $changes
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ChangeStoreInterface $changes,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function watch(array $tags, int $moment): void
    {
        try {
            $this->changes->add($tags, $moment);
        } catch (\Throwable $failure) {
            $this->logger->error('The next change of a slider could not be kept.', [
                'tags' => $tags,
                'moment' => $moment,
                'exception' => $failure,
            ]);
        }
    }
}
