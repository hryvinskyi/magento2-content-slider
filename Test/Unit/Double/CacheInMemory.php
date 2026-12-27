<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentSlider\Model\Cache\AfterCommitInterface;
use Hryvinskyi\ContentSlider\Model\Cache\ChangeStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\TagCleanerInterface;

/**
 * What is cleaned, what waits for its moment and what waits for a commit, in memory
 */
class CacheInMemory implements TagCleanerInterface, ChangeStoreInterface, AfterCommitInterface
{
    /**
     * @var list<string>
     */
    public array $cleaned = [];

    /**
     * @var bool
     */
    public bool $isBroken = false;

    /**
     * @var array<int,list<string>>
     */
    public array $waiting = [];

    /**
     * @var list<\Closure():void>
     */
    private array $work = [];

    /**
     * End the transaction with everything it wrote
     *
     * @return void
     */
    public function commit(): void
    {
        $work = $this->work;
        $this->work = [];
        foreach ($work as $piece) {
            $piece();
        }
    }

    /**
     * Get what was cleaned since this was asked last
     *
     * @return list<string>
     */
    public function cleanedNow(): array
    {
        $cleaned = $this->cleaned;
        $this->cleaned = [];

        return $cleaned;
    }

    /**
     * @inheritDoc
     */
    public function clean(array $tags): void
    {
        if ($this->isBroken) {
            throw new \RuntimeException('The cache does not answer.');
        }
        $this->cleaned = [...$this->cleaned, ...$tags];
    }

    /**
     * @inheritDoc
     */
    public function run(\Closure $work): void
    {
        $this->work[] = $work;
    }

    /**
     * @inheritDoc
     */
    public function add(array $tags, int $moment): void
    {
        if ($this->isBroken) {
            throw new \RuntimeException('The database does not answer.');
        }
        $this->waiting[$moment] = [...$this->waiting[$moment] ?? [], ...$tags];
    }

    /**
     * @inheritDoc
     */
    public function due(int $now): array
    {
        return array_merge(...array_values(array_filter(
            $this->waiting,
            static fn (int $moment): bool => $moment <= $now,
            ARRAY_FILTER_USE_KEY
        )));
    }

    /**
     * @inheritDoc
     */
    public function forget(int $until): void
    {
        $this->waiting = array_filter(
            $this->waiting,
            static fn (int $moment): bool => $moment > $until,
            ARRAY_FILTER_USE_KEY
        );
    }
}
