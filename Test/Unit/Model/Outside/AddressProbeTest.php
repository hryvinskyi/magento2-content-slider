<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Outside;

use Hryvinskyi\ContentSlider\Model\Outside\AddressGuard;
use Hryvinskyi\ContentSlider\Model\Outside\AddressProbe;
use Hryvinskyi\ContentSlider\Model\Outside\InsideNetworks;
use Hryvinskyi\ContentSlider\Test\Unit\Double\Network;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Whether an address answers, and which addresses are asked to find that out
 */
class AddressProbeTest extends TestCase
{
    private const NAMES = [
        'shop.test' => ['93.184.216.34'],
        'next.test' => ['93.184.216.35'],
        'in.test' => ['10.0.0.1'],
    ];

    /**
     * @param array<string,int|string> $answers
     * @param bool|null $expected null when that is not known
     * @param list<string> $asked
     * @return void
     */
    #[DataProvider('answers')]
    public function testARedirectIsFollowedOnlyWhereTheServerMayAsk(array $answers, ?bool $expected, array $asked): void
    {
        $network = new Network(self::NAMES, $answers);

        self::assertSame($expected, $this->probe($network)->answers('https://shop.test/a/b'));
        self::assertSame($asked, array_map(
            static fn (string $line): string => explode(' ', $line)[0],
            $network->asked
        ));
    }

    /**
     * @return array<string,array{array<string,int|string>,bool|null,list<string>}>
     */
    public static function answers(): array
    {
        $shop = 'https://shop.test/a/b';
        $once = static fn (int $status, bool $answers): array => [[$shop => $status], $answers, [$shop]];

        return [
            'it is there' => $once(200, true),
            'it wants a person to sign in' => $once(401, true),
            'it does not take questions of a program' => $once(403, true),
            'it is not found' => $once(404, false),
            'it was taken away' => $once(410, false),
            'its server fails' => $once(500, false),
            'nobody is there' => [[], false, [$shop]],
            'it moved to another name' => [
                [$shop => 'http://next.test/c', 'http://next.test/c' => 200],
                true,
                [$shop, 'http://next.test/c'],
            ],
            'it moved to a path of the same host' => [
                [$shop => '/c', 'https://shop.test/c' => 404],
                false,
                [$shop, 'https://shop.test/c'],
            ],
            'it moved beside itself' => [
                [$shop => 'c?d=e', 'https://shop.test/a/c?d=e' => 200],
                true,
                [$shop, 'https://shop.test/a/c?d=e'],
            ],
            'it changed only the question' => [
                [$shop => '?d=e', 'https://shop.test/a/b?d=e' => 200],
                true,
                [$shop, 'https://shop.test/a/b?d=e'],
            ],
            'it moved to a host without a scheme' => [
                [$shop => '//next.test/c', 'https://next.test/c' => 200],
                true,
                [$shop, 'https://next.test/c'],
            ],
            'it moved inside the network' => [[$shop => 'http://in.test/admin'], null, [$shop]],
            'it moved to a file' => [[$shop => 'file:///etc/passwd'], null, [$shop]],
            'it moved three times' => [
                [
                    $shop => 'https://shop.test/1',
                    'https://shop.test/1' => 'https://shop.test/2',
                    'https://shop.test/2' => 'https://shop.test/3',
                    'https://shop.test/3' => 200,
                ],
                true,
                [$shop, 'https://shop.test/1', 'https://shop.test/2', 'https://shop.test/3'],
            ],
            'it moved a fourth time' => [
                [
                    $shop => 'https://shop.test/1',
                    'https://shop.test/1' => 'https://shop.test/2',
                    'https://shop.test/2' => 'https://shop.test/3',
                    'https://shop.test/3' => 'https://shop.test/4',
                ],
                null,
                [$shop, 'https://shop.test/1', 'https://shop.test/2', 'https://shop.test/3'],
            ],
        ];
    }

    public function testFiveSecondsAreForTheAddressAndAllItsRedirects(): void
    {
        $network = new Network(
            self::NAMES,
            ['https://shop.test/' => '/1', 'https://shop.test/1' => '/2', 'https://shop.test/2' => 200],
            2.0
        );

        self::assertFalse($this->probe($network)->answers('https://shop.test/'));
        self::assertSame(105.0, $network->now);
    }

    public function testANameNobodyKnowsDoesNotAnswerAndIsNotAsked(): void
    {
        $network = new Network();

        self::assertFalse($this->probe($network)->answers('https://nobody.test/'));
        self::assertSame([], $network->asked);
    }

    /**
     * Get the probe of a server in a network
     *
     * @param Network $network
     * @return AddressProbe
     */
    private function probe(Network $network): AddressProbe
    {
        return new AddressProbe(new AddressGuard($network, new InsideNetworks()), $network, $network);
    }
}
