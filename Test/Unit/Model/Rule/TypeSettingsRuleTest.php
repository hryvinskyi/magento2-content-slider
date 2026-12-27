<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Rule;

use Hryvinskyi\ContentSlider\Model\Rule\TypeSettingsRule;
use Hryvinskyi\ContentSlider\Test\Unit\Double\ShopTypes;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\PlainAnswers;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The settings a slider may be saved with
 */
class TypeSettingsRuleTest extends TestCase
{
    /**
     * @param string $type
     * @param array<string,mixed> $kept
     * @param list<string> $problems
     * @return void
     */
    #[DataProvider('settings')]
    public function testTheChosenTypeTakesItsSettings(string $type, array $kept, array $problems): void
    {
        $shop = new ShopTypes();
        $rule = new TypeSettingsRule(new PlainAnswers(), $shop->pool, $shop->settings);
        $slider = (new Workshop())->slider(['type' => $type, 'types' => [['code' => $type, 'settings' => $kept]]]);

        self::assertSame($problems, array_map(
            static fn (ProblemInterface $problem): string => $problem->getField() . ': ' . $problem->getSentence(),
            $rule->check($slider, null)
        ));
    }

    /**
     * @return array<string,array{string,array<string,mixed>,list<string>}>
     */
    public static function settings(): array
    {
        $order = static fn (int $tablet): array => [
            'types.slider.desktop_from: Desktop has to start after tablet, which starts at ' . $tablet . '.',
        ];

        return [
            'a value there is no option for' => [
                'slider',
                ['gap' => 'huge'],
                ['types.slider.gap: “Space between” cannot take this value.'],
            ],
            'half an item in a set' => [
                'slideset',
                ['columns' => ['desktop' => 2.5, 'tablet' => 2, 'phone' => 1]],
                ['types.slideset.columns: “Items in view” takes whole numbers only.'],
            ],
            'a type that is not installed' => ['gone', ['gap' => 'huge'], []],
            'an engine that is not installed any more' => ['slider', ['engine' => 'gone'], []],
            'a desktop that starts with the tablet' => [
                'slider',
                ['screens' => 'own', 'tablet_from' => 900, 'desktop_from' => 900],
                $order(900),
            ],
            'a desktop one pixel later' => [
                'slider',
                ['screens' => 'own', 'tablet_from' => 900, 'desktop_from' => 901],
                [],
            ],
            'widths that are not used' => ['slider', ['tablet_from' => 900, 'desktop_from' => 800], []],
        ];
    }
}
