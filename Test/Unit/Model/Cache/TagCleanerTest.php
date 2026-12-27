<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Cache;

use Hryvinskyi\ContentSlider\Model\Cache\SliderTags;
use Hryvinskyi\ContentSlider\Model\Cache\TagCleaner;
use Hryvinskyi\ContentSlider\Model\Cache\TagsToClean;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * How the caches are told what to drop
 */
class TagCleanerTest extends TestCase
{
    public function testBlocksAndPagesLoseWhatHasTheTagsAndNoTagIsNotEveryTag(): void
    {
        $told = [];
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('clean')->willReturnCallback(static function (array $tags) use (&$told): bool {
            $told[] = ['blocks', $tags];

            return true;
        });
        $events = $this->createStub(ManagerInterface::class);
        $events->method('dispatch')->willReturnCallback(
            static function (string $event, array $data) use (&$told): void {
                $object = $data['object'] ?? null;
                $told[] = [$event, $object instanceof IdentityInterface ? $object->getIdentities() : null];
            }
        );
        $cleaner = new TagCleaner($cache, $events, new TagsToClean());

        $cleaner->clean([]);
        $cleaner->clean(['content_slider_1', 'content_slider_1']);

        self::assertSame(
            [['blocks', ['content_slider_1']], ['clean_cache_by_tags', ['content_slider_1']]],
            $told
        );
    }

    public function testTheTagOfAPlaceHoldsOnlyWhatEveryCacheTakes(): void
    {
        self::assertSame('content_slider_place_page_top_left', (new SliderTags())->ofPlace('page.top-left'));
    }
}
