<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Outside;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ContentSlider\Model\Outside\AddressGuard;
use Hryvinskyi\ContentSlider\Model\Outside\AddressProbe;
use Hryvinskyi\ContentSlider\Model\Outside\InsideNetworks;
use Hryvinskyi\ContentSlider\Model\Outside\NightlyLook;
use Hryvinskyi\ContentSlider\Model\Outside\SliderAddresses;
use Hryvinskyi\ContentSlider\Test\Unit\Double\AskedInMemory;
use Hryvinskyi\ContentSlider\Test\Unit\Double\Network;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderListInterface;
use Magento\Framework\Lock\LockManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Which addresses a night asks, and what it keeps
 */
class NightlyLookTest extends TestCase
{
    private const NOW = 1795658400;

    public function testEachWebAddressOfTheItemsIsAskedOnceAndWhatIsNoMoreUsedIsForgotten(): void
    {
        $network = new Network(
            ['a.test' => ['93.184.216.34'], 'in.test' => ['10.0.0.1']],
            ['https://a.test/' => 200, 'https://a.test/x' => 404]
        );
        $asked = new AskedInMemory(['https://old.test/' => ['asked' => 1, 'answers' => false]]);
        $this->look($network, $asked, [
            $this->slider(['https://a.test/', 'mailto:a@a.test', 'bags.html', ' https://a.test/x', 'http://in.test/']),
            $this->slider(['https://a.test/']),
            $this->slider(['https://a.test/of-another-source'], 'products'),
        ])->run();

        self::assertSame(
            ['https://a.test/ at 93.184.216.34:443', 'https://a.test/x at 93.184.216.34:443'],
            $network->asked
        );
        self::assertSame([
            'https://a.test/' => ['asked' => self::NOW, 'answers' => true],
            'https://a.test/x' => ['asked' => self::NOW, 'answers' => false],
            'http://in.test/' => ['asked' => self::NOW, 'answers' => null],
        ], $asked->kept);
    }

    public function testANightAsksFiveHundredAndBeginsWithThoseThatWaitedLongest(): void
    {
        $addresses = array_map(static fn (int $number): string => 'https://a.test/' . $number, range(1, 502));
        $asked = new AskedInMemory([
            'https://a.test/1' => ['asked' => 20, 'answers' => true],
            'https://a.test/2' => ['asked' => 10, 'answers' => false],
        ]);
        $network = new Network(['a.test' => ['93.184.216.34']], array_fill_keys($addresses, 200));
        $this->look($network, $asked, [$this->slider($addresses)])->run();

        self::assertCount(500, $network->asked);
        self::assertSame(
            [
                'https://a.test/1' => ['asked' => 20, 'answers' => true],
                'https://a.test/2' => ['asked' => 10, 'answers' => false],
            ],
            array_intersect_key($asked->kept, ['https://a.test/1' => 0, 'https://a.test/2' => 0])
        );
    }

    public function testANightEndsAfterTenMinutesAndKeepsWhatItFound(): void
    {
        $addresses = array_map(static fn (int $number): string => 'https://a.test/' . $number, range(1, 200));
        $asked = new AskedInMemory();
        $network = new Network(['a.test' => ['93.184.216.34']], array_fill_keys($addresses, 200), 5.0);
        $this->look($network, $asked, [$this->slider($addresses)])->run();

        self::assertCount(120, $asked->kept);
    }

    public function testASecondRunLeavesTheWorkToTheFirst(): void
    {
        $network = new Network(['a.test' => ['93.184.216.34']]);
        $this->look($network, new AskedInMemory(), [$this->slider(['https://a.test/'])], false)->run();

        self::assertSame([], $network->asked);
    }

    /**
     * Get the look of one night
     *
     * @param Network $network
     * @param AskedInMemory $asked
     * @param list<SliderInterface> $sliders
     * @param bool $isAlone
     * @return NightlyLook
     */
    private function look(Network $network, AskedInMemory $asked, array $sliders, bool $isAlone = true): NightlyLook
    {
        $list = $this->createStub(SliderListInterface::class);
        $list->method('getAll')->willReturn($sliders);
        $locks = $this->createStub(LockManagerInterface::class);
        $locks->method('lock')->willReturn($isAlone);
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('@' . self::NOW));

        return new NightlyLook(
            new SliderAddresses($list),
            new AddressProbe(new AddressGuard($network, new InsideNetworks()), $network, $network),
            $asked,
            $network,
            $clock,
            $locks
        );
    }

    /**
     * Get a slider whose items lead to addresses
     *
     * @param list<string> $addresses
     * @param string $source
     * @return SliderInterface
     */
    private function slider(array $addresses, string $source = SliderInterface::SOURCE_CUSTOM): SliderInterface
    {
        return (new Workshop())->slider(['source' => $source, 'items' => array_map(
            static fn (string $address): array => Documents::item([
                'link' => ['kind' => 'address', 'target' => $address],
            ]),
            $addresses
        )]);
    }
}
