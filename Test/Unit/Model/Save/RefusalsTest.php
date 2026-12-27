<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Save;

use Hryvinskyi\ContentSlider\Model\Save\Refusals;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\PlainAnswers;
use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderRefusedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The one sentence over a refused save
 */
class RefusalsTest extends TestCase
{
    /**
     * @param list<array{string,int|null}> $problems the code and the item of each
     * @param string $said
     * @return void
     */
    #[DataProvider('refusals')]
    public function testTheSentenceCountsWhatIsWrong(array $problems, string $said): void
    {
        $answers = new PlainAnswers();
        try {
            (new Refusals())->of(array_map(
                static fn (array $problem): ProblemInterface => $answers->problem($problem[0], 'x', 'y', $problem[1]),
                $problems
            ));
        } catch (SliderRefusedException $refusal) {
            self::assertSame(
                sprintf('Not saved: %s. Nothing has changed on the storefront.', $said),
                $refusal->getMessage()
            );
        }
    }

    /**
     * @return array<string,array{list<array{string,int|null}>,string}>
     */
    public static function refusals(): array
    {
        $title = ProblemInterface::TITLE_MISSING;
        $link = ProblemInterface::LINK_MISSING;

        return [
            'both of one item' => [[[$title, 2], [$link, 2]], 'one item needs a title and a link'],
            'the title of one item' => [[[$title, 2]], 'one item needs a title'],
            'the link of one item' => [[[$link, 2]], 'one item needs a link'],
            'items, each counted once' => [[[$title, 1], [$link, 1], [$link, 3]], '2 items need a title or a link'],
            'items stand before other fields' => [[['other', null], [$link, 3]], 'one item needs a link'],
            'another field' => [[['other', 1]], 'one field needs a correction'],
            'other fields' => [[['other', 1], ['other', null]], '2 fields need a correction'],
        ];
    }
}
