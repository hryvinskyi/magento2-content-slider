<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentSlider\Model\Outside\HeadReaderInterface;
use Hryvinskyi\ContentSlider\Model\Outside\HostResolverInterface;
use Hryvinskyi\ContentSlider\Model\Outside\StopwatchInterface;

/**
 * A network with the names and the answers a test says; each question takes a second or more of its own time
 */
class Network implements HostResolverInterface, HeadReaderInterface, StopwatchInterface
{
    /**
     * @var list<string> each address that was asked, and the one of the network it was asked at
     */
    public array $asked = [];

    /**
     * @var float
     */
    public float $now = 100.0;

    /**
     * @param array<array-key,list<string>> $names the addresses in the network by the name
     * @param array<string,int|string> $answers a status, or where a redirect leads, by the address
     * @param float $takes how many seconds an answer takes
     */
    public function __construct(
        private readonly array $names = [],
        private readonly array $answers = [],
        private readonly float $takes = 1.0
    ) {
    }

    /**
     * @inheritDoc
     */
    public function resolve(string $host): array
    {
        return $this->names[$host] ?? [];
    }

    /**
     * @inheritDoc
     */
    public function read(string $url, string $host, int $port, string $address, float $seconds): ?array
    {
        $this->asked[] = $url . ' at ' . $address . ':' . $port;
        $this->now += min($this->takes, $seconds);
        $answer = $this->takes > $seconds ? null : ($this->answers[$url] ?? null);

        return match (true) {
            is_string($answer) => ['status' => 302, 'location' => $answer],
            is_int($answer) => ['status' => $answer, 'location' => ''],
            default => null,
        };
    }

    /**
     * @inheritDoc
     */
    public function seconds(): float
    {
        return $this->now;
    }
}
