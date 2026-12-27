<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model;

use Hryvinskyi\ContentSlider\Model\Engine\FileWeightInterface;
use Hryvinskyi\ContentSlider\Model\Outside\AskedAddressesInterface;
use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\DisplayTypePoolInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderChecksInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderDocumentInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The types and the checks as the shop has them
 */
#[DbIsolation(true)]
class SliderChecksTest extends SliderTestCase
{
    public function testTheShopHasTheFiveTypes(): void
    {
        self::assertSame(
            ['slideshow', 'slider', 'slideset', 'panel', 'gridslider'],
            array_keys($this->service(DisplayTypePoolInterface::class)->getAll())
        );
    }

    public function testASliderIsCheckedByWhatTheShopKnows(): void
    {
        $asked = ['https://shop.test/gone' => ['asked' => 1795658400, 'answers' => false]];
        $this->service(AskedAddressesInterface::class)->write($asked);
        $slider = $this->service(SliderDocumentInterface::class)->read(Documents::slider(['items' => [
            Documents::item([
                'title' => Documents::text('Dusk'),
                'picture' => Documents::picture('wysiwyg/dusk.jpg'),
                'link' => ['kind' => 'address', 'target' => 'https://shop.test/gone'],
            ]),
            Documents::item(['title' => Documents::text('Gifts'), 'from' => '2026-12-01']),
        ]]));

        self::assertSame(
            [
                'A picture says nothing to a screen reader: “Dusk” has no line for what its picture shows.',
                'An address does not answer: “Dusk” leads to https://shop.test/gone, and there was no answer when it'
                    . ' was asked last night.',
                'One item waits for its day: “Gifts” comes on 1 Dec. Change the date above the preview to see it.',
                'Nothing moves by itself: So nothing needs a pause button.',
            ],
            array_map(
                static fn (CheckResultInterface $result): string => $result->getTitle() . ': ' . $result->getText(),
                $this->service(SliderChecksInterface::class)->check($slider, 1, '2026-11-26', Screen::Desktop)
            )
        );
    }

    public function testTheFilesOfAnEngineAreWeighedAsTheyAreSent(): void
    {
        $weights = $this->service(FileWeightInterface::class);
        $script = $weights->weigh(['Hryvinskyi_Carousel::js/carousel.js']);
        $style = $weights->weigh(['Hryvinskyi_Carousel::css/carousel.css']);

        self::assertGreaterThan(1000, $script);
        self::assertLessThan(5000, $script, 'It is sent compressed.');
        self::assertSame(
            $script + $style,
            $weights->weigh([
                'Hryvinskyi_Carousel::js/carousel.js',
                'Hryvinskyi_Carousel::css/carousel.css',
                'Hryvinskyi_Carousel::js/nothing.js',
            ])
        );
    }
}
