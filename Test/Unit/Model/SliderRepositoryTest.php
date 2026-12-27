<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model;

use Hryvinskyi\ContentProvider\Api\FieldMappingInterface;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderRefusedException;
use PHPUnit\Framework\TestCase;

/**
 * What a save does with a slider before it is written
 */
class SliderRepositoryTest extends TestCase
{
    /**
     * @var Workshop
     */
    private Workshop $shop;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->shop = new Workshop();
    }

    public function testTheCodeIsMadeOfTheFirstNameAndStaysWithEveryLaterOne(): void
    {
        $id = $this->save(['name' => 'Home hero', 'code' => 'something-else']);
        $made = $this->shop->stored($id)->getCode();
        $this->shop->sliders->save($this->shop->changed($id, ['name' => 'Autumn', 'code' => 'autumn']), 'Olena');
        $renamed = $this->shop->stored($id);

        self::assertSame(['home-hero', 'Autumn', 'home-hero'], [$made, $renamed->getName(), $renamed->getCode()]);
    }

    public function testANameWhoseCodeIsTakenIsRefusedForANewSliderAndFineForARename(): void
    {
        $this->save(['name' => 'Home hero']);
        $other = $this->save(['name' => 'Autumn']);

        self::assertSame(
            ['name: There is a slider with this name. Its code would be the same.'],
            $this->refusedNew(['name' => 'Home, hero'])
        );
        $this->shop->sliders->save($this->shop->changed($other, ['name' => 'Home hero']), 'Olena');
        self::assertSame('autumn', $this->shop->stored($other)->getCode());
    }

    public function testACodeSomebodyTookAtTheSameMomentIsRefusedInTheSameWords(): void
    {
        $this->shop->store->comeFirst($this->shop->slider(['name' => 'Home hero'])->beginning('home-hero'));

        self::assertSame(
            ['name: There is a slider with this name. Its code would be the same.'],
            $this->refusedNew(['name' => 'Home hero'])
        );
    }

    public function testEverythingThatIsWrongIsSaidAtOnceAndNothingIsKept(): void
    {
        $id = $this->save(['name' => 'Home hero', 'items' => [Documents::item()]]);
        $before = $this->shop->stored($id);
        $wrong = $this->shop->changed($id, [
            'name' => ' ',
            'from' => '2026-11-26',
            'until' => '2026-11-25',
            'items' => [Documents::item(), Documents::item(['button' => Documents::text('Buy')])],
        ]);

        self::assertSame(
            [
                'name: Give it a name.',
                'until: The last day is before the first.',
                'item 2 title: An item with a button needs a title: it is what a screen reader reads first.',
                'item 2 link: The button “Buy” leads nowhere.',
            ],
            $this->refused(fn () => $this->shop->sliders->save($wrong, 'Olena'))
        );
        self::assertEquals($before, $this->shop->stored($id));
    }

    public function testASourceKeepsItsSettingsAndItsMappingWhileAnotherOneIsChosen(): void
    {
        $folder = ['code' => 'folder', 'settings' => ['folder' => 'wysiwyg/bags'], 'mapping' => null];
        $mapping = ['fields' => [['field' => 'title', 'from' => 'name', 'text' => null]], 'own' => []];
        $products = ['code' => 'products', 'settings' => ['limit' => 8, 'of' => []], 'mapping' => $mapping];
        $id = $this->save(['source' => 'products', 'sources' => [$products]]);
        $this->resave($id, ['source' => 'folder', 'sources' => [$folder]]);
        $this->resave($id, ['source' => 'products', 'sources' => []]);
        $slider = $this->shop->stored($id);

        self::assertSame(['limit' => 8, 'of' => []], $slider->getSource('products')?->getValues());
        self::assertInstanceOf(FieldMappingInterface::class, $slider->getSource('products')->getMapping());
        self::assertSame(['folder' => 'wysiwyg/bags'], $slider->getSource('folder')?->getValues());
    }

    public function testATypeKeepsItsSettingsWhileAnotherOneIsChosen(): void
    {
        $slideshow = ['code' => 'slideshow', 'settings' => ['loop' => true]];
        $id = $this->save(['type' => 'slideshow', 'types' => [$slideshow]]);
        $this->resave($id, ['type' => 'grid', 'types' => [['code' => 'grid', 'settings' => ['rows' => 2]]]]);
        $this->resave($id, ['type' => 'slideshow', 'types' => [['code' => 'grid', 'settings' => ['rows' => 3]]]]);
        $slider = $this->shop->stored($id);

        self::assertSame(
            ['slideshow', ['loop' => true], ['rows' => 3]],
            [
                $slider->getTypeCode(),
                $slider->getType('slideshow')?->getValues(),
                $slider->getType('grid')?->getValues(),
            ]
        );
    }

    public function testAnItemOfAnotherSliderIsTakenForANewOne(): void
    {
        $other = $this->save(['name' => 'Autumn', 'items' => [Documents::item()]]);
        $foreign = $this->itemIds($other)[0];
        $id = $this->save(['name' => 'Home hero', 'items' => [Documents::item(['id' => $foreign])]]);
        $this->resave($id, ['items' => [
            Documents::item(['id' => $this->itemIds($id)[0]]),
            Documents::item(['id' => $foreign]),
        ]]);

        self::assertNotContains($foreign, $this->itemIds($id));
        self::assertCount(2, array_unique($this->itemIds($id)));
    }

    /**
     * Save a new slider
     *
     * @param array<string,mixed> $said
     * @return int
     */
    private function save(array $said): int
    {
        return $this->shop->sliders->save($this->shop->slider($said), 'Olena')->getId();
    }

    /**
     * Save a slider of the store with some of it changed
     *
     * @param int $id
     * @param array<string,mixed> $changes
     * @return void
     */
    private function resave(int $id, array $changes): void
    {
        $this->shop->sliders->save($this->shop->changed($id, $changes), 'Olena');
    }

    /**
     * Get what is wrong with a new slider
     *
     * @param array<string,mixed> $said
     * @return list<string>
     */
    private function refusedNew(array $said): array
    {
        return $this->refused(fn () => $this->save($said));
    }

    /**
     * Get what a save is refused for, with where each problem is
     *
     * @param \Closure():mixed $save
     * @return list<string>
     */
    private function refused(\Closure $save): array
    {
        try {
            $save();
        } catch (SliderRefusedException $refusal) {
            return array_map(
                static fn (ProblemInterface $problem): string => sprintf(
                    '%s%s: %s',
                    $problem->getItemNumber() === null ? '' : 'item ' . $problem->getItemNumber() . ' ',
                    $problem->getField(),
                    $problem->getSentence()
                ),
                $refusal->getProblems()
            );
        }
        self::fail('The save was not refused.');
    }

    /**
     * Get the ids of the items of a slider
     *
     * @param int $id
     * @return list<int>
     */
    private function itemIds(int $id): array
    {
        return array_map(
            static fn (SliderItemInterface $item): int => $item->getId(),
            $this->shop->stored($id)->getItems()
        );
    }
}
