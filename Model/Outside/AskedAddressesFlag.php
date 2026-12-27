<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

use Magento\Framework\FlagManager;

/**
 * Keeps what the nightly look found in one record of the shop's flags
 *
 * It is read as a whole and written once a night, and is only a hint: without it nothing is said about addresses.
 */
class AskedAddressesFlag implements AskedAddressesInterface
{
    private const FLAG = 'hryvinskyi_content_slider_outside_addresses';

    /**
     * @param FlagManager $flags
     */
    public function __construct(private readonly FlagManager $flags)
    {
    }

    /**
     * @inheritDoc
     */
    public function read(): array
    {
        $kept = $this->flags->getFlagData(self::FLAG);
        $asked = [];
        foreach (is_array($kept) ? $kept : [] as $address => $found) {
            $when = is_array($found) ? ($found['asked'] ?? null) : null;
            $answers = is_array($found) ? ($found['answers'] ?? null) : null;
            if (is_int($when)) {
                $asked[(string) $address] = ['asked' => $when, 'answers' => is_bool($answers) ? $answers : null];
            }
        }

        return $asked;
    }

    /**
     * @inheritDoc
     */
    public function write(array $asked): void
    {
        $this->flags->saveFlag(self::FLAG, $asked);
    }
}
