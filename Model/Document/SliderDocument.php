<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Document;

use Hryvinskyi\ContentSlider\Model\Data\SliderFactoryInterface;
use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOrderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Exception\InvalidDocumentException;
use Hryvinskyi\ContentSliderApi\Api\SliderDocumentInterface;

/**
 * Reads and writes the JSON of a slider
 */
class SliderDocument implements SliderDocumentInterface
{
    private const MEMBERS = [
        'id', 'revision', 'name', 'code', 'on', 'from', 'until', 'stores', 'groups', 'heading', 'label', 'source',
        'sources', 'type', 'types', 'fields', 'items', 'places', 'orders', 'css_class', 'css',
    ];

    /**
     * @param Members $members
     * @param SliderPartsInterface $parts
     * @param SliderFactoryInterface $sliders
     * @param TextForm $texts
     * @param KeptForm $kept
     * @param ItemForm $items
     * @param OwnFieldForm $ownFields
     */
    public function __construct(
        private readonly Members $members,
        private readonly SliderPartsInterface $parts,
        private readonly SliderFactoryInterface $sliders,
        private readonly TextForm $texts,
        private readonly KeptForm $kept,
        private readonly ItemForm $items,
        private readonly OwnFieldForm $ownFields
    ) {
    }

    /**
     * @inheritDoc
     */
    public function read(string $document): SliderInterface
    {
        try {
            $decoded = json_decode($document, false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $fault) {
            $this->members->refuse('', $fault);
        }
        $slider = $this->members->of($decoded, '', self::MEMBERS);
        $fields = $this->ownFields->read($slider['fields'], 'fields');

        return $this->sliders->create(
            $this->members->whole($slider['id'], 'id'),
            $this->members->whole($slider['revision'], 'revision'),
            $this->members->text($slider['name'], 'name'),
            $this->members->text($slider['code'], 'code'),
            $this->members->flag($slider['on'], 'on'),
            $this->parts->period(
                $this->members->optional($slider['from'], 'from', $this->items->readDay(...)),
                $this->members->optional($slider['until'], 'until', $this->items->readDay(...))
            ),
            $this->members->optional($slider['stores'], 'stores', $this->members->ids(...)),
            $this->members->optional($slider['groups'], 'groups', $this->members->ids(...)),
            $this->texts->read($slider['heading'], 'heading'),
            $this->texts->read($slider['label'], 'label'),
            $this->members->code($slider['source'], 'source'),
            $this->kept->readSources($slider['sources'], 'sources'),
            $this->members->code($slider['type'], 'type'),
            $this->kept->readTypes($slider['types'], 'types'),
            $fields,
            $this->members->distinct(
                $slider['items'],
                'items',
                fn (mixed $item, string $path): SliderItemInterface => $this->items->read($item, $path, $fields),
                static fn (SliderItemInterface $item): ?int => $item->getId() === 0 ? null : $item->getId(),
                'id'
            ),
            $this->members->distinct(
                $slider['places'],
                'places',
                $this->members->code(...),
                static fn (string $place): string => $place
            ),
            $this->members->distinct(
                $slider['orders'],
                'orders',
                $this->readOrder(...),
                static fn (PlaceOrderInterface $order): string => $order->getPlace(),
                'place'
            ),
            $this->members->text($slider['css_class'], 'css_class'),
            $this->members->text($slider['css'], 'css')
        );
    }

    /**
     * @inheritDoc
     */
    public function write(SliderInterface $slider): string
    {
        return json_encode([
            'id' => $slider->getId(),
            'revision' => $slider->getRevision(),
            'name' => $slider->getName(),
            'code' => $slider->getCode(),
            'on' => $slider->isOn(),
            'from' => $slider->getPeriod()->getFrom(),
            'until' => $slider->getPeriod()->getUntil(),
            'stores' => $slider->getStoreIds(),
            'groups' => $slider->getCustomerGroupIds(),
            'heading' => $this->texts->write($slider->getHeading()),
            'label' => $this->texts->write($slider->getScreenReaderName()),
            'source' => $slider->getSourceCode(),
            'sources' => array_map($this->kept->writeSource(...), $slider->getSources()),
            'type' => $slider->getTypeCode(),
            'types' => array_map($this->kept->writeType(...), $slider->getTypes()),
            'fields' => $this->ownFields->write($slider->getOwnFields()),
            'items' => array_map($this->items->write(...), $slider->getItems()),
            'places' => $slider->getPlaces(),
            'orders' => array_map(static fn (PlaceOrderInterface $order): array => [
                'place' => $order->getPlace(),
                'seen' => $order->getSeen(),
                'wanted' => $order->getWanted(),
            ], $slider->getPlaceOrders()),
            'css_class' => $slider->getCssClass(),
            'css' => $slider->getCss(),
        ], KeptForm::JSON);
    }

    /**
     * Read the order of a place
     *
     * @param mixed $value
     * @param string $path
     * @return PlaceOrderInterface
     * @throws InvalidDocumentException
     */
    private function readOrder(mixed $value, string $path): PlaceOrderInterface
    {
        $order = $this->members->of($value, $path, ['place', 'seen', 'wanted']);
        $whole = $this->members->whole(...);

        return $this->parts->placeOrder(
            $this->members->code($order['place'], $this->members->path($path, 'place')),
            $this->members->list($order['seen'], $this->members->path($path, 'seen'), $whole),
            $this->members->list($order['wanted'], $this->members->path($path, 'wanted'), $whole)
        );
    }
}
