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
use Hryvinskyi\ContentSlider\Model\Save\Conflicts;
use Hryvinskyi\ContentSlider\Model\Save\Preparation;
use Hryvinskyi\ContentSlider\Model\Save\Refusals;
use Hryvinskyi\ContentSlider\Model\Store\AllOrNothingInterface;
use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRepositoryInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRuleInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Reads sliders, and lets one through to the shop when nobody changed it meanwhile and no rule is broken
 */
class SliderRepository implements SliderRepositoryInterface
{
    /**
     * @param SliderStoreInterface $sliders
     * @param AllOrNothingInterface $work
     * @param Preparation $preparation
     * @param SliderRuleInterface $rules
     * @param PlaceOrders $places
     * @param Conflicts $conflicts
     * @param Refusals $refusals
     * @param SliderPartsInterface $parts
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly SliderStoreInterface $sliders,
        private readonly AllOrNothingInterface $work,
        private readonly Preparation $preparation,
        private readonly SliderRuleInterface $rules,
        private readonly PlaceOrders $places,
        private readonly Conflicts $conflicts,
        private readonly Refusals $refusals,
        private readonly SliderPartsInterface $parts,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(int $sliderId): SliderInterface
    {
        return $this->sliders->find($sliderId) ?? throw NoSuchEntityException::singleField('id', $sliderId);
    }

    /**
     * @inheritDoc
     */
    public function getByCode(string $code): SliderInterface
    {
        return $this->sliders->findByCode($code) ?? throw NoSuchEntityException::singleField('code', $code);
    }

    /**
     * @inheritDoc
     */
    public function save(SliderInterface $slider, string $person): SliderInterface
    {
        // When another slider takes the code meanwhile, this is done again and the rule about names finds that slider.
        return $this->get($this->work->together(fn (): int => $this->write($slider, $person)));
    }

    /**
     * Write a slider
     *
     * @param SliderInterface $slider
     * @param string $person
     * @return int its id
     */
    private function write(SliderInterface $slider, string $person): int
    {
        $change = $this->parts->change($person, $this->clock->now());
        $stored = $slider->getId() === 0 ? null : $this->opened($slider, $change);
        $next = $this->preparation->of($slider, $stored);
        $problems = $this->rules->check($next, $stored);
        if ($problems !== []) {
            $this->refusals->of($problems);
        }
        $sliderId = $this->sliders->put($next, $change);
        $this->places->write($sliderId, $next, $stored, $change);

        return $sliderId;
    }

    /**
     * Get the slider of the shop, still as the person opened it
     *
     * @param SliderInterface $slider
     * @param ChangeInterface $now stands for a change nobody noted
     * @return SliderInterface
     */
    private function opened(SliderInterface $slider, ChangeInterface $now): SliderInterface
    {
        $stored = $this->sliders->hold($slider->getId())
            ?? throw NoSuchEntityException::singleField('id', $slider->getId());
        if ($stored->getRevision() !== $slider->getRevision()) {
            $this->conflicts->ofSlider($stored->getLastChange() ?? $now);
        }

        return $stored;
    }
}
