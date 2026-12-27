<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration;

use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderChangedException;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderRefusedException;
use Hryvinskyi\ContentSliderApi\Api\SliderDocumentInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Phrase;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * What the tests of kept sliders share: services of the shop, and sliders written as documents
 */
abstract class SliderTestCase extends TestCase
{
    /**
     * Get a service of the shop
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    protected function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);

        return $service instanceof $type ? $service : throw new \LogicException(sprintf('There is no %s.', $type));
    }

    /**
     * Save a new slider
     *
     * @param array<string,mixed> $said what differs from an empty slider with a name
     * @param string $person
     * @return SliderInterface as the shop has it
     * @throws SliderRefusedException when a rule refuses it; its message names every problem and the field it is in
     */
    protected function save(array $said = [], string $person = 'Olena'): SliderInterface
    {
        $slider = $this->service(SliderDocumentInterface::class)->read(Documents::slider($said));

        try {
            return $this->service(SliderRepositoryInterface::class)->save($slider, $person);
        } catch (SliderRefusedException $refusal) {
            $lines = array_map(static fn (ProblemInterface $problem): string => sprintf(
                '%s in "%s": %s',
                $problem->getCode(),
                ltrim($problem->getItemNumber() . ' ' . $problem->getField()),
                $problem->getSentence()
            ), $refusal->getProblems());

            throw new SliderRefusedException(new Phrase(implode("\n", $lines)), $refusal->getProblems());
        }
    }

    /**
     * Save a slider that was opened before, with some of it changed
     *
     * @param SliderInterface $opened
     * @param array<string,mixed> $changes
     * @param string $person
     * @return SliderInterface as the shop has it
     */
    protected function resave(SliderInterface $opened, array $changes, string $person = 'Olena'): SliderInterface
    {
        $documents = $this->service(SliderDocumentInterface::class);
        $said = json_encode(array_replace($this->said($opened), $changes), JSON_THROW_ON_ERROR);

        return $this->service(SliderRepositoryInterface::class)->save($documents->read($said), $person);
    }

    /**
     * Save a slider that was opened before, and get the refusal
     *
     * @param SliderInterface $opened
     * @param array<string,mixed> $changes
     * @return SliderChangedException
     */
    protected function refusal(SliderInterface $opened, array $changes): SliderChangedException
    {
        try {
            $this->resave($opened, $changes, 'Petro');
        } catch (SliderChangedException $refusal) {
            return $refusal;
        }
        self::fail('The slider was saved over the change of somebody else.');
    }

    /**
     * Get what the document of a slider says
     *
     * @param SliderInterface $slider
     * @return array<string,mixed> an object inside it is an object
     */
    protected function said(SliderInterface $slider): array
    {
        $document = json_decode(
            $this->service(SliderDocumentInterface::class)->write($slider),
            false,
            512,
            JSON_THROW_ON_ERROR
        );
        $said = [];
        foreach ($document instanceof \stdClass ? get_object_vars($document) : [] as $member => $value) {
            $said[(string) $member] = $value;
        }

        return $said;
    }

    /**
     * Get the slider as the shop has it now
     *
     * @param SliderInterface $slider
     * @return SliderInterface
     */
    protected function stored(SliderInterface $slider): SliderInterface
    {
        return $this->service(SliderRepositoryInterface::class)->get($slider->getId());
    }

    /**
     * Add a store view to the shop
     *
     * It is a row: what makes a store view adds tables too, which ends the transaction that keeps a test apart.
     *
     * @return int its id
     */
    protected function secondStoreView(): int
    {
        $resource = $this->service(ResourceConnection::class);
        $connection = $resource->getConnection();
        $connection->insert($resource->getTableName('store'), [
            'code' => 'second_view',
            'website_id' => 1,
            'group_id' => 1,
            'name' => 'Second View',
            'sort_order' => 0,
            'is_active' => 1,
        ]);
        $id = $connection->fetchOne(
            $connection->select()->from($resource->getTableName('store'), 'store_id')->where('code = ?', 'second_view')
        );

        return is_numeric($id) ? (int) $id : throw new \LogicException('The store view was not added.');
    }
}
