<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model;

use Hryvinskyi\ContentSlider\Model\Save\PastSaves;
use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSliderApi\Api\Exception\SaveRunningException;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderRefusedException;
use Hryvinskyi\ContentSliderApi\Api\SliderActionsInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderDocumentInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderListInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderSavesInterface;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\ResourceConnection\ConnectionFactory;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * A save under the id of its request, as the database keeps it
 */
#[DbIsolation(false)]
class SaveByRequestTest extends SliderTestCase
{
    private const REQUEST = '0f8c1a52-7b1e-4d0a-9c1c-2f1f6f1f0a11';

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        foreach ($this->service(SliderListInterface::class)->getAll() as $slider) {
            $this->service(SliderActionsInterface::class)->delete($slider->getId(), 'Olena');
        }
        $resource = $this->service(ResourceConnection::class);
        $resource->getConnection()->delete($this->table());
    }

    public function testASaveThatArrivesTwiceIsDoneOnce(): void
    {
        $saves = $this->service(SliderSavesInterface::class);
        $opened = $this->save();

        $first = $saves->save(self::REQUEST, $opened, 'Olena');
        $second = $saves->save(self::REQUEST, $opened, 'Olena');

        self::assertGreaterThan($opened->getRevision(), $first->getRevision());
        self::assertSame($first->getRevision(), $second->getRevision());
        self::assertSame($opened->getId(), $saves->findSaved(self::REQUEST));
    }

    public function testARefusedSaveLeavesItsIdFree(): void
    {
        $saves = $this->service(SliderSavesInterface::class);
        $opened = $this->save();
        $this->save(['name' => 'Taken']);

        try {
            $saves->save(
                self::REQUEST,
                $this->service(SliderDocumentInterface::class)->read(Documents::slider(['name' => 'Taken'])),
                'Olena'
            );
            self::fail('A second slider with the same name was saved.');
        } catch (SliderRefusedException) {
            self::assertNull($saves->findSaved(self::REQUEST));
        }

        $saves->save(self::REQUEST, $opened, 'Olena');
        self::assertSame($opened->getId(), $saves->findSaved(self::REQUEST));
    }

    public function testNobodyIsToldTheEndOfASaveThatIsAtWork(): void
    {
        $saves = $this->service(SliderSavesInterface::class);
        $other = $this->otherConnection();
        $other->beginTransaction();
        $other->insert($this->table(), ['request_id' => self::REQUEST, 'moment' => time()]);

        try {
            $saves->findSaved(self::REQUEST);
            self::fail('A save that has not ended was told as one that has.');
        } catch (SaveRunningException) {
            $other->rollBack();
        }

        self::assertNull($saves->findSaved(self::REQUEST));
    }

    public function testAnIdIsForgottenADayAfterItsSave(): void
    {
        $connection = $this->service(ResourceConnection::class)->getConnection();
        foreach (['yesterday' => 25, 'today' => 23] as $request => $hours) {
            $connection->insert(
                $this->table(),
                ['request_id' => $request, 'slider_id' => 7, 'moment' => time() - $hours * 3600]
            );
        }

        $this->service(PastSaves::class)->run();

        $saves = $this->service(SliderSavesInterface::class);
        self::assertSame([null, 7], [$saves->findSaved('yesterday'), $saves->findSaved('today')]);
    }

    /**
     * Open a second connection to the shop, as another request has
     *
     * @return AdapterInterface
     */
    private function otherConnection(): AdapterInterface
    {
        $settings = $this->service(DeploymentConfig::class)->get('db/connection/default');
        self::assertIsArray($settings);

        return $this->service(ConnectionFactory::class)->create($settings);
    }

    /**
     * Get the name of the table the ids are kept in
     *
     * @return string
     */
    private function table(): string
    {
        return $this->service(ResourceConnection::class)->getTableName('hryvinskyi_content_slider_save');
    }
}
