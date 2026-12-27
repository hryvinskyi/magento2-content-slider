<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Config;

use Hryvinskyi\Carousel\Api\EnginePoolInterface;
use Hryvinskyi\ContentSlider\Model\Config\General;
use Hryvinskyi\ContentSlider\Model\Config\Movement;
use Hryvinskyi\ContentSlider\Model\Config\Pictures;
use Hryvinskyi\ContentSlider\Model\Config\ShopSettings;
use Hryvinskyi\ContentSlider\Model\Config\Video;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopConfig;
use Hryvinskyi\ContentSliderApi\Api\Config\GeneralInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\MovementInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\PicturesInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\VideoInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the settings of a shop come to
 */
class ConfigTest extends TestCase
{
    public function testASettingOfAStoreViewHoldsThereAndNowhereElse(): void
    {
        $general = new General(
            $this->shop([GeneralInterface::XML_PATH_ENABLED => ['default' => '1', 'store 2' => '0']])
        );

        self::assertSame([true, false], [$general->isEnabled(1), $general->isEnabled(2)]);
    }

    public function testAnEngineThatIsGoneGivesWayToTheOneThatIsAlwaysThere(): void
    {
        $engines = $this->createStub(EnginePoolInterface::class);
        $engines->method('has')->willReturnCallback(static fn (string $code): bool => $code !== 'gone');
        $movement = new Movement(
            $this->shop([MovementInterface::XML_PATH_ENGINE => ['store 1' => 'splide', 'store 2' => 'gone']]),
            $engines
        );

        self::assertSame(['splide', 'builtin'], [$movement->getEngine(1), $movement->getEngine(2)]);
    }

    /**
     * @param string $chosen
     * @param array<string,int> $qualities
     * @return void
     */
    #[DataProvider('formats')]
    public function testTheChosenFormatsCarryTheirQuality(string $chosen, array $qualities): void
    {
        $pictures = new Pictures($this->shop([
            PicturesInterface::XML_PATH_FORMATS => ['default' => $chosen],
            PicturesInterface::XML_PATH_AVIF_QUALITY => ['default' => '55'],
            PicturesInterface::XML_PATH_WEBP_QUALITY => ['default' => '900'],
        ]));

        self::assertSame($qualities, $pictures->getQualities());
    }

    /**
     * @return array<string,array{string,array<string,int>}>
     */
    public static function formats(): array
    {
        return [
            'both, and a quality above the scale' => [PicturesInterface::FORMATS_AVIF, ['avif' => 55, 'webp' => 100]],
            'the older one' => [PicturesInterface::FORMATS_WEBP, ['webp' => 100]],
            'none' => [PicturesInterface::FORMATS_ORIGINAL, []],
        ];
    }

    public function testTheKeyOfYouTubeIsKeptEncrypted(): void
    {
        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('decrypt')->willReturnCallback(static fn (string $kept): string => strrev($kept));
        $key = fn (mixed $kept): string => (new Video(
            $this->shop([VideoInterface::XML_PATH_YOUTUBE_KEY => ['default' => $kept]]),
            $encryptor
        ))->getYouTubeKey();

        self::assertSame(['key', ''], [$key('yek'), $key(null)]);
    }

    /**
     * Get the settings of a shop
     *
     * @param array<string,array<string,mixed>> $values by the path and by the scope
     * @return ShopSettings
     */
    private function shop(array $values): ShopSettings
    {
        return new ShopSettings(new ShopConfig($values));
    }
}
