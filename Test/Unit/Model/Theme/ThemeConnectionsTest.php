<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Theme;

use Hryvinskyi\ContentSlider\Model\Theme\ThemeConnections;
use Hryvinskyi\ContentSliderApi\Api\Theme\ThemeConnectionInterface;
use PHPUnit\Framework\TestCase;

/**
 * What the shop says of the way sliders work in the theme of a store view
 */
class ThemeConnectionsTest extends TestCase
{
    public function testAStoreViewIsToldTheFirstConnectionThatFitsItsTheme(): void
    {
        $connections = new ThemeConnections([
            'narrow' => $this->connection('a theme of its own kind', [2]),
            'wide' => $this->connection('a theme of the usual kind', [1, 2]),
        ]);

        self::assertSame(
            ['a theme of the usual kind', 'a theme of its own kind', null],
            array_map($connections->describe(...), [1, 2, 3])
        );
    }

    public function testAnEntryThatIsNoConnectionIsRefusedByItsName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"broken"');

        new ThemeConnections(['good' => $this->connection('a theme', [1]), 'broken' => new \stdClass()]);
    }

    /**
     * Get a connection
     *
     * @param string $description
     * @param list<int> $stores the store views whose theme it fits
     * @return ThemeConnectionInterface
     */
    private function connection(string $description, array $stores): ThemeConnectionInterface
    {
        $connection = $this->createStub(ThemeConnectionInterface::class);
        $connection->method('getDescription')->willReturn($description);
        $connection->method('fits')->willReturnCallback(
            static fn (int $store): bool => in_array($store, $stores, true)
        );

        return $connection;
    }
}
