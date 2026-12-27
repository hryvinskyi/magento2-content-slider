<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Usage;

use Hryvinskyi\ContentSlider\Model\Usage\SliderCodeFinder;
use Hryvinskyi\ContentSlider\Model\Usage\UseFollower;
use Hryvinskyi\ContentSlider\Model\Usage\UseIndex;
use Hryvinskyi\ContentSlider\Model\Usage\UseStoreInterface;
use Hryvinskyi\ContentSlider\Test\Unit\Double\TextsOfTheShop;
use Hryvinskyi\ContentSlider\Test\Unit\Double\WrittenLog;
use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;
use PHPUnit\Framework\TestCase;

/**
 * What a save of the CMS does to what is kept of its texts
 */
class UseFollowerTest extends TestCase
{
    public function testASaveThatDoesNotSayTheTextLeavesWhatIsKept(): void
    {
        $shop = new TextsOfTheShop();
        $shop->kept = ['page 7' => ['Autumn', ['hero']]];

        $this->follower($shop, new WrittenLog())->saved(PageKind::Page, 7, 'Winter', null);

        self::assertSame(['page 7' => ['Autumn', ['hero']]], $shop->kept);
    }

    public function testAPageIsSavedAndDeletedAlthoughItsUsesCannotBeKept(): void
    {
        $broken = $this->createStub(UseStoreInterface::class);
        $broken->method('put')->willThrowException(new \RuntimeException('The table is not there.'));
        $broken->method('remove')->willThrowException(new \RuntimeException('The table is not there.'));
        $log = new WrittenLog();
        $follower = $this->follower($broken, $log);

        $follower->saved(PageKind::Page, 7, 'Autumn', '{{content_slider id="hero"}}');
        $follower->deleted(PageKind::Page, 7);

        self::assertSame(['error', 'error'], $log->levels);
    }

    /**
     * Get what follows the texts of the CMS
     *
     * @param UseStoreInterface $uses
     * @param WrittenLog $log
     * @return UseFollower
     */
    private function follower(UseStoreInterface $uses, WrittenLog $log): UseFollower
    {
        return new UseFollower(new UseIndex(new SliderCodeFinder(), new TextsOfTheShop(), $uses), $uses, $log);
    }
}
