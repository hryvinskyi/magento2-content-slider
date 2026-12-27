<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Fake;

/**
 * The JSON of sliders and items, with only what a test is about written out
 */
class Documents
{
    private const TEXT = ['shared' => '', 'own' => []];
    private const SLIDER = [
        'id' => 0,
        'revision' => 0,
        'name' => 'Home hero',
        'code' => '',
        'on' => false,
        'from' => null,
        'until' => null,
        'stores' => null,
        'groups' => null,
        'heading' => self::TEXT,
        'label' => self::TEXT,
        'source' => 'custom',
        'sources' => [],
        'type' => 'slideshow',
        'types' => [],
        'fields' => [],
        'items' => [],
        'places' => [],
        'orders' => [],
        'css_class' => '',
        'css' => '',
    ];
    private const ITEM = [
        'id' => 0,
        'shown' => true,
        'title' => self::TEXT,
        'text' => self::TEXT,
        'badge' => self::TEXT,
        'button' => self::TEXT,
        'link' => null,
        'new_tab' => false,
        'tags' => [],
        'picture' => null,
        'pictures' => [],
        'video' => null,
        'look' => ['position' => null, 'colour' => null, 'shade' => null, 'strength' => null],
        'from' => null,
        'until' => null,
        'values' => [],
    ];

    /**
     * Get the document of a slider
     *
     * @param array<string,mixed> $said what differs from an empty slider with a name
     * @return string
     */
    public static function slider(array $said = []): string
    {
        return json_encode(array_replace(self::SLIDER, $said), JSON_THROW_ON_ERROR);
    }

    /**
     * Get an item of a document
     *
     * @param array<string,mixed> $said what differs from an empty item
     * @return array<string,mixed>
     */
    public static function item(array $said = []): array
    {
        return array_replace(self::ITEM, $said);
    }

    /**
     * Get a text of a document
     *
     * @param string $shared
     * @param array<int,string> $own by the store view
     * @return array{shared: string, own: list<array{store: int, text: string}>}
     */
    public static function text(string $shared, array $own = []): array
    {
        $rows = [];
        foreach ($own as $store => $text) {
            $rows[] = ['store' => $store, 'text' => $text];
        }

        return ['shared' => $shared, 'own' => $rows];
    }

    /**
     * Get the picture of an item
     *
     * @param string $path
     * @param array<string,mixed> $said
     * @return array<string,mixed>
     */
    public static function picture(string $path, array $said = []): array
    {
        return array_replace(
            ['path' => $path, 'point' => ['x' => 50, 'y' => 50], 'shows' => '', 'tablet' => null, 'phone' => null],
            $said
        );
    }
}
