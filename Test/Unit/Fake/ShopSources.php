<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Fake;

use Hryvinskyi\ContentProvider\Api\SourceInterface;
use Hryvinskyi\ContentProvider\Api\SourcePoolInterface;

/**
 * The sources a shop has installed
 */
class ShopSources implements SourcePoolInterface
{
    /**
     * @param array<string,SourceInterface> $sources
     */
    public function __construct(private readonly array $sources = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function has(string $code): bool
    {
        return isset($this->sources[$code]);
    }

    /**
     * @inheritDoc
     */
    public function get(string $code): SourceInterface
    {
        return $this->sources[$code] ?? throw new \LogicException('Nobody asks for a source that is not there.');
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        return array_values($this->sources);
    }
}
