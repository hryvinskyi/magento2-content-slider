<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Data;

use Hryvinskyi\ContentSlider\Model\Data\StoreText;
use PHPUnit\Framework\TestCase;

/**
 * Which text a store view shows
 */
class StoreTextTest extends TestCase
{
    public function testAStoreViewFollowsTheSharedTextUnlessItHasOneOfItsOwnBeItEmpty(): void
    {
        $own = [2 => 'Udsalg', 4 => ''];

        self::assertSame(['Sale', 'Udsalg', ''], $this->shown(new StoreText('Sale', $own)));
        self::assertSame(['Winter sale', 'Udsalg', ''], $this->shown(new StoreText('Winter sale', $own)));
    }

    /**
     * Get what three store views show
     *
     * @param StoreText $text
     * @return list<string>
     */
    private function shown(StoreText $text): array
    {
        return array_map($text->forStore(...), [1, 2, 4]);
    }
}
