<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

/**
 * Where it is kept which tags are cleaned at which moment
 */
interface ChangeStoreInterface
{
    /**
     * Keep tags for a moment; what is kept already stays once
     *
     * @param list<string> $tags
     * @param int $moment in seconds of Unix time
     * @return void
     */
    public function add(array $tags, int $moment): void;

    /**
     * Get the tags whose moment has come
     *
     * @param int $now in seconds of Unix time; the moment itself belongs to them
     * @return list<string>
     */
    public function due(int $now): array;

    /**
     * Forget what was kept up to a moment
     *
     * @param int $until in seconds of Unix time; the moment itself is forgotten too
     * @return void
     */
    public function forget(int $until): void;
}
