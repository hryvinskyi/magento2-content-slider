<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Outside;

use Hryvinskyi\ContentSlider\Model\Outside\AddressGuard;
use Hryvinskyi\ContentSlider\Model\Outside\InsideNetworks;
use Hryvinskyi\ContentSlider\Test\Unit\Double\Network;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which addresses the server may ask, and where it asks them
 */
class AddressGuardTest extends TestCase
{
    /**
     * @param string $address
     * @return void
     */
    #[DataProvider('insideAddresses')]
    public function testANameThatStandsForAnInsideAddressIsRefused(string $address): void
    {
        self::assertNull($this->guard(['shop.test' => [$address]])->look('https://shop.test/'));
    }

    /**
     * @return array<string,array{string}>
     */
    public static function insideAddresses(): array
    {
        return array_map(static fn (string $address): array => [$address], [
            'this network' => '0.0.0.0',
            'private, the large one' => '10.255.255.255',
            'shared by a provider' => '100.64.0.1',
            'loopback' => '127.0.0.1',
            'link-local, where clouds keep their keys' => '169.254.169.254',
            'private, the middle one, at its end' => '172.31.255.255',
            'protocols' => '192.0.0.8',
            'examples 1' => '192.0.2.1',
            'the old way to version 6' => '192.88.99.1',
            'private, the small one' => '192.168.1.1',
            'measuring' => '198.19.255.255',
            'examples 2' => '198.51.100.1',
            'examples 3' => '203.0.113.1',
            'multicast' => '239.255.255.255',
            'reserved' => '255.255.255.255',
            'version 6: none' => '::',
            'version 6: loopback' => '::1',
            'version 6: discarded' => '100::1',
            'version 6: protocols' => '2001::1',
            'version 6: examples' => '2001:db8::1',
            'version 6: more examples' => '3fff::1',
            'version 6: made of a version 4 address' => '2002:7f00:1::',
            'version 6: translated inside a network' => '64:ff9b:1::1',
            'version 6: private' => 'fd00::1',
            'version 6: link-local' => 'fe80::1',
            'version 6: site-local' => 'fec0::1',
            'version 6: multicast' => 'ff02::1',
            'version 4 written as version 6' => '::ffff:10.0.0.1',
            'version 4 translated to version 6' => '64:ff9b::7f00:1',
        ]);
    }

    /**
     * @param string $address
     * @param string $written as it stands in an address of a page
     * @return void
     */
    #[DataProvider('outsideAddresses')]
    public function testAnAddressRightOutsideThoseNetworksIsAsked(string $address, string $written): void
    {
        self::assertSame(
            ['url' => 'https://' . $written . '/', 'host' => $address, 'port' => 443, 'address' => $address],
            $this->guard([])->look('https://' . $written . '/')
        );
    }

    /**
     * @return array<string,array{string,string}>
     */
    public static function outsideAddresses(): array
    {
        return [
            'before the middle private network' => ['172.15.255.255', '172.15.255.255'],
            'after it' => ['172.32.0.0', '172.32.0.0'],
            'version 6' => ['2606:4700::1111', '[2606:4700::1111]'],
            'an outside version 4 address written as version 6' => ['::ffff:8.8.8.8', '[::ffff:8.8.8.8]'],
        ];
    }

    /**
     * @param string $url
     * @return void
     */
    #[DataProvider('refusedAddresses')]
    public function testOnlyAPlainWebAddressIsAsked(string $url): void
    {
        $outside = ['93.184.216.34'];

        self::assertNull(
            $this->guard(['shop.test' => $outside, 'a%2eshop.test' => $outside, '2130706433' => $outside])->look($url)
        );
    }

    /**
     * @return array<string,array{string}>
     */
    public static function refusedAddresses(): array
    {
        return [
            'another scheme' => ['ftp://shop.test/'],
            'mail' => ['mailto:someone@shop.test'],
            'a page of the shop' => ['bags.html'],
            'another port' => ['http://shop.test:8080/'],
            'a person in it' => ['https://someone:secret@shop.test/'],
            'an inside address in place of a name' => ['http://[::1]/'],
            'a name a client would read as another one' => ['http://a%2eshop.test/'],
            'a number a client would read as an address' => ['http://2130706433/'],
        ];
    }

    public function testANameWithOneInsideAddressAmongOthersIsRefused(): void
    {
        self::assertNull($this->guard(['shop.test' => ['93.184.216.34', '10.0.0.1']])->look('https://shop.test/'));
    }

    public function testTheAddressIsAskedWhereItsNameWasFoundToStand(): void
    {
        $guard = $this->guard(['xn--tsker-gra.test' => ['93.184.216.34', '93.184.216.35']]);

        self::assertSame(
            [
                'url' => 'http://xn--tsker-gra.test:443/a%20b?c=d',
                'host' => 'xn--tsker-gra.test',
                'port' => 443,
                'address' => '93.184.216.34',
            ],
            $guard->look('HTTP://Täsker.test.:443/a%20b?c=d#e')
        );
    }

    public function testANameNobodyKnowsHasNoPlaceToAskAt(): void
    {
        self::assertSame('', $this->guard([])->look('https://nobody.test/')['address'] ?? null);
    }

    /**
     * Get the guard of a server that knows some names
     *
     * @param array<array-key,list<string>> $names
     * @return AddressGuard
     */
    private function guard(array $names): AddressGuard
    {
        return new AddressGuard(new Network($names), new InsideNetworks());
    }
}
