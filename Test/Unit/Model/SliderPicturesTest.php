<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model;

use Hryvinskyi\ContentProvider\Api\SourceInterface;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopSources;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Data\FolderUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PictureUseInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingKindInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingReaderInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingValuesInterface;
use PHPUnit\Framework\TestCase;

/**
 * How sliders are found by a file or a folder, and follow it
 */
class SliderPicturesTest extends TestCase
{
    /**
     * @var Workshop
     */
    private Workshop $shop;

    /**
     * @var array<string,int>
     */
    private array $ids = [];

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $settings = [];
        foreach (['folder' => SettingKindInterface::FOLDER, 'note' => SettingKindInterface::TEXT] as $code => $kind) {
            $setting = $this->createStub(SettingInterface::class);
            $setting->method('getCode')->willReturn($code);
            $setting->method('getKind')->willReturn($kind);
            $settings[] = $setting;
        }
        $source = $this->createStub(SourceInterface::class);
        $source->method('getSettings')->willReturn($settings);
        $values = $this->createStub(SettingValuesInterface::class);
        $values->method('getRefusals')->willReturn([]);
        $reader = $this->createStub(SettingReaderInterface::class);
        $reader->method('read')->willReturn($values);
        $this->shop = new Workshop(new ShopSources(['media' => $source]), $reader);
        $this->save('Hero', ['items' => [
            Documents::item(['picture' => Documents::picture('a.jpg')]),
            Documents::item(['picture' => Documents::picture('b.jpg'), 'pictures' => ['a.jpg']]),
        ]]);
        $this->save('Bags', $this->folder('media', 'shop/bags', 'shop/bags'));
        $this->save('Small bags', ['source' => 'custom'] + $this->folder('media', 'shop/bags/small', ''));
        $this->save('Bagsy', $this->folder('media', 'shop/bagsy', ''));
    }

    public function testAFileIsFoundInEveryItemThatNamesIt(): void
    {
        self::assertSame(['Hero 1 a.jpg', 'Hero 2 a.jpg'], $this->lines($this->shop->pictures->getUses(['a.jpg'])));
        self::assertSame(
            ['Hero 1 a.jpg', 'Hero 2 b.jpg', 'Hero 2 a.jpg'],
            $this->lines($this->shop->pictures->getUses())
        );
    }

    public function testANewAddressReachesEveryItemAndLeavesOtherSlidersAsTheyWere(): void
    {
        $changed = $this->shop->pictures->changeAddresses(['a.jpg' => 'new/a.jpg'], 'Andrii');
        $hero = $this->shop->stored($this->ids['Hero']);

        self::assertSame([$this->ids['Hero']], $changed);
        self::assertSame(['new/a.jpg'], $hero->getItems()[0]->getFiles());
        self::assertSame(['b.jpg', 'new/a.jpg'], $hero->getItems()[1]->getFiles());
        self::assertSame([2, 'Andrii'], [$hero->getRevision(), $hero->getLastChange()?->getPerson()]);
    }

    public function testAFolderIsFoundWithThoseInsideItAndNotWithOnesOfALikeName(): void
    {
        self::assertSame(
            ['Bags shop/bags chosen', 'Small bags shop/bags/small kept'],
            array_map(static fn (FolderUseInterface $use): string => sprintf(
                '%s %s %s',
                $use->getSliderName(),
                $use->getFolder(),
                $use->isChosen() ? 'chosen' : 'kept'
            ), $this->shop->pictures->getTakers('shop/bags'))
        );
    }

    public function testAFolderIsFollowedAndATextThatReadsAsAFolderIsNot(): void
    {
        $changed = $this->shop->pictures->changeFolder('shop/bags', 'shop/cases', 'Andrii');
        $settings = array_map(
            fn (string $name): ?array => $this->shop->stored($this->ids[$name])->getSource('media')?->getValues(),
            ['Bags', 'Small bags', 'Bagsy']
        );

        self::assertSame([$this->ids['Bags'], $this->ids['Small bags']], $changed);
        self::assertSame([
            ['folder' => 'shop/cases', 'note' => 'shop/bags'],
            ['folder' => 'shop/cases/small', 'note' => ''],
            ['folder' => 'shop/bagsy', 'note' => ''],
        ], $settings);
    }

    /**
     * Save a slider
     *
     * @param string $name
     * @param array<string,mixed> $said
     * @return void
     */
    private function save(string $name, array $said): void
    {
        $slider = $this->shop->sliders->save($this->shop->slider(['name' => $name] + $said), 'Olena');
        $this->ids[$name] = $slider->getId();
    }

    /**
     * Say that a source takes a folder
     *
     * @param string $source
     * @param string $folder
     * @param string $note
     * @return array<string,mixed>
     */
    private function folder(string $source, string $folder, string $note): array
    {
        return [
            'source' => $source,
            'sources' => [
                ['code' => $source, 'settings' => ['folder' => $folder, 'note' => $note], 'mapping' => null],
            ],
        ];
    }

    /**
     * Write uses as lines
     *
     * @param list<PictureUseInterface> $uses
     * @return list<string>
     */
    private function lines(array $uses): array
    {
        return array_map(static fn (PictureUseInterface $use): string => sprintf(
            '%s %d %s',
            $use->getSliderName(),
            $use->getItemNumber(),
            $use->getPath()
        ), $uses);
    }
}
