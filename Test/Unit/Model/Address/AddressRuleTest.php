<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Address;

use Hryvinskyi\ContentSlider\Model\Address\AddressRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which addresses a link may have
 */
class AddressRuleTest extends TestCase
{
    /**
     * @param string $address
     * @param bool $isAllowed
     * @return void
     */
    #[DataProvider('addresses')]
    public function testALinkLeadsOnlyWhereItMay(string $address, bool $isAllowed): void
    {
        self::assertSame($isAllowed, (new AddressRule())->isAllowed($address));
    }

    /**
     * @return array<string,array{string,bool}>
     */
    public static function addresses(): array
    {
        return [
            'http' => ['http://example.com', true],
            'https in any letters' => ['HTTPS://example.com/a:b', true],
            'mailto' => ['mailto:shop@example.com', true],
            'tel' => ['tel:+4512345678', true],
            'an address of the shop, with a colon further on' => ['bags.html?time=10:30', true],
            'a place on the page' => ['#news', true],
            'a script' => ['javascript:alert(1)', false],
            'a script with signs a browser leaves out' => [" \x01java\tscript:alert(1)", false],
            'data' => ['data:text/html,x', false],
            'another host without a scheme' => ['//example.com', false],
            'the same as a browser reads backslashes' => ['/\\example.com', false],
            'nothing' => [' ', false],
        ];
    }
}
