<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Document;

use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Exception\InvalidDocumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The one JSON form of a slider
 */
class SliderDocumentTest extends TestCase
{
    /**
     * Settings are kept for modules nobody here knows, so an empty object, a whole float and an order of members are
     * theirs to tell apart.
     *
     * @return void
     */
    public function testADocumentIsWrittenAsItWasRead(): void
    {
        $document = (string) json_encode([
            'id' => 12,
            'revision' => 3,
            'name' => 'Forår — “Hjem” 💡',
            'code' => 'home-hero',
            'on' => true,
            'from' => '2026-11-26',
            'until' => '2026-12-24',
            'stores' => [2, 1],
            'groups' => [0],
            'heading' => Documents::text('Now', [2 => 'Nu']),
            'label' => Documents::text('News'),
            'source' => 'reviews_of_a_module_that_is_gone',
            'sources' => [
                [
                    'code' => 'reviews_of_a_module_that_is_gone',
                    'settings' => ['z' => (object) [], 'a' => [], 'share' => 1.0, 'instance' => ['argument' => 'x']],
                    'mapping' => [
                        'fields' => [['field' => 'title', 'from' => 'name', 'text' => null]],
                        'own' => [['field' => 'limited', 'from' => null, 'text' => 'Yes']],
                    ],
                ],
                ['code' => 'folder', 'settings' => (object) [], 'mapping' => null],
            ],
            'type' => 'slideshow',
            'types' => [['code' => 'slideshow', 'settings' => ['loop' => true, 'views' => ['phone' => 1.5]]]],
            'fields' => [
                ['key' => 'collection', 'name' => 'Collection', 'kind' => 'text'],
                ['key' => 'story', 'name' => 'Story', 'kind' => 'long'],
                ['key' => 'limited', 'name' => 'Limited edition', 'kind' => 'switch'],
                ['key' => 'logo', 'name' => 'Logo', 'kind' => 'picture'],
                ['key' => 'made_of', 'name' => 'Made of', 'kind' => 'tags'],
            ],
            'items' => [
                Documents::item([
                    'id' => 5,
                    'title' => Documents::text('Bags', [2 => '', 1 => 'Tasker']),
                    'text' => Documents::text('<b>New</b>'),
                    'badge' => Documents::text('-20%'),
                    'button' => Documents::text('See them'),
                    'link' => ['kind' => 'category', 'target' => '14'],
                    'new_tab' => true,
                    'tags' => ['bags', 'autumn'],
                    'picture' => [
                        'path' => 'wysiwyg/bags.jpg',
                        'point' => ['x' => 0, 'y' => 100],
                        'shows' => 'Three bags',
                        'tablet' => 'wysiwyg/bags-t.jpg',
                        'phone' => 'wysiwyg/bags-p.jpg',
                    ],
                    'pictures' => ['wysiwyg/more.jpg'],
                    'video' => ['address' => 'wysiwyg/loop.mp4', 'plays' => 'itself', 'still' => 'wysiwyg/still.jpg'],
                    'look' => ['position' => 'top-left', 'colour' => 'light', 'shade' => 'gradient', 'strength' => 80],
                    'from' => '2026-11-26',
                    'until' => '2026-11-26',
                    'values' => [
                        ['key' => 'collection', 'value' => 'Autumn'],
                        ['key' => 'story', 'value' => '<p>Long</p>'],
                        ['key' => 'limited', 'value' => false],
                        ['key' => 'logo', 'value' => ''],
                        ['key' => 'made_of', 'value' => ['wool']],
                    ],
                ]),
                Documents::item(['shown' => false]),
            ],
            'places' => ['home_top'],
            'orders' => [['place' => 'home_top', 'seen' => [12, 7], 'wanted' => [7, 12]]],
            'css_class' => 'wide',
            'css' => '.wide { color: red }',
        ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $documents = (new Workshop())->document;

        self::assertSame($document, $documents->write($documents->read($document)));
    }

    /**
     * @param string $document
     * @param string $member
     * @return void
     */
    #[DataProvider('faults')]
    public function testADocumentOfAnotherFormIsRefusedWithWhereItIs(string $document, string $member): void
    {
        try {
            (new Workshop())->document->read($document);
            self::fail('The document was read.');
        } catch (InvalidDocumentException $refusal) {
            self::assertSame($member, $refusal->getMember());
        }
    }

    /**
     * @return array<string,array{string,string}>
     */
    public static function faults(): array
    {
        $row = ['key' => 'limited', 'value' => true];
        $field = ['key' => 'limited', 'name' => 'Limited edition', 'kind' => 'switch'];
        $short = Documents::item();
        unset($short['tags']);

        return [
            'no JSON' => ['{"id":', ''],
            'no object' => ['[]', ''],
            'a member nobody knows' => [Documents::slider(['colour' => 'red']), 'colour'],
            'a member that is absent' => [Documents::slider(['items' => [Documents::item(), $short]]), 'items.1.tags'],
            'a number in place of a text' => [Documents::slider(['name' => 5]), 'name'],
            'a text in place of a number' => [Documents::slider(['revision' => '5']), 'revision'],
            'a number below zero' => [Documents::slider(['id' => -1]), 'id'],
            'a number in place of yes or no' => [Documents::slider(['on' => 1]), 'on'],
            'an object in place of a list' => [Documents::slider(['places' => ['a' => 'b']]), 'places'],
            'a list in place of an object' => [Documents::slider(['heading' => []]), 'heading'],
            'a code of nothing' => [Documents::slider(['type' => '']), 'type'],
            'a day there is none of' => [Documents::slider(['from' => '2026-02-30']), 'from'],
            'a store view twice' => [Documents::slider(['stores' => [1, 1]]), 'stores.1'],
            'an own text of all store views' => [
                Documents::slider(['label' => Documents::text('News', [0 => 'x'])]),
                'label.own.0.store',
            ],
            'a source twice' => [
                Documents::slider(['sources' => [
                    ['code' => 'folder', 'settings' => (object) [], 'mapping' => null],
                    ['code' => 'folder', 'settings' => (object) [], 'mapping' => null],
                ]]),
                'sources.1.code',
            ],
            'settings that are a list' => [
                Documents::slider(['types' => [['code' => 'grid', 'settings' => [1]]]]),
                'types.0.settings',
            ],
            'a mapping of another form' => [
                Documents::slider(['sources' => [
                    ['code' => 'a', 'settings' => (object) [], 'mapping' => (object) []],
                ]]),
                'sources.0.mapping',
            ],
            'a kind of field there is none of' => [
                Documents::slider(['fields' => [['kind' => 'number'] + $field]]),
                'fields.0.kind',
            ],
            'an item twice' => [
                Documents::slider(['items' => [Documents::item(['id' => 5]), Documents::item(['id' => 5])]]),
                'items.1.id',
            ],
            'a value of no field' => [self::withSecondItem(['values' => [$row]]), 'items.1.values.0.key'],
            'a value of another kind' => [
                Documents::slider([
                    'fields' => [$field],
                    'items' => [Documents::item(['values' => [['value' => 'yes'] + $row]])],
                ]),
                'items.0.values.0.value',
            ],
            'a file outside the media directory' => [
                self::withSecondItem(['pictures' => ['wysiwyg/../../env.jpg']]),
                'items.1.pictures.0',
            ],
            'a file with a slash in front' => [
                self::withSecondItem(['picture' => Documents::picture('/a.jpg')]),
                'items.1.picture.path',
            ],
            'a point outside the picture' => [
                self::withSecondItem(['picture' => Documents::picture('a.jpg', ['point' => ['x' => 50, 'y' => 101]])]),
                'items.1.picture',
            ],
            'a shade that is too strong' => [
                self::withSecondItem([
                    'look' => ['position' => null, 'colour' => null, 'shade' => 'full', 'strength' => 81],
                ]),
                'items.1.look',
            ],
            'a way to play there is none of' => [
                self::withSecondItem(['video' => ['address' => 'a.mp4', 'plays' => 'never', 'still' => null]]),
                'items.1.video.plays',
            ],
            'the order of a place twice' => [
                Documents::slider(['orders' => [
                    ['place' => 'home_top', 'seen' => [], 'wanted' => []],
                    ['place' => 'home_top', 'seen' => [], 'wanted' => []],
                ]]),
                'orders.1.place',
            ],
        ];
    }

    /**
     * Get a document whose second item says something
     *
     * @param array<string,mixed> $said
     * @return string
     */
    private static function withSecondItem(array $said): string
    {
        return Documents::slider(['items' => [Documents::item(), Documents::item($said)]]);
    }
}
