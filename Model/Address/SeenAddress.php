<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Address;

/**
 * Reads an address as a browser does: control signs are left out, and what is not seen around it
 */
trait SeenAddress
{
    /**
     * Get an address without what a browser leaves out
     *
     * @param string $address
     * @return string
     */
    private function toSeen(string $address): string
    {
        return (string) preg_replace(['~\p{Cc}+~u', '~^[\p{C}\p{Z}]+|[\p{C}\p{Z}]+$~u'], '', $address);
    }
}
