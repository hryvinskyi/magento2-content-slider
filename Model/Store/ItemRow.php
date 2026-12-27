<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\ContentSlider\Model\Data\SliderItemFactoryInterface;
use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSlider\Model\Document\KeptForm;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldKind;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnValueInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\Shade;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\TextColour;
use Hryvinskyi\UiFormElements\Api\Settings\Position;

/**
 * An item as the row of its table
 *
 * A link, a picture and a video that an item does not have leave their columns without a value.
 */
class ItemRow
{
    public const TITLE = 'title';
    public const TEXT = 'text';
    public const BADGE = 'badge';
    public const BUTTON = 'button';

    /**
     * @param SliderItemFactoryInterface $items
     * @param SliderPartsInterface $parts
     */
    public function __construct(
        private readonly SliderItemFactoryInterface $items,
        private readonly SliderPartsInterface $parts
    ) {
    }

    /**
     * Read an item
     *
     * @param array<string,string> $row
     * @param array<string,array<int,string>> $ownTexts by the field and the store view
     * @return SliderItemInterface
     */
    public function read(array $row, array $ownTexts): SliderItemInterface
    {
        $text = fn (string $field): StoreTextInterface => $this->parts->text(
            $row[$field] ?? '',
            $ownTexts[$field] ?? []
        );

        return $this->items->create(
            (int) ($row['item_id'] ?? 0),
            ($row['is_shown'] ?? '') === '1',
            $text(self::TITLE),
            $text(self::TEXT),
            $text(self::BADGE),
            $text(self::BUTTON),
            isset($row['link_kind']) ? $this->parts->link($row['link_kind'], $row['link_target'] ?? '') : null,
            ($row['opens_new_tab'] ?? '') === '1',
            $this->words($row['tags'] ?? ''),
            !isset($row['picture_path']) ? null : $this->parts->picture(
                $row['picture_path'],
                (int) ($row['picture_x'] ?? 0),
                (int) ($row['picture_y'] ?? 0),
                $row['picture_shows'] ?? '',
                $row['picture_tablet_path'] ?? null,
                $row['picture_phone_path'] ?? null
            ),
            $this->words($row['more_pictures'] ?? ''),
            !isset($row['video_address']) ? null : $this->parts->video(
                $row['video_address'],
                ($row['video_plays_by_itself'] ?? '') === '1',
                $row['video_still_path'] ?? null
            ),
            $this->parts->look(
                Position::tryFrom($row['look_position'] ?? ''),
                TextColour::tryFrom($row['look_text_colour'] ?? ''),
                Shade::tryFrom($row['look_shade'] ?? ''),
                isset($row['look_shade_strength']) ? (int) $row['look_shade_strength'] : null
            ),
            $this->parts->period($row['starts_on'] ?? null, $row['ends_on'] ?? null),
            $this->ownValues($row['own_values'] ?? '')
        );
    }

    /**
     * Write an item, without its id, its slider and its rank
     *
     * @param SliderItemInterface $item
     * @return array<string,int|string|null>
     */
    public function write(SliderItemInterface $item): array
    {
        $link = $item->getLink();
        $picture = $item->getPicture();
        $video = $item->getVideo();
        $look = $item->getLook();

        return [
            'is_shown' => (int) $item->isShown(),
            self::TITLE => $item->getTitle()->getShared(),
            self::TEXT => $item->getText()->getShared(),
            self::BADGE => $item->getBadge()->getShared(),
            self::BUTTON => $item->getButton()->getShared(),
            'link_kind' => $link?->getKind(),
            'link_target' => $link?->getTarget(),
            'opens_new_tab' => (int) $item->opensNewTab(),
            'tags' => json_encode($item->getTags(), KeptForm::JSON),
            'picture_path' => $picture?->getPath(),
            'picture_x' => $picture?->getPointX(),
            'picture_y' => $picture?->getPointY(),
            'picture_shows' => $picture?->getDescription(),
            'picture_tablet_path' => $picture?->getTabletPath(),
            'picture_phone_path' => $picture?->getPhonePath(),
            'more_pictures' => json_encode($item->getMorePictures(), KeptForm::JSON),
            'video_address' => $video?->getAddress(),
            'video_plays_by_itself' => $video === null ? null : (int) $video->playsByItself(),
            'video_still_path' => $video?->getStillPath(),
            'look_position' => $look->getPosition()?->value,
            'look_text_colour' => $look->getTextColour()?->value,
            'look_shade' => $look->getShade()?->value,
            'look_shade_strength' => $look->getShadeStrength(),
            'starts_on' => $item->getPeriod()->getFrom(),
            'ends_on' => $item->getPeriod()->getUntil(),
            'own_values' => json_encode(array_map(static fn (OwnValueInterface $own): array => [
                'key' => $own->getKey(),
                'kind' => $own->getKind()->value,
                'value' => $own->getValue(),
            ], $item->getOwnValues()), KeptForm::JSON),
        ];
    }

    /**
     * Read a list of texts
     *
     * @param string $json
     * @return list<string>
     */
    private function words(string $json): array
    {
        return array_values(array_filter($this->list($json), is_string(...)));
    }

    /**
     * Read the values of the slider's own fields
     *
     * @param string $json
     * @return list<OwnValueInterface>
     */
    private function ownValues(string $json): array
    {
        $values = [];
        foreach ($this->list($json) as $row) {
            $key = is_array($row) ? $row['key'] ?? null : null;
            $kind = is_array($row) ? $row['kind'] ?? null : null;
            if (is_array($row) && is_string($key) && is_string($kind)) {
                $values[] = $this->parts->ownValue($key, OwnFieldKind::from($kind), $row['value'] ?? null);
            }
        }

        return $values;
    }

    /**
     * Read a list that is kept as JSON
     *
     * @param string $json
     * @return array<array-key,mixed>
     */
    private function list(string $json): array
    {
        $list = json_decode($json === '' ? '[]' : $json, true, 512, JSON_THROW_ON_ERROR);

        return is_array($list) ? $list : [];
    }
}
