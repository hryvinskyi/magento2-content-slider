<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Usage;

use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;
use Psr\Log\LoggerInterface;

/**
 * Follows the pages and blocks that people save and delete
 *
 * Their work never fails for it: what could not be kept is logged, and the night finds it.
 */
class UseFollower
{
    /**
     * @param UseIndex $index
     * @param UseStoreInterface $uses
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly UseIndex $index,
        private readonly UseStoreInterface $uses,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Follow a page or block that was saved
     *
     * @param PageKind $kind
     * @param int $entityId
     * @param string $title
     * @param string|null $text null when the save did not say it, so the text is the one from before
     * @return void
     */
    public function saved(PageKind $kind, int $entityId, string $title, ?string $text): void
    {
        if ($text === null) {
            return;
        }
        $this->attempt(fn () => $this->index->follow($kind, $entityId, $title, $text), $kind, $entityId);
    }

    /**
     * Follow a page or block that was deleted
     *
     * @param PageKind $kind
     * @param int $entityId
     * @return void
     */
    public function deleted(PageKind $kind, int $entityId): void
    {
        $this->attempt(fn () => $this->uses->remove($kind, $entityId), $kind, $entityId);
    }

    /**
     * Do a piece of work that may fail
     *
     * @param \Closure():void $work
     * @param PageKind $kind
     * @param int $entityId
     * @return void
     */
    private function attempt(\Closure $work, PageKind $kind, int $entityId): void
    {
        try {
            $work();
        } catch (\Throwable $failure) {
            $this->logger->error('The sliders a text of the CMS names could not be kept.', [
                'kind' => $kind->value,
                'id' => $entityId,
                'exception' => $failure,
            ]);
        }
    }
}
