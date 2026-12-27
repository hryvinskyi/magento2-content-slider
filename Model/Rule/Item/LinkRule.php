<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Rule\Item;

use Hryvinskyi\ContentSliderApi\Api\AddressRuleInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;
use Hryvinskyi\ContentSliderApi\Api\ProblemFactoryInterface;

/**
 * A button leads somewhere, and an address is one a link may have
 *
 * Whether what another kind of link names is there is asked by who knows that kind.
 */
class LinkRule implements ItemRuleInterface
{
    /**
     * @param ProblemFactoryInterface $problems
     * @param AddressRuleInterface $addresses
     */
    public function __construct(
        private readonly ProblemFactoryInterface $problems,
        private readonly AddressRuleInterface $addresses
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(SliderItemInterface $item, int $number): ?ProblemInterface
    {
        $link = $item->getLink();
        if ($link !== null && $link->getKind() === ItemLinkInterface::KIND_ADDRESS) {
            return $this->checkAddress($link, $number);
        }
        $button = $this->wordsOf($item->getButton());

        return $button === '' || $link?->isEmpty() === false ? null : $this->problems->problem(
            ProblemInterface::LINK_MISSING,
            'link',
            (string) __('The button “%1” leads nowhere.', $button),
            $number
        );
    }

    /**
     * Check an address
     *
     * @param ItemLinkInterface $link
     * @param int $number
     * @return ProblemInterface|null
     */
    private function checkAddress(ItemLinkInterface $link, int $number): ?ProblemInterface
    {
        if ($link->isEmpty()) {
            return $this->problems->problem(
                ProblemInterface::LINK_MISSING,
                'link.target',
                (string) __('Write the address.'),
                $number
            );
        }

        return $this->addresses->isAllowed($link->getTarget()) ? null : $this->problems->problem(
            'address_refused',
            'link.target',
            (string) __(
                'This kind of address cannot be used. Begin with https://, mailto: or tel:, or take an address of this'
                . ' shop.'
            ),
            $number
        );
    }

    /**
     * Get the words of a button in the first store view that has one
     *
     * @param StoreTextInterface $button
     * @return string '' when none has
     */
    private function wordsOf(StoreTextInterface $button): string
    {
        foreach ([$button->getShared(), ...array_values($button->getOwn())] as $words) {
            if (trim($words) !== '') {
                return trim($words);
            }
        }

        return '';
    }
}
