<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\ContentSliderApi\Api\Exception\SaveRunningException;

/**
 * Where it is kept which slider was saved under the id of which request
 *
 * An id is written inside the work that saves the slider, so it is there exactly when the slider was saved.
 */
interface SaveEndStoreInterface
{
    /**
     * Take the id for the save that begins, inside its transaction
     *
     * @param string $requestId
     * @param int $moment in seconds of Unix time
     * @return bool false when a slider was saved under the id before
     */
    public function begin(string $requestId, int $moment): bool;

    /**
     * Note which slider was saved under the id
     *
     * @param string $requestId
     * @param int $sliderId
     * @return void
     */
    public function end(string $requestId, int $sliderId): void;

    /**
     * Get the slider that was saved under an id
     *
     * @param string $requestId
     * @return int|null null when none was
     * @throws SaveRunningException when the save is at work
     */
    public function find(string $requestId): ?int;

    /**
     * Forget the ids taken up to a moment
     *
     * @param int $until in seconds of Unix time; the moment itself is forgotten too
     * @return void
     */
    public function forget(int $until): void;
}
