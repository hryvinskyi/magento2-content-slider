<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Document;

use Hryvinskyi\ContentSlider\Model\Data\SliderItemFactoryInterface;
use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLookInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemVideoInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldKind;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnValueInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\Shade;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\TextColour;
use Hryvinskyi\ContentSliderApi\Api\Exception\InvalidDocumentException;
use Hryvinskyi\UiFormElements\Api\Settings\Position;

/**
 * The form of one item
 */
class ItemForm
{
    private const PLAYS_BY_ITSELF = ['itself' => true, 'press' => false];
    private const MEMBERS = [
        'id', 'shown', 'title', 'text', 'badge', 'button', 'link', 'new_tab', 'tags', 'picture', 'pictures', 'video',
        'look', 'from', 'until', 'values',
    ];

    /**
     * @param Members $members
     * @param SliderPartsInterface $parts
     * @param SliderItemFactoryInterface $items
     * @param TextForm $texts
     */
    public function __construct(
        private readonly Members $members,
        private readonly SliderPartsInterface $parts,
        private readonly SliderItemFactoryInterface $items,
        private readonly TextForm $texts
    ) {
    }

    /**
     * Read an item
     *
     * @param mixed $value
     * @param string $path
     * @param list<OwnFieldInterface> $fields those the slider has
     * @return SliderItemInterface
     * @throws InvalidDocumentException
     */
    public function read(mixed $value, string $path, array $fields): SliderItemInterface
    {
        $item = $this->members->of($value, $path, self::MEMBERS);
        $at = fn (string $name): string => $this->members->path($path, $name);
        $kinds = [];
        foreach ($fields as $field) {
            $kinds[$field->getKey()] ??= $field->getKind();
        }

        return $this->items->create(
            $this->members->whole($item['id'], $at('id')),
            $this->members->flag($item['shown'], $at('shown')),
            $this->texts->read($item['title'], $at('title')),
            $this->texts->read($item['text'], $at('text')),
            $this->texts->read($item['badge'], $at('badge')),
            $this->texts->read($item['button'], $at('button')),
            $this->members->optional($item['link'], $at('link'), $this->readLink(...)),
            $this->members->flag($item['new_tab'], $at('new_tab')),
            $this->members->list($item['tags'], $at('tags'), $this->members->text(...)),
            $this->members->optional($item['picture'], $at('picture'), $this->readPicture(...)),
            $this->members->list($item['pictures'], $at('pictures'), $this->members->file(...)),
            $this->members->optional($item['video'], $at('video'), $this->readVideo(...)),
            $this->readLook($item['look'], $at('look')),
            $this->parts->period(
                $this->members->optional($item['from'], $at('from'), $this->readDay(...)),
                $this->members->optional($item['until'], $at('until'), $this->readDay(...))
            ),
            $this->members->distinct(
                $item['values'],
                $at('values'),
                fn (mixed $row, string $rowPath): OwnValueInterface => $this->readValue($row, $rowPath, $kinds),
                static fn (OwnValueInterface $own): string => $own->getKey(),
                'key'
            )
        );
    }

    /**
     * Write an item
     *
     * @param SliderItemInterface $item
     * @return array<string,mixed>
     */
    public function write(SliderItemInterface $item): array
    {
        $link = $item->getLink();
        $picture = $item->getPicture();
        $video = $item->getVideo();
        $look = $item->getLook();

        return [
            'id' => $item->getId(),
            'shown' => $item->isShown(),
            'title' => $this->texts->write($item->getTitle()),
            'text' => $this->texts->write($item->getText()),
            'badge' => $this->texts->write($item->getBadge()),
            'button' => $this->texts->write($item->getButton()),
            'link' => $link === null ? null : ['kind' => $link->getKind(), 'target' => $link->getTarget()],
            'new_tab' => $item->opensNewTab(),
            'tags' => $item->getTags(),
            'picture' => $picture === null ? null : [
                'path' => $picture->getPath(),
                'point' => ['x' => $picture->getPointX(), 'y' => $picture->getPointY()],
                'shows' => $picture->getDescription(),
                'tablet' => $picture->getTabletPath(),
                'phone' => $picture->getPhonePath(),
            ],
            'pictures' => $item->getMorePictures(),
            'video' => $video === null ? null : [
                'address' => $video->getAddress(),
                'plays' => array_search($video->playsByItself(), self::PLAYS_BY_ITSELF, true),
                'still' => $video->getStillPath(),
            ],
            'look' => [
                'position' => $look->getPosition()?->value,
                'colour' => $look->getTextColour()?->value,
                'shade' => $look->getShade()?->value,
                'strength' => $look->getShadeStrength(),
            ],
            'from' => $item->getPeriod()->getFrom(),
            'until' => $item->getPeriod()->getUntil(),
            'values' => array_map(
                static fn (OwnValueInterface $own): array => ['key' => $own->getKey(), 'value' => $own->getValue()],
                $item->getOwnValues()
            ),
        ];
    }

