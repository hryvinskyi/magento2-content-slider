<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Engine;

use Hryvinskyi\Carousel\Api\EngineInterface;
use Hryvinskyi\Carousel\Api\EnginePoolInterface;

/**
 * What an engine adds to a page: its files without those a page has with any engine
 */
class AddedFiles
{
    /**
     * @param EnginePoolInterface $engines
     */
    public function __construct(private readonly EnginePoolInterface $engines)
    {
    }

    /**
     * Get the scripts and the style sheets an engine adds
     *
     * @param EngineInterface $engine
     * @return list<string> file ids; empty for an engine that costs nothing beside the carousel itself
     */
    public function of(EngineInterface $engine): array
    {
        $added = $this->filesOf($engine);
        $common = $added;
        foreach ($this->engines->getAll() as $other) {
            $common = array_intersect($common, $this->filesOf($other));
        }

        return array_values(array_diff($added, $common));
    }

    /**
     * Get every file of an engine
     *
     * @param EngineInterface $engine
     * @return list<string>
     */
    private function filesOf(EngineInterface $engine): array
    {
        return [...$engine->getScripts(), ...$engine->getStyles()];
    }
}
