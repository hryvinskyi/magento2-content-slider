<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Address;

use Hryvinskyi\ContentSliderApi\Api\AddressRuleInterface;

/**
 * Reads the scheme of an address the way a browser does, and allows a few
 */
class AddressRule implements AddressRuleInterface
{
    private const SCHEMES = ['http', 'https', 'mailto', 'tel'];
    private const NOT_SEEN = '~[\p{C}\p{Z}]+~u';
    private const ANOTHER_HOST = '~^[/\\\\]{2}~';

    /**
     * @inheritDoc
     */
    public function isAllowed(string $address): bool
    {
        $seen = (string) preg_replace(self::NOT_SEEN, '', $address);
        if ($seen === '' || preg_match(self::ANOTHER_HOST, $seen) === 1) {
            return false;
        }
        $beginning = substr($seen, 0, strcspn($seen, '/\\?#'));
        $colon = strpos($beginning, ':');

        return $colon === false || in_array(strtolower(substr($beginning, 0, $colon)), self::SCHEMES, true);
    }
}
