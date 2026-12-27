<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model;

use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

/**
 * What is done to a slider without opening it
 */
class SliderActionsTest extends TestCase
{
    /**
     * @var Workshop
     */
    private Workshop $shop;

    /**
     * @var int
     */
    private int $id;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->shop = new Workshop();
        $this->id = $this->shop->sliders->save($this->shop->slider(['places' => ['home']]), 'Olena')->getId();
    }

    public function testASecondCopyHasANumber(): void
    {
        $names = [];
        foreach (['first', 'second'] as $copy) {
            $made = $this->shop->actions->duplicate($this->id, 'Olena');
            $names[$copy] = [$made->getName(), $made->getCode()];
        }

        self::assertSame(
            ['first' => ['Home hero (copy)', 'home-hero-copy'], 'second' => ['Home hero (copy 2)', 'home-hero-copy-2']],
            $names
        );
    }

    public function testACopyMadeAtTheSameMomentAsAnotherOneTakesTheNextNumber(): void
    {
        $this->shop->store->comeFirst($this->shop->slider(['name' => 'Other'])->beginning('home-hero-copy'));

        self::assertSame('home-hero-copy-2', $this->shop->actions->duplicate($this->id, 'Olena')->getCode());
    }

    public function testACopyOfASliderWithTheLongestNameFits(): void
    {
        $long = $this->shop->sliders->save($this->shop->slider(['name' => str_repeat('a', 255)]), 'Olena')->getId();
        $copy = $this->shop->actions->duplicate($long, 'Olena');

        self::assertSame(
            [str_repeat('a', 248) . ' (copy)', str_repeat('a', 59) . '-copy'],
            [$copy->getName(), $copy->getCode()]
        );
    }

    public function testASwitchIsAChangeOnlyWhenSomethingChanges(): void
    {
        $on = $this->shop->actions->switch($this->id, true, 'Andrii');
        $still = $this->shop->actions->switch($this->id, true, 'Olena');

        self::assertSame([true, 2, 'Andrii'], [$on->isOn(), $on->getRevision(), $on->getLastChange()?->getPerson()]);
        self::assertEquals($on, $still);
    }

    public function testADeletedSliderIsAskedForInVain(): void
    {
        $this->shop->actions->delete($this->id, 'Olena');
        self::assertSame([], $this->shop->store->getOrder('home'));

        $this->expectException(NoSuchEntityException::class);
        $this->shop->actions->delete($this->id, 'Olena');
    }
}
