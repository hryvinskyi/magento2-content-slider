<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Save;

use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderRefusedException;
use Magento\Framework\Phrase;

/**
 * Refuses a save, and says in one sentence what for
 *
 * Items whose button is not complete are counted, each once. Only when there are none, the fields are.
 */
class Refusals
{
    /**
     * Refuse a save
     *
     * @param list<ProblemInterface> $problems
     * @return never
     * @throws SliderRefusedException
     */
    public function of(array $problems): never
    {
        $withoutTitle = $this->itemsWith(ProblemInterface::TITLE_MISSING, $problems);
        $withoutLink = $this->itemsWith(ProblemInterface::LINK_MISSING, $problems);
        $items = count(array_unique([...$withoutTitle, ...$withoutLink]));

        throw new SliderRefusedException(
            $items === 0
                ? $this->aboutFields(count($problems))
                : $this->aboutItems($items, $withoutTitle !== [], $withoutLink !== []),
            $problems
        );
    }

    /**
     * Get the numbers of the items with a problem
     *
     * @param string $code
     * @param list<ProblemInterface> $problems
     * @return list<int>
     */
    private function itemsWith(string $code, array $problems): array
    {
        $numbers = [];
        foreach ($problems as $problem) {
            if ($problem->getCode() === $code) {
                $numbers[] = $problem->getItemNumber() ?? 0;
            }
        }

        return $numbers;
    }

    /**
     * Get the sentence about items
     *
     * @param int $count
     * @param bool $needsTitle
     * @param bool $needsLink
     * @return Phrase
     */
    private function aboutItems(int $count, bool $needsTitle, bool $needsLink): Phrase
    {
        if ($count > 1) {
            return __(
                'Not saved: %1 items need a title or a link. Nothing has changed on the storefront.',
                $count
            );
        }
        if ($needsTitle && $needsLink) {
            return __('Not saved: one item needs a title and a link. Nothing has changed on the storefront.');
        }

        return $needsTitle
            ? __('Not saved: one item needs a title. Nothing has changed on the storefront.')
            : __('Not saved: one item needs a link. Nothing has changed on the storefront.');
    }

    /**
     * Get the sentence about fields
     *
     * @param int $count
     * @return Phrase
     */
    private function aboutFields(int $count): Phrase
    {
        return $count === 1
            ? __('Not saved: one field needs a correction. Nothing has changed on the storefront.')
            : __('Not saved: %1 fields need a correction. Nothing has changed on the storefront.', $count);
    }
}
