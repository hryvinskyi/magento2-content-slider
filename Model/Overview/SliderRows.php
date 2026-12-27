<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentSlider\Model\Showing\Fit;
use Hryvinskyi\ContentSlider\Model\Showing\StoreDays;
use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlacedInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderRowInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingState;
use Hryvinskyi\ContentSliderApi\Api\SliderRowsInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderUsesInterface;

/**
 * Puts the rows of the list together
 */
class SliderRows implements SliderRowsInterface
{
    private const DEFAULT_SCOPE = 0;

    /**
     * @param SliderStoreInterface $sliders
     * @param PlacedSliders $places
     * @param Fit $fit
     * @param OwnItemsContent $ownItems
     * @param SourceContent $source
     * @param SliderUsesInterface $uses
     * @param StoreDays $days
     * @param OverviewFactoryInterface $answers
     */
    public function __construct(
        private readonly SliderStoreInterface $sliders,
        private readonly PlacedSliders $places,
        private readonly Fit $fit,
        private readonly OwnItemsContent $ownItems,
        private readonly SourceContent $source,
        private readonly SliderUsesInterface $uses,
        private readonly StoreDays $days,
        private readonly OverviewFactoryInterface $answers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAll(?string $day = null): array
    {
        $day ??= $this->days->today(self::DEFAULT_SCOPE);
        $sliders = $this->sliders->getAll();
        $places = $this->places->ofAll($sliders);
        $pages = $this->uses->getAll();

        return array_map(fn (SliderInterface $slider): SliderRowInterface => $this->row(
            $slider,
            $day,
            $places[$slider->getId()] ?? [],
            $pages[$slider->getCode()] ?? []
        ), $sliders);
    }

    /**
     * Get the row of a slider
     *
     * @param SliderInterface $slider
     * @param string $day
     * @param list<PlacedInterface> $places
     * @param list<PageUseInterface> $pages
     * @return SliderRowInterface
     */
    private function row(SliderInterface $slider, string $day, array $places, array $pages): SliderRowInterface
    {
        $reason = $this->fit->reason($slider, $day);
        $content = $slider->getSourceCode() === SliderInterface::SOURCE_CUSTOM
            ? $this->ownItems->of($slider, $day)
            : $this->source->of($slider, $day);

        return $this->answers->row(
            $slider,
            $reason ?? StandingState::Shown,
            $this->fit->dayOf($slider, $reason),
            $content['pictures'],
            $content['count'],
            $content['waiting'],
            $places,
            $pages
        );
    }
}
