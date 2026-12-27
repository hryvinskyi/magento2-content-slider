<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model\Showing;

use Hryvinskyi\ContentSlider\Model\Store\Database;
use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingInterface;
use Hryvinskyi\ContentSliderApi\Api\PlaceStandingsInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * Who counts as everybody that can come to the shop
 */
#[DbIsolation(true)]
class VisitorsOfTheShopTest extends SliderTestCase
{
    public function testEverybodyIsEachCustomerGroupAndThoseWhoAreNotLoggedInInEachStoreViewButTheAdmin(): void
    {
        $everybody = ['stores' => $this->ids('store', 'store_id', 1), 'groups' => $this->ids(
            'customer_group',
            'customer_group_id',
            0
        )];
        $named = $this->save(['name' => 'Named', 'on' => true, 'places' => ['visitors']] + $everybody);
        $this->save(['name' => 'Second', 'on' => true, 'places' => ['visitors']]);
        self::assertSame(['Named shown', 'Second behind'], $this->standings());

        $this->resave($named, ['groups' => array_values(array_diff($everybody['groups'], [0]))]);
        self::assertSame(['Named shown', 'Second shown'], $this->standings());
    }

    /**
     * Get how the sliders of the place stand
     *
     * @return list<string>
     */
    private function standings(): array
    {
        return array_map(
            static fn (StandingInterface $standing): string => $standing->getSlider()->getName() . ' '
                . $standing->getState()->value,
            $this->service(PlaceStandingsInterface::class)->forEverybody('visitors')
        );
    }

    /**
     * Get the ids of a table of the shop
     *
     * @param string $table
     * @param string $column
     * @param int $least
     * @return list<int>
     */
    private function ids(string $table, string $column, int $least): array
    {
        $resource = $this->service(ResourceConnection::class);
        $select = $resource->getConnection()->select()
            ->from($resource->getTableName($table), $column)
            ->where($column . ' >= ?', $least)
            ->order($column);

        return array_map(
            static fn (array $row): int => (int) ($row[$column] ?? 0),
            $this->service(Database::class)->rows($select)
        );
    }
}
