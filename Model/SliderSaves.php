<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ContentSlider\Model\Store\AllOrNothingInterface;
use Hryvinskyi\ContentSlider\Model\Store\SaveEndStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRepositoryInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderSavesInterface;

/**
 * Saves a slider and the id of the request together, so that one is never there without the other
 */
class SliderSaves implements SliderSavesInterface
{
    /**
     * @param SliderRepositoryInterface $sliders
     * @param SaveEndStoreInterface $ends
     * @param AllOrNothingInterface $work
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly SliderRepositoryInterface $sliders,
        private readonly SaveEndStoreInterface $ends,
        private readonly AllOrNothingInterface $work,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function save(string $requestId, SliderInterface $slider, string $person): SliderInterface
    {
        // The browser may go; the save comes to its end.
        $stopped = ignore_user_abort(true);
        try {
            $saved = $this->ends->find($requestId) === null ? $this->write($requestId, $slider, $person) : null;

            return $saved ?? $this->sliders->get((int) $this->ends->find($requestId));
        } finally {
            ignore_user_abort($stopped === 1);
        }
    }

    /**
     * @inheritDoc
     */
    public function findSaved(string $requestId): ?int
    {
        return $this->ends->find($requestId);
    }

    /**
     * Write the slider, unless the same request arrived twice and the other one was faster
     *
     * @param string $requestId
     * @param SliderInterface $slider
     * @param string $person
     * @return SliderInterface|null null when it was saved by the other one
     */
    private function write(string $requestId, SliderInterface $slider, string $person): ?SliderInterface
    {
        return $this->work->together(function () use ($requestId, $slider, $person): ?SliderInterface {
            if (!$this->ends->begin($requestId, $this->clock->now()->getTimestamp())) {
                return null;
            }
            $saved = $this->sliders->save($slider, $person);
            $this->ends->end($requestId, $saved->getId());

            return $saved;
        });
    }
}
