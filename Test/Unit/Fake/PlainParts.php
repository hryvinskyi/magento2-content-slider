<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Fake;

use Hryvinskyi\ContentProvider\Api\FieldMappingInterface;
use Hryvinskyi\ContentSlider\Model\Data\Change;
use Hryvinskyi\ContentSlider\Model\Data\ItemLink;
use Hryvinskyi\ContentSlider\Model\Data\ItemLook;
use Hryvinskyi\ContentSlider\Model\Data\ItemPicture;
use Hryvinskyi\ContentSlider\Model\Data\ItemVideo;
use Hryvinskyi\ContentSlider\Model\Data\KeptSettings;
use Hryvinskyi\ContentSlider\Model\Data\KeptSource;
use Hryvinskyi\ContentSlider\Model\Data\OwnField;
use Hryvinskyi\ContentSlider\Model\Data\OwnValue;
use Hryvinskyi\ContentSlider\Model\Data\Period;
use Hryvinskyi\ContentSlider\Model\Data\PlaceOrder;
use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSlider\Model\Data\StoreText;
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
 * Creates the values of a slider without the container
 */
class PlainParts implements SliderPartsInterface
{
    /**
     * @inheritDoc
     */
    public function text(string $shared, array $own = []): StoreTextInterface
    {
        return new StoreText($shared, $own);
    }

    /**
     * @inheritDoc
     */
    public function period(?string $from, ?string $until): PeriodInterface
    {
        return new Period($from, $until);
    }

    /**
     * @inheritDoc
     */
    public function settings(string $code, string $json): KeptSettingsInterface
    {
        return new KeptSettings($code, $json);
    }

    /**
     * @inheritDoc
     */
    public function source(string $code, string $json, ?FieldMappingInterface $mapping): KeptSourceInterface
    {
        return new KeptSource($code, $json, $mapping);
    }

    /**
     * @inheritDoc
     */
    public function ownField(string $key, string $name, OwnFieldKind $kind): OwnFieldInterface
    {
        return new OwnField($key, $name, $kind);
    }

    /**
     * @inheritDoc
     */
    public function ownValue(string $key, OwnFieldKind $kind, mixed $value): OwnValueInterface
    {
        return new OwnValue($key, $kind, $value);
    }

    /**
     * @inheritDoc
     */
    public function link(string $kind, string $target): ItemLinkInterface
    {
        return new ItemLink($kind, $target);
    }

    /**
     * @inheritDoc
     */
    public function picture(
        string $path,
        int $pointX,
        int $pointY,
        string $description,
        ?string $tabletPath,
        ?string $phonePath
    ): ItemPictureInterface {
        return new ItemPicture($path, $pointX, $pointY, $description, $tabletPath, $phonePath);
    }

    /**
     * @inheritDoc
     */
    public function video(string $address, bool $playsByItself, ?string $stillPath): ItemVideoInterface
    {
        return new ItemVideo($address, $playsByItself, $stillPath);
    }

    /**
     * @inheritDoc
     */
    public function look(
        ?Position $position,
        ?TextColour $textColour,
        ?Shade $shade,
        ?int $shadeStrength
    ): ItemLookInterface {
        return new ItemLook($position, $textColour, $shade, $shadeStrength);
    }

    /**
     * @inheritDoc
     */
    public function placeOrder(string $place, array $seen, array $wanted): PlaceOrderInterface
    {
        return new PlaceOrder($place, $seen, $wanted);
    }

    /**
     * @inheritDoc
     */
    public function change(string $person, \DateTimeImmutable $moment): ChangeInterface
    {
        return new Change($person, $moment);
    }
}
