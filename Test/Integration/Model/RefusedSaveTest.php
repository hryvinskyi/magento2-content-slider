<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model;

use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Exception\InvalidDocumentException;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderChangedException;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderRefusedException;
use Hryvinskyi\ContentSliderApi\Api\SliderActionsInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderListInterface;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * What a refused save leaves in the shop: nothing
 *
 * A transaction that keeps a test apart would hide what a save takes back, so these tests write for real and delete
 * what they made.
 */
#[DbIsolation(false)]
class RefusedSaveTest extends SliderTestCase
{
    private const PLACE = 'a_place_of_refused_saves';

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        foreach ($this->service(SliderListInterface::class)->getAll() as $slider) {
            $this->service(SliderActionsInterface::class)->delete($slider->getId(), 'Olena');
        }
    }

    public function testEveryRuleOfTheShopIsAskedAndSaysWhereItIsBroken(): void
    {
        $this->save();
        try {
            $this->save([
                'from' => '2026-12-24',
                'until' => '2026-11-26',
                'fields' => [['key' => 'Story!', 'name' => 'Story', 'kind' => 'text']],
                'items' => [
                    Documents::item(['button' => Documents::text('See them')]),
                    Documents::item(['from' => '2026-12-24', 'until' => '2026-11-26']),
                ],
                'css_class' => 'a.b',
                'css' => '@import "x";',
            ]);
            self::fail('A slider with problems was saved.');
        } catch (SliderRefusedException $refusal) {
            $places = [];
            foreach ($refusal->getProblems() as $problem) {
                $places[] = ltrim($problem->getItemNumber() . ' ' . $problem->getField());
            }
        }

        self::assertEqualsCanonicalizing(
            ['name', 'until', 'fields.0.key', '1 title', '1 link', '2 until', 'css_class', 'css'],
            $places
        );
        self::assertCount(1, $this->service(SliderListInterface::class)->getAll());
    }

    public function testASaveThatIsRefusedAtItsLastStepLeavesNothing(): void
    {
        $slider = $this->save(['items' => [Documents::item(['title' => Documents::text('Bags')])]]);
        $before = $this->stored($slider);

        try {
            $this->resave($slider, [
                'name' => 'Autumn',
                'items' => [],
                'places' => [self::PLACE],
                'orders' => [['place' => self::PLACE, 'seen' => [], 'wanted' => []]],
            ]);
            self::fail('An order without the slider itself was taken.');
        } catch (InvalidDocumentException) {
            self::assertEquals($before, $this->stored($slider));
        }
    }

    public function testTheSecondOfTwoPeopleIsToldWhoWasFirst(): void
    {
        $opened = $this->save();
        $first = $this->resave($opened, ['name' => 'Autumn'], 'Olena');

        $refusal = $this->refusal($opened, ['name' => 'Winter']);

        self::assertNull($refusal->getPlace());
        $this->assertTells($first->getLastChange(), $refusal);
        self::assertSame('Autumn', $this->stored($opened)->getName());
    }

    public function testAnOrderThatSomebodyChangedMeanwhileIsNotWrittenOver(): void
    {
        $one = $this->save(['name' => 'One', 'places' => [self::PLACE]]);
        $two = $this->save(['name' => 'Two', 'places' => [self::PLACE]]);
        $seen = [$one->getId(), $two->getId()];
        $turned = array_reverse($seen);
        $order = ['place' => self::PLACE, 'seen' => $seen, 'wanted' => $turned];
        $first = $this->resave($two, ['orders' => [$order]], 'Olena');

        $refusal = $this->refusal($one, ['name' => 'Winter', 'orders' => [['wanted' => $seen] + $order]]);

        self::assertSame(self::PLACE, $refusal->getPlace());
        $this->assertTells($first->getLastChange(), $refusal);
        self::assertSame($turned, $this->service(SliderListInterface::class)->getOrder(self::PLACE));
        self::assertSame('One', $this->stored($one)->getName());
    }

    /**
     * Assert that a refusal names the person and the time of a change
     *
     * @param ChangeInterface|null $change
     * @param SliderChangedException $refusal
     * @return void
     */
    private function assertTells(?ChangeInterface $change, SliderChangedException $refusal): void
    {
        self::assertNotNull($change);
        self::assertSame('Olena', $refusal->getChange()->getPerson());
        self::assertEquals($change->getMoment(), $refusal->getChange()->getMoment());
        self::assertStringStartsWith('Not saved: Olena changed ', $refusal->getMessage());
    }
}
