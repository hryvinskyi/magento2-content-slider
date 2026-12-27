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
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLookInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLookInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemVideoInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemVideoInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSettingsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSettingsInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSourceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSourceInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldKind;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnValueInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnValueInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOrderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOrderInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\Shade;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\TextColour;
use Hryvinskyi\UiFormElements\Api\Settings\Position;

/**
 * Creates the values of a slider through the factories Magento generates
 */
class SliderPartsAdapter implements SliderPartsInterface
{
    /**
     * @param StoreTextInterfaceFactory $texts
     * @param PeriodInterfaceFactory $periods
     * @param KeptSettingsInterfaceFactory $settings
     * @param KeptSourceInterfaceFactory $sources
     * @param OwnFieldInterfaceFactory $ownFields
     * @param OwnValueInterfaceFactory $ownValues
     * @param ItemLinkInterfaceFactory $links
     * @param ItemPictureInterfaceFactory $pictures
     * @param ItemVideoInterfaceFactory $videos
     * @param ItemLookInterfaceFactory $looks
     * @param PlaceOrderInterfaceFactory $placeOrders
     * @param ChangeInterfaceFactory $changes
     */
    public function __construct(
        private readonly StoreTextInterfaceFactory $texts,
        private readonly PeriodInterfaceFactory $periods,
        private readonly KeptSettingsInterfaceFactory $settings,
        private readonly KeptSourceInterfaceFactory $sources,
        private readonly OwnFieldInterfaceFactory $ownFields,
        private readonly OwnValueInterfaceFactory $ownValues,
        private readonly ItemLinkInterfaceFactory $links,
        private readonly ItemPictureInterfaceFactory $pictures,
        private readonly ItemVideoInterfaceFactory $videos,
        private readonly ItemLookInterfaceFactory $looks,
        private readonly PlaceOrderInterfaceFactory $placeOrders,
        private readonly ChangeInterfaceFactory $changes
    ) {
    }

    /**
     * @inheritDoc
     */
    public function text(string $shared, array $own = []): StoreTextInterface
    {
        return $this->texts->create(['shared' => $shared, 'own' => $own]);
    }

    /**
     * @inheritDoc
     */
    public function period(?string $from, ?string $until): PeriodInterface
    {
        return $this->periods->create(['from' => $from, 'until' => $until]);
    }

    /**
     * @inheritDoc
     */
    public function settings(string $code, string $json): KeptSettingsInterface
    {
        return $this->settings->create(['code' => $code, 'json' => $json]);
    }

    /**
     * @inheritDoc
     */
    public function source(string $code, string $json, ?FieldMappingInterface $mapping): KeptSourceInterface
    {
        return $this->sources->create(['code' => $code, 'json' => $json, 'mapping' => $mapping]);
    }

    /**
     * @inheritDoc
     */
    public function ownField(string $key, string $name, OwnFieldKind $kind): OwnFieldInterface
    {
        return $this->ownFields->create(['key' => $key, 'name' => $name, 'kind' => $kind]);
    }

    /**
     * @inheritDoc
     */
    public function ownValue(string $key, OwnFieldKind $kind, mixed $value): OwnValueInterface
    {
        return $this->ownValues->create(['key' => $key, 'kind' => $kind, 'value' => $value]);
    }

    /**
     * @inheritDoc
     */
    public function link(string $kind, string $target): ItemLinkInterface
    {
        return $this->links->create(['kind' => $kind, 'target' => $target]);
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
        return $this->pictures->create([
            'path' => $path,
            'pointX' => $pointX,
            'pointY' => $pointY,
            'description' => $description,
            'tabletPath' => $tabletPath,
            'phonePath' => $phonePath,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function video(string $address, bool $playsByItself, ?string $stillPath): ItemVideoInterface
    {
        return $this->videos->create([
            'address' => $address,
            'playsByItself' => $playsByItself,
            'stillPath' => $stillPath,
        ]);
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
        return $this->looks->create([
            'position' => $position,
            'textColour' => $textColour,
            'shade' => $shade,
            'shadeStrength' => $shadeStrength,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function placeOrder(string $place, array $seen, array $wanted): PlaceOrderInterface
    {
        return $this->placeOrders->create(['place' => $place, 'seen' => $seen, 'wanted' => $wanted]);
    }

    /**
     * @inheritDoc
     */
    public function change(string $person, \DateTimeImmutable $moment): ChangeInterface
    {
        return $this->changes->create(['person' => $person, 'moment' => $moment]);
    }
}
