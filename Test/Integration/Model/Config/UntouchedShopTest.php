<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model\Config;

use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSliderApi\Api\Config\GeneralInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\MovementInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\PicturesInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\ScreensInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\VideoInterface;

/**
 * A shop that set nothing
 */
class UntouchedShopTest extends SliderTestCase
{
    public function testAShopThatSetNothingHasWorkingSettings(): void
    {
        $screens = $this->service(ScreensInterface::class);
        $pictures = $this->service(PicturesInterface::class);

        self::assertTrue($this->service(GeneralInterface::class)->isEnabled(1));
        self::assertSame('builtin', $this->service(MovementInterface::class)->getEngine(1));
        self::assertSame([768, 1200], [$screens->getTabletStart(1), $screens->getDesktopStart(1)]);
        self::assertSame(['avif' => 55, 'webp' => 80], $pictures->getQualities());
        self::assertTrue($pictures->areCutInBackground());
        self::assertTrue($this->service(VideoInterface::class)->usesNoCookieAddress(1));
        self::assertSame('', $this->service(VideoInterface::class)->getYouTubeKey());
    }
}
