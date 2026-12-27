<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentProvider\Api\Data\ItemListInterface;
use Hryvinskyi\ContentProvider\Api\Data\SourceFieldInterface;
use Hryvinskyi\ContentProvider\Api\Data\SourceQueryInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingKindInterface;
use Hryvinskyi\UiFormElements\Test\Unit\Fake\PlainSettings;

/**
 * A source of one bag that remembers what it was asked
 */
class AskedSource extends FoundItems
{
    /**
     * @var SourceQueryInterface|null
     */
    public ?SourceQueryInterface $query = null;

    public function __construct()
    {
        parent::__construct(
            [
                'name' => SourceFieldInterface::TEXT,
                'about' => SourceFieldInterface::TEXT,
                'photo' => SourceFieldInterface::PICTURE,
            ],
            [['name' => 'Bag', 'about' => 'Of leather', 'photo' => 'bag.jpg']]
        );
    }

    /**
     * @inheritDoc
     */
    public function getSettings(): array
    {
        $settings = PlainSettings::factory();

        return [
            $settings->setting('folder', SettingKindInterface::TEXT, 'Folder', ''),
            $settings->setting('tag', SettingKindInterface::TEXT, 'Tag', 'new'),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getItems(SourceQueryInterface $query): ItemListInterface
    {
        $this->query = $query;

        return parent::getItems($query);
    }
}
