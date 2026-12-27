<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentProvider\Api\SourcePoolInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\DisplayTypePoolInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderChecksInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderSourceInterface;
use Hryvinskyi\ContentSliderApi\Api\TypeSettingsInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;

/**
 * Asks every check about one slider, and its source once for all of them
 */
class SliderChecks implements SliderChecksInterface
{
    private const GUEST = 0;

    /**
     * @param DisplayTypePoolInterface $types
     * @param TypeSettingsInterface $settings
     * @param SourcePoolInterface $pool
     * @param SliderSourceInterface $sources
     * @param SubjectFactoryInterface $subjects
     * @param array<string,CheckInterface> $checks
     */
    public function __construct(
        private readonly DisplayTypePoolInterface $types,
        private readonly TypeSettingsInterface $settings,
        private readonly SourcePoolInterface $pool,
        private readonly SliderSourceInterface $sources,
        private readonly SubjectFactoryInterface $subjects,
        private readonly array $checks = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(SliderInterface $slider, int $storeId, string $day, Screen $screen): array
    {
        $isEmpty = $slider->getSourceCode() === SliderInterface::SOURCE_CUSTOM && $slider->getItems() === [];
        if ($isEmpty || !$this->types->has($slider->getTypeCode())) {
            return [];
        }

        $subject = $this->getSubject($slider, $storeId, $day, $screen);
        $results = [];
        foreach ($this->checks as $check) {
            array_push($results, ...$check->check($subject));
        }
        usort($results, static fn (CheckResultInterface $one, CheckResultInterface $other): int
            => ($other->getTone() === CheckTone::Warning) <=> ($one->getTone() === CheckTone::Warning));

        return $results;
    }

    /**
     * Get what the checks look at
     *
     * @param SliderInterface $slider
     * @param int $storeId
     * @param string $day
     * @param Screen $screen
     * @return CheckSubjectInterface
     */
    private function getSubject(
        SliderInterface $slider,
        int $storeId,
        string $day,
        Screen $screen
    ): CheckSubjectInterface {
        $answer = $this->sources->ask($slider, $storeId, self::GUEST, $day, isPreview: true);

        return $this->subjects->subject(
            $slider,
            $storeId,
            $day,
            $screen,
            $this->types->get($slider->getTypeCode()),
            $this->settings->read($slider, $storeId),
            $this->settings->getEngine($slider, $storeId),
            $answer === null ? null : $this->pool->get($slider->getSourceCode()),
            $answer?->getFound(),
            $answer?->getItems() ?? []
        );
    }
}
