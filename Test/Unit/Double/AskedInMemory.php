<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentSlider\Model\Outside\AskedAddressesInterface;

/**
 * What the nightly look found, in memory
 */
class AskedInMemory implements AskedAddressesInterface
{
    /**
     * @param array<string,array{asked: int, answers: bool|null}> $kept
     */
    public function __construct(public array $kept = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function read(): array
    {
        return $this->kept;
    }

    /**
     * @inheritDoc
     */
    public function write(array $asked): void
    {
        $this->kept = $asked;
    }
}
