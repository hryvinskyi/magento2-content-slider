<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\Carousel\Api\EngineInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;

/**
 * Whether a slider moves without a visitor, and how it is stopped
 *
 * Nothing is said when it stands still but something in it moves: a video that plays by itself, or a picture that
 * grows slowly.
 */
class AutoplayCheck implements CheckInterface
{
    /**
     * @param CheckResultFactoryInterface $results
     */
    public function __construct(private readonly CheckResultFactoryInterface $results)
    {
    }

    /**
     * @inheritDoc
     */
    public function check(CheckSubjectInterface $subject): array
    {
        if ($this->isOn($subject, SettingCodeInterface::AUTOPLAY)
            && in_array(EngineInterface::FEATURE_AUTOPLAY, $subject->getEngine()->getFeatures(), true)
        ) {
            return [$this->results->result(
                'autoplay',
                CheckTone::Fine,
                (string) __('It can be stopped'),
                (string) __(
                    'A pause button is always there, and it stops under the pointer and for visitors who ask for less'
                    . ' motion.'
                )
            )];
        }

        return $this->hasMovement($subject) ? [] : [$this->results->result(
            'autoplay',
            CheckTone::Fine,
            (string) __('Nothing moves by itself'),
            (string) __('So nothing needs a pause button.')
        )];
    }

    /**
     * Whether something in the slider moves while the slider stands
     *
     * @param CheckSubjectInterface $subject
     * @return bool
     */
    private function hasMovement(CheckSubjectInterface $subject): bool
    {
        foreach ($subject->getOwnItems() as $item) {
            if ($item->isShown() && $item->getVideo()?->playsByItself() === true) {
                return true;
            }
        }

        return $this->isOn($subject, SettingCodeInterface::SLOW_ZOOM);
    }

    /**
     * Whether the type has a switch and it is on
     *
     * @param CheckSubjectInterface $subject
     * @param string $code
     * @return bool
     */
    private function isOn(CheckSubjectInterface $subject, string $code): bool
    {
        return ($subject->getSettings()->getAll()[$code] ?? false) === true;
    }
}
