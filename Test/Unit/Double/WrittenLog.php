<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Psr\Log\AbstractLogger;

/**
 * A log that keeps the levels of what was written
 */
class WrittenLog extends AbstractLogger
{
    /**
     * @var list<string>
     */
    public array $levels = [];

    /**
     * @inheritDoc
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->levels[] = is_string($level) ? $level : '';
    }
}
