<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSlider\Model\Place\PlaceOrders;
use Hryvinskyi\ContentSlider\Model\Store\AllOrNothingInterface;
use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderActionsInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Copies, switches and deletes sliders of the shop
 *
 * What a slider holds was checked and cleaned when it was saved, so none of this asks the rules again: a copy keeps
 * the markup others wrote, whoever makes it.
 */
class SliderActions implements SliderActionsInterface
{
    private const LONGEST_NAME = 255;
    private const LONGEST_CODE = 64;

    /**
     * @param SliderStoreInterface $sliders
     * @param AllOrNothingInterface $work
     * @param PlaceOrders $places
     * @param SliderPartsInterface $parts
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly SliderStoreInterface $sliders,
        private readonly AllOrNothingInterface $work,
        private readonly PlaceOrders $places,
        private readonly SliderPartsInterface $parts,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function duplicate(int $sliderId, string $person): SliderInterface
    {
        // When another copy takes the code meanwhile, this is done again and the search for a free one goes past it.
        return $this->work->together(fn (): SliderInterface => $this->copy($sliderId, $person));
    }

    /**
     * @inheritDoc
     */
    public function switch(int $sliderId, bool $isOn, string $person): SliderInterface
    {
        return $this->work->together(function () use ($sliderId, $isOn, $person): SliderInterface {
            $slider = $this->held($sliderId);
            if ($slider->isOn() === $isOn) {
                return $slider;
            }

            return $this->held($this->sliders->put($slider->switched($isOn), $this->change($person)));
        });
    }

    /**
     * @inheritDoc
     */
    public function delete(int $sliderId, string $person): void
    {
        $this->work->together(function () use ($sliderId, $person): void {
            $this->places->leave($this->held($sliderId), $this->change($person));
            $this->sliders->remove($sliderId);
        });
    }

    /**
     * Write a copy of a slider under the first code that is free
     *
     * @param int $sliderId
     * @param string $person
     * @return SliderInterface
     * @throws NoSuchEntityException
     */
    private function copy(int $sliderId, string $person): SliderInterface
    {
        $slider = $this->held($sliderId);
        $number = 1;
        while ($this->sliders->hasCode($this->codeOfCopy($slider, $number))) {
            $number++;
        }
        $copy = $slider->copy($this->nameOfCopy($slider, $number), $this->codeOfCopy($slider, $number));

        return $this->held($this->sliders->put($copy, $this->change($person)));
    }

    /**
     * Get a slider nobody else can change now
     *
     * @param int $sliderId
     * @return SliderInterface
     * @throws NoSuchEntityException
     */
    private function held(int $sliderId): SliderInterface
    {
        return $this->sliders->hold($sliderId) ?? throw NoSuchEntityException::singleField('id', $sliderId);
    }

    /**
     * Get the change a person makes now
     *
     * @param string $person
     * @return ChangeInterface
     */
    private function change(string $person): ChangeInterface
    {
        return $this->parts->change($person, $this->clock->now());
    }

    /**
     * Get the name of a copy
     *
     * @param SliderInterface $slider
     * @param int $number
     * @return string
     */
    private function nameOfCopy(SliderInterface $slider, int $number): string
    {
        $named = static fn (string $name): string => (string) (
            $number === 1 ? __('%1 (copy)', $name) : __('%1 (copy %2)', $name, $number)
        );

        return $named(mb_substr($slider->getName(), 0, self::LONGEST_NAME - mb_strlen($named(''))));
    }

    /**
     * Get the code of a copy
     *
     * @param SliderInterface $slider
     * @param int $number
     * @return string
     */
    private function codeOfCopy(SliderInterface $slider, int $number): string
    {
        $end = $number === 1 ? '-copy' : '-copy-' . $number;

        return substr($slider->getCode(), 0, self::LONGEST_CODE - strlen($end)) . $end;
    }
}
