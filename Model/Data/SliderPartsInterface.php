<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentProvider\Api\FieldMappingInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLookInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemVideoInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSettingsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSourceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldKind;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnValueInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOrderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\Shade;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\TextColour;
use Hryvinskyi\UiFormElements\Api\Settings\Position;

/**
 * Creates the values a slider and its items are made of
 *
 * A value that cannot be one, such as a day that is no day, throws an \InvalidArgumentException.
 */
interface SliderPartsInterface
{
    /**
     * Create a text
     *
     * @param string $shared
     * @param array<int,string> $own by the id of the store view
     * @return StoreTextInterface
     */
    public function text(string $shared, array $own = []): StoreTextInterface;

    /**
     * Create a period
     *
     * @param string|null $from `Y-m-d`
     * @param string|null $until `Y-m-d`
     * @return PeriodInterface
     */
    public function period(?string $from, ?string $until): PeriodInterface;

    /**
     * Create the settings kept for a type
     *
     * @param string $code
     * @param string $json a JSON object
     * @return KeptSettingsInterface
     */
    public function settings(string $code, string $json): KeptSettingsInterface;

    /**
     * Create what is kept for a source
     *
     * @param string $code
     * @param string $json a JSON object
     * @param FieldMappingInterface|null $mapping
     * @return KeptSourceInterface
     */
    public function source(string $code, string $json, ?FieldMappingInterface $mapping): KeptSourceInterface;

    /**
     * Create a field of the slider's own
     *
     * @param string $key
     * @param string $name
     * @param OwnFieldKind $kind
     * @return OwnFieldInterface
     */
    public function ownField(string $key, string $name, OwnFieldKind $kind): OwnFieldInterface;

    /**
     * Create the value of such a field
     *
     * @param string $key
     * @param OwnFieldKind $kind
     * @param mixed $value of the form the kind has
     * @return OwnValueInterface
     */
    public function ownValue(string $key, OwnFieldKind $kind, mixed $value): OwnValueInterface;

    /**
     * Create a link
     *
     * @param string $kind
     * @param string $target
     * @return ItemLinkInterface
     */
    public function link(string $kind, string $target): ItemLinkInterface;

    /**
     * Create a picture
     *
     * @param string $path
     * @param int $pointX
     * @param int $pointY
     * @param string $description
     * @param string|null $tabletPath
     * @param string|null $phonePath
     * @return ItemPictureInterface
     */
    public function picture(
        string $path,
        int $pointX,
        int $pointY,
        string $description,
        ?string $tabletPath,
        ?string $phonePath
    ): ItemPictureInterface;

    /**
     * Create a video
     *
     * @param string $address
     * @param bool $playsByItself
     * @param string|null $stillPath
     * @return ItemVideoInterface
     */
    public function video(string $address, bool $playsByItself, ?string $stillPath): ItemVideoInterface;

    /**
     * Create a look
     *
     * @param Position|null $position
     * @param TextColour|null $textColour
     * @param Shade|null $shade
     * @param int|null $shadeStrength
     * @return ItemLookInterface
     */
    public function look(
        ?Position $position,
        ?TextColour $textColour,
        ?Shade $shade,
        ?int $shadeStrength
    ): ItemLookInterface;

    /**
     * Create the order of a place
     *
     * @param string $place
     * @param list<int> $seen
     * @param list<int> $wanted
     * @return PlaceOrderInterface
     */
    public function placeOrder(string $place, array $seen, array $wanted): PlaceOrderInterface;

    /**
     * Create a change
     *
     * @param string $person
     * @param \DateTimeImmutable $moment
     * @return ChangeInterface
     */
    public function change(string $person, \DateTimeImmutable $moment): ChangeInterface;
}
