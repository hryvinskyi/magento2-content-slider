<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

/**
 * What the nightly look found out about addresses outside the shop
 */
interface AskedAddressesInterface
{
    /**
     * Read it
     *
     * @return array<string,array{asked:int,answers:bool|null}> by the address: when it was asked last, in seconds
     *     of Unix time, and whether it answered; null when the server may not ask it
     */
    public function read(): array;

    /**
     * Keep it in place of what is there
     *
     * @param array<string,array{asked:int,answers:bool|null}> $asked
     * @return void
     */
    public function write(array $asked): void;
}
