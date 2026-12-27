<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

/**
 * Finds where a name stands in the network
 */
interface HostResolverInterface
{
    /**
     * Get every address of a name
     *
     * @param string $host
     * @return list<string> of version 4 and 6; empty for a name nobody knows
     */
    public function resolve(string $host): array;
}
