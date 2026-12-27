<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

/**
 * Asks one web address once
 */
interface HeadReaderInterface
{
    /**
     * Ask and read the head of the answer; a redirect is told and not followed
     *
     * @param string $url
     * @param string $host the name in it
     * @param int $port
     * @param string $address where the name stands in the network; no other address is asked
     * @param float $seconds how long the answer may take
     * @return array{status: int, location: string}|null null without an answer; the location is '' when none is named
     */
    public function read(string $url, string $host, int $port, string $address, float $seconds): ?array;
}