    /**
     * Read a day
     *
     * @param mixed $value
     * @param string $path
     * @return string
     * @throws InvalidDocumentException
     */
    public function readDay(mixed $value, string $path): string
    {
        $day = $this->members->text($value, $path);
        $this->members->value($path, fn (): object => $this->parts->period($day, null));

        return $day;
    }

    /**
     * Read a link
     *
     * @param mixed $value
     * @param string $path
     * @return ItemLinkInterface
     * @throws InvalidDocumentException
     */
    private function readLink(mixed $value, string $path): ItemLinkInterface
    {
        $link = $this->members->of($value, $path, ['kind', 'target']);

        return $this->parts->link(
            $this->members->code($link['kind'], $this->members->path($path, 'kind')),
            $this->members->text($link['target'], $this->members->path($path, 'target'))
        );
    }

    /**
     * Read a picture
     *
     * @param mixed $value
     * @param string $path
     * @return ItemPictureInterface
     * @throws InvalidDocumentException
     */
    private function readPicture(mixed $value, string $path): ItemPictureInterface
    {
        $picture = $this->members->of($value, $path, ['path', 'point', 'shows', 'tablet', 'phone']);
        $at = fn (string $name): string => $this->members->path($path, $name);
        $point = $this->members->of($picture['point'], $at('point'), ['x', 'y']);
        $file = $this->members->file(...);

        return $this->members->value($path, fn (): ItemPictureInterface => $this->parts->picture(
            $file($picture['path'], $at('path')),
            $this->members->whole($point['x'], $at('point.x')),
            $this->members->whole($point['y'], $at('point.y')),
            $this->members->text($picture['shows'], $at('shows')),
            $this->members->optional($picture['tablet'], $at('tablet'), $file),
            $this->members->optional($picture['phone'], $at('phone'), $file)
        ));
    }

    /**
     * Read a video
     *
     * @param mixed $value
     * @param string $path
     * @return ItemVideoInterface
     * @throws InvalidDocumentException
     */
    private function readVideo(mixed $value, string $path): ItemVideoInterface
    {
        $video = $this->members->of($value, $path, ['address', 'plays', 'still']);
        $plays = $this->members->path($path, 'plays');

        return $this->parts->video(
            $this->members->text($video['address'], $this->members->path($path, 'address')),
            self::PLAYS_BY_ITSELF[$this->members->text($video['plays'], $plays)] ?? $this->members->refuse($plays),
            $this->members->optional(
                $video['still'],
                $this->members->path($path, 'still'),
                $this->members->file(...)
            )
        );
    }

    /**
     * Read a look
     *
     * @param mixed $value
     * @param string $path
     * @return ItemLookInterface
     * @throws InvalidDocumentException
     */
    private function readLook(mixed $value, string $path): ItemLookInterface
    {
        $look = $this->members->of($value, $path, ['position', 'colour', 'shade', 'strength']);
        $at = fn (string $name): string => $this->members->path($path, $name);

        return $this->members->value($path, fn (): ItemLookInterface => $this->parts->look(
            $this->choice($look['position'], $at('position'), Position::tryFrom(...)),
            $this->choice($look['colour'], $at('colour'), TextColour::tryFrom(...)),
            $this->choice($look['shade'], $at('shade'), Shade::tryFrom(...)),
            $this->members->optional($look['strength'], $at('strength'), $this->members->whole(...))
        ));
    }

    /**
     * Read a choice that may be left to the slider
     *
     * @template T of \BackedEnum
     * @param mixed $value
     * @param string $path
     * @param \Closure(string):(T|null) $find
     * @return T|null
     * @throws InvalidDocumentException
     */
    private function choice(mixed $value, string $path, \Closure $find): ?\BackedEnum
    {
        return $value === null
            ? null
            : $find($this->members->text($value, $path)) ?? $this->members->refuse($path);
    }

    /**
     * Read the value of an own field
     *
     * @param mixed $value
     * @param string $path
     * @param array<string,OwnFieldKind> $kinds by the keys of the fields
     * @return OwnValueInterface
     * @throws InvalidDocumentException
     */
    private function readValue(mixed $value, string $path, array $kinds): OwnValueInterface
    {
        $row = $this->members->of($value, $path, ['key', 'value']);
        $keyPath = $this->members->path($path, 'key');
        $valuePath = $this->members->path($path, 'value');
        $key = $this->members->text($row['key'], $keyPath);
        $own = $row['value'];
        $kind = $kinds[$key] ?? $this->members->refuse($keyPath);
        if ($kind === OwnFieldKind::Picture && $own !== '') {
            $own = $this->members->file($own, $valuePath);
        }

        return $this->members->value(
            $valuePath,
            fn (): OwnValueInterface => $this->parts->ownValue($key, $kind, $own)
        );
    }
}
