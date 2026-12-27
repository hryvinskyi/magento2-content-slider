<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Type;

use Hryvinskyi\ContentProvider\Api\Data\SourceFieldInterface;
use Hryvinskyi\ContentSlider\Test\Unit\Double\FoundItems;
use Hryvinskyi\ContentSlider\Test\Unit\Double\ShopTypes;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopSources;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\UiFormElements\Api\Settings\SettingInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingValuesInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What becomes of the settings of a type for one slider in one store view
 */
class TypeSettingsTest extends TestCase
{
    /**
     * @param string $type
     * @param string $setting
     * @param array<string,mixed> $without values with which the setting would do nothing
     * @param array<string,mixed> $with values with which it does something
     * @return void
     */
    #[DataProvider('settingsWithoutEffect')]
    public function testASettingThatWouldDoNothingIsNotOffered(
        string $type,
        string $setting,
        array $without,
        array $with
    ): void {
        self::assertSame(
            [false, true],
            [$this->read($type, $without)->isOffered($setting), $this->read($type, $with)->isOffered($setting)]
        );
    }

    /**
     * @return array<string,array{string,string,array<string,mixed>,array<string,mixed>}>
     */
    public static function settingsWithoutEffect(): array
    {
        return [
            'hover without arrows' => ['slider', 'arrows_on_hover', ['arrows' => 'none'], ['arrows' => 'outside']],
            'seconds of what stands still' => ['slideset', 'seconds', ['autoplay' => false], ['autoplay' => true]],
            'the pause button of the same' => ['slideset', 'pause', ['autoplay' => false], ['autoplay' => true]],
            'strength without a shade' => ['slideshow', 'shade_strength', ['shade' => 'none'], ['shade' => 'full']],
            'tablet of the shop' => ['panel', 'tablet_from', ['screens' => 'shop'], ['screens' => 'own']],
            'desktop of the shop' => ['panel', 'desktop_from', ['screens' => 'shop'], ['screens' => 'own']],
            'size of no title' => ['panel', 'title_size', ['show_title' => false], ['show_title' => true]],
            'look of no button' => ['panel', 'button_style', ['show_button' => false], ['show_button' => true]],
            'share of a picture above the text' => ['panel', 'share', ['side' => 'below'], ['side' => 'left']],
        ];
    }

    public function testTheCardOfAProductIsOfferedOnlyForWhatHasAPrice(): void
    {
        $shop = new ShopTypes(new ShopSources([
            'goods' => new FoundItems(['price' => SourceFieldInterface::PRICE]),
            'folder' => new FoundItems(['image' => SourceFieldInterface::PICTURE]),
        ]));
        $isOffered = static fn (string $source): bool => $shop->settings->read(
            (new Workshop())->slider(['type' => 'slider', 'source' => $source]),
            1
        )->isOffered('card');

        self::assertSame([true, false, false], array_map($isOffered, ['goods', 'folder', 'custom']));
    }

    public function testWhatTheChosenEngineCannotDoStaysInItsPlaceSwitchedOffWithTheReason(): void
    {
        $shop = new ShopTypes();
        $reasons = static fn (string $type, string $engine): array => array_filter(array_map(
            static fn (SettingInterface $setting): ?string => $setting->getUnavailable(),
            array_column(array_map(
                static fn (SettingInterface $setting): array => [$setting->getCode(), $setting],
                $shop->settings->describe($type, 0, $engine)
            ), 1, 0)
        ));
        $reason = 'Small does not do this. Choose another engine under Moved by to use it.';

        self::assertSame(
            array_fill_keys(['effect', 'loop', 'autoplay', 'seconds', 'pause'], $reason),
            $reasons('slideshow', 'small')
        );
        self::assertSame(['loop' => $reason], $reasons('gridslider', 'small'), 'Only what the type has is named.');
        self::assertSame([], $reasons('slideshow', 'library'));
        self::assertCount(
            count($shop->settings->describe('slideshow', 0, 'library')),
            $shop->settings->describe('slideshow', 0, 'small')
        );
    }

    public function testPicturesAreNoNavigationWithAnEngineThatCannotDrawThem(): void
    {
        $chosen = fn (string $engine): string => $this->read(
            'slideshow',
            ['navigation' => 'thumbs', 'engine' => $engine]
        )->getText('navigation');

        self::assertSame(['thumbs', 'dots', 'thumbs'], array_map($chosen, ['library', 'small', 'shop']));
    }

    public function testAStoreViewBringsTheSettingsOfTheShop(): void
    {
        $settings = array_column(array_map(
            static fn (SettingInterface $setting): array => [$setting->getCode(), $setting],
            (new ShopTypes())->settings->describe('slider', 2)
        ), 1, 0);

        self::assertSame([700, 1100], [
            $settings['tablet_from']->getDefault(),
            $settings['desktop_from']->getDefault(),
        ]);
        self::assertSame('The shop’s setting: Library', $settings['engine']->getOptions()[0]->getLabel());
    }

    /**
     * @param array<string,mixed> $kept
     * @param int $storeId
     * @param string $engine
     * @return void
     */
    #[DataProvider('engines')]
    public function testASliderIsMovedByTheEngineItChoseOrByThatOfTheShop(
        array $kept,
        int $storeId,
        string $engine
    ): void {
        $slider = (new Workshop())->slider(
            ['type' => 'slider', 'types' => [['code' => 'slider', 'settings' => $kept]]]
        );

        self::assertSame($engine, (new ShopTypes())->settings->getEngine($slider, $storeId)->getCode());
    }

    /**
     * @return array<string,array{array<string,mixed>,int,string}>
     */
    public static function engines(): array
    {
        return [
            'its own' => [['engine' => 'small'], 2, 'small'],
            'that of the store view' => [['engine' => 'shop'], 2, 'library'],
            'one that is not installed any more' => [['engine' => 'gone'], 1, 'builtin'],
        ];
    }

    /**
     * Read the settings of a slider
     *
     * @param string $type
     * @param array<string,mixed> $kept
     * @return SettingValuesInterface
     */
    private function read(string $type, array $kept): SettingValuesInterface
    {
        return (new ShopTypes())->settings->read(
            (new Workshop())->slider(['type' => $type, 'types' => [['code' => $type, 'settings' => $kept]]]),
            1
        );
    }
}
