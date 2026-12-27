<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\HoldsMarkupInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLookInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemVideoInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\NamesFilesInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnValueInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;

/**
 * An item with what it says, shows and leads to
 */
class SliderItem implements SliderItemInterface
{
    /**
     * @param int $id
     * @param bool $isShown
     * @param StoreTextInterface $title
     * @param StoreTextInterface $text
     * @param StoreTextInterface $badge
     * @param StoreTextInterface $button
     * @param bool $opensNewTab
     * @param list<string> $tags
     * @param list<string> $morePictures
     * @param ItemLookInterface $look
     * @param PeriodInterface $period
     * @param list<OwnValueInterface> $ownValues
     * @param ItemLinkInterface|null $link
     * @param ItemPictureInterface|null $picture
     * @param ItemVideoInterface|null $video
     */
    public function __construct(
        private int $id,
        private readonly bool $isShown,
        private readonly StoreTextInterface $title,
        private StoreTextInterface $text,
        private readonly StoreTextInterface $badge,
        private readonly StoreTextInterface $button,
        private readonly bool $opensNewTab,
        private readonly array $tags,
        private array $morePictures,
        private readonly ItemLookInterface $look,
        private readonly PeriodInterface $period,
        private array $ownValues,
        private readonly ?ItemLinkInterface $link = null,
        private ?ItemPictureInterface $picture = null,
        private ?ItemVideoInterface $video = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @inheritDoc
     */
    public function isShown(): bool
    {
        return $this->isShown;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): StoreTextInterface
    {
        return $this->title;
    }

    /**
     * @inheritDoc
     */
    public function getText(): StoreTextInterface
    {
        return $this->text;
    }

    /**
     * @inheritDoc
     */
    public function getBadge(): StoreTextInterface
    {
        return $this->badge;
    }

    /**
     * @inheritDoc
     */
    public function getButton(): StoreTextInterface
    {
        return $this->button;
    }

    /**
     * @inheritDoc
     */
    public function getLink(): ?ItemLinkInterface
    {
        return $this->link;
    }

    /**
     * @inheritDoc
     */
    public function opensNewTab(): bool
    {
        return $this->opensNewTab;
    }

    /**
     * @inheritDoc
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * @inheritDoc
     */
    public function getPicture(): ?ItemPictureInterface
    {
        return $this->picture;
    }

    /**
     * @inheritDoc
     */
    public function getMorePictures(): array
    {
        return $this->morePictures;
    }

    /**
     * @inheritDoc
     */
    public function getVideo(): ?ItemVideoInterface
    {
        return $this->video;
    }

    /**
     * @inheritDoc
     */
    public function getLook(): ItemLookInterface
    {
        return $this->look;
    }

    /**
     * @inheritDoc
     */
    public function getPeriod(): PeriodInterface
    {
        return $this->period;
    }

    /**
     * @inheritDoc
     */
    public function getOwnValues(): array
    {
        return $this->ownValues;
    }

    /**
     * @inheritDoc
     */
    public function getFiles(): array
    {
        $ofValues = array_map(static fn (NamesFilesInterface $value): array => $value->getFiles(), $this->ownValues);
        $files = array_merge(
            $this->picture?->getFiles() ?? [],
            $this->morePictures,
            $this->video?->getFiles() ?? [],
            ...$ofValues
        );

        return array_values(array_unique($files));
    }

    /**
     * @inheritDoc
     */
    public function withAddresses(array $addresses): static
    {
        $moved = clone $this;
        $moved->picture = $this->picture?->withAddresses($addresses);
        $moved->morePictures = array_map(
            static fn (string $path): string => $addresses[$path] ?? $path,
            $this->morePictures
        );
        $moved->video = $this->video?->withAddresses($addresses);
        $moved->ownValues = array_map(
            static fn (OwnValueInterface $value): OwnValueInterface => $value->withAddresses($addresses),
            $this->ownValues
        );

        return $moved;
    }

    /**
     * @inheritDoc
     */
    public function getMarkupTexts(): array
    {
        $ofValues = array_map(
            static fn (HoldsMarkupInterface $value): array => $value->getMarkupTexts(),
            $this->ownValues
        );

        return array_values(array_filter(
            array_merge([$this->text->getShared()], $this->text->getOwn(), ...$ofValues),
            static fn (string $text): bool => $text !== ''
        ));
    }

    /**
     * @inheritDoc
     */
    public function withMarkupTexts(\Closure $change): static
    {
        $changed = clone $this;
        $changed->text = $this->text->map(static fn (string $text): string => $text === '' ? '' : $change($text));
        $changed->ownValues = array_map(
            static fn (OwnValueInterface $value): OwnValueInterface => $value->withMarkupTexts($change),
            $this->ownValues
        );

        return $changed;
    }

    /**
     * @inheritDoc
     */
    public function copy(): SliderItemInterface
    {
        $copy = clone $this;
        $copy->id = 0;

        return $copy;
    }
}
