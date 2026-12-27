<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Showing;

use Hryvinskyi\ContentSliderApi\Api\Data\ChoiceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ChoiceInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingState;

/**
 * Creates the answers through the factories Magento generates
 */
class ShowingFactoryAdapter implements ShowingFactoryInterface
{
    /**
     * @param ChoiceInterfaceFactory $choices
     * @param StandingInterfaceFactory $standings
     */
    public function __construct(
        private readonly ChoiceInterfaceFactory $choices,
        private readonly StandingInterfaceFactory $standings
    ) {
    }

    /**
     * @inheritDoc
     */
    public function choice(string $day, ?SliderInterface $slider, ?int $nextChange): ChoiceInterface
    {
        return $this->choices->create(['day' => $day, 'slider' => $slider, 'nextChange' => $nextChange]);
    }

    /**
     * @inheritDoc
     */
    public function standing(
        SliderInterface $slider,
        StandingState $state,
        ?string $day,
        bool $takesPlace
    ): StandingInterface {
        return $this->standings->create([
            'slider' => $slider,
            'state' => $state,
            'takesPlace' => $takesPlace,
            'day' => $day,
        ]);
    }
}
