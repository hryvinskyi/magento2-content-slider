<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Magento\Framework\Lock\LockManagerInterface;

/**
 * Asks the addresses outside the shop, once a night
 *
 * Those that waited longest come first, so a shop with more addresses than a night has time for gets around to all of
 * them. What is found is kept at the end, and an address no slider has any more is forgotten.
 */
class NightlyLook
{
    private const LOCK = 'hryvinskyi_content_slider_outside_addresses';
    private const MOST = 500;
    private const SECONDS = 600.0;

    /**
     * @param SliderAddresses $addresses
     * @param AddressProbe $probe
     * @param AskedAddressesInterface $asked
     * @param StopwatchInterface $stopwatch
     * @param UtcClockInterface $clock
     * @param LockManagerInterface $locks
     */
    public function __construct(
        private readonly SliderAddresses $addresses,
        private readonly AddressProbe $probe,
        private readonly AskedAddressesInterface $asked,
        private readonly StopwatchInterface $stopwatch,
        private readonly UtcClockInterface $clock,
        private readonly LockManagerInterface $locks
    ) {
    }

    /**
     * Look, unless another run does
     *
     * @return void
     */
    public function run(): void
    {
        if (!$this->locks->lock(self::LOCK, 0)) {
            return;
        }
        try {
            $this->look();
        } finally {
            $this->locks->unlock(self::LOCK);
        }
    }

    /**
     * Ask as many addresses as a night has time for
     *
     * @return void
     */
    private function look(): void
    {
        $end = $this->stopwatch->seconds() + self::SECONDS;
        $addresses = $this->addresses->getAll();
        $known = $this->asked->read();
        $waited = array_map(static fn (string $address): int => $known[$address]['asked'] ?? 0, $addresses);
        asort($waited);
        foreach (array_slice(array_keys($waited), 0, self::MOST) as $place) {
            if ($this->stopwatch->seconds() >= $end) {
                break;
            }
            $known[$addresses[$place]] = [
                'answers' => $this->probe->answers($addresses[$place]),
                'asked' => $this->clock->now()->getTimestamp(),
            ];
        }

        $kept = [];
        foreach ($addresses as $address) {
            if (isset($known[$address])) {
                $kept[$address] = ['asked' => $known[$address]['asked'], 'answers' => $known[$address]['answers']];
            }
        }
        $this->asked->write($kept);
    }
}
