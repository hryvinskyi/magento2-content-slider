<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\Carousel\Api\EngineInterface;
use Hryvinskyi\Carousel\Api\EnginePoolInterface;

/**
 * The engines a shop has: one that comes with the carousel, a library that can do as much, and a small one that only
 * slides
 */
class ShopEngines implements EnginePoolInterface
{
    private const EVERYTHING = [
        EngineInterface::FEATURE_SLIDE,
        EngineInterface::FEATURE_FADE,
        EngineInterface::FEATURE_AUTOPLAY,
        EngineInterface::FEATURE_LOOP,
        EngineInterface::FEATURE_THUMBS,
    ];

    /**
     * @inheritDoc
     */
    public function get(string $code): EngineInterface
    {
        return $this->getAll()[$code] ?? throw new \LogicException('Nobody asks for an engine that is not there.');
    }

    /**
     * @inheritDoc
     */
    public function has(string $code): bool
    {
        return isset($this->getAll()[$code]);
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        return [
            'builtin' => new PlainEngine('builtin', 'Built-in', self::EVERYTHING, ['a.js'], 'It is always there.'),
            'library' => new PlainEngine(
                'library',
                'Library',
                self::EVERYTHING,
                ['a.js', 'library.js'],
                'A library of 13 KB.'
            ),
            'small' => new PlainEngine('small', 'Small', [EngineInterface::FEATURE_SLIDE], ['a.js']),
        ];
    }
}
