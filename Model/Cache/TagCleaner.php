<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

use Hryvinskyi\ContentSliderApi\Api\TagCleanerInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\ManagerInterface;

/**
 * Drops cached blocks and cached pages by their tags
 *
 * They are two caches: the one of the application holds blocks, and the page caches, the built-in one and a server in
 * front of the shop, listen to an event of the platform. The cache of the application cleaned with no tag would lose
 * everything it holds.
 */
class TagCleaner implements TagCleanerInterface
{
    private const EVENT = 'clean_cache_by_tags';

    /**
     * @param CacheInterface $cache
     * @param ManagerInterface $events
     * @param TagsToClean $named
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly ManagerInterface $events,
        private readonly TagsToClean $named
    ) {
    }

    /**
     * @inheritDoc
     */
    public function clean(array $tags): void
    {
        $tags = array_values(array_unique($tags));
        if ($tags === []) {
            return;
        }
        $this->cache->clean($tags);
        $this->events->dispatch(self::EVENT, ['object' => $this->named->withTags($tags)]);
    }
}
