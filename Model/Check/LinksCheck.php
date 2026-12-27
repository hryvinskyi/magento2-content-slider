<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSlider\Model\Outside\AskedAddressesInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkedTargetInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkState;
use Hryvinskyi\ContentSliderApi\Api\LinkTargetsInterface;

/**
 * Every button of the slider's own items leads to something a visitor can open
 */
class LinksCheck implements CheckInterface
{
    /**
     * @param LinkTargetsInterface $links
     * @param AskedAddressesInterface $asked
     * @param ItemFindings $items
     * @param CheckResultFactoryInterface $results
     */
    public function __construct(
        private readonly LinkTargetsInterface $links,
        private readonly AskedAddressesInterface $asked,
        private readonly ItemFindings $items,
        private readonly CheckResultFactoryInterface $results
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(CheckSubjectInterface $subject): array
    {
        if ($subject->getOwnItems() === []) {
            return [];
        }
        $links = [];
        foreach ($subject->getOwnItems() as $number => $item) {
            $link = $item->getLink();
            if ($link !== null) {
                $links[$number] = $link;
            }
        }
        $targets = $this->links->read($links, $subject->getStoreId());
        ksort($targets);
        $found = array_values(array_filter([
            $this->findMissing($subject),
            $this->findLost($subject, $links, $targets),
            $this->findSilent($subject, $links, $targets),
        ]));

        return $found !== [] ? $found : [$this->results->result(
            'links',
            CheckTone::Fine,
            (string) __('Every button leads somewhere'),
            (string) __(
                'Categories, products and pages are checked as you edit, addresses outside the shop once a night.'
            )
        )];
    }

    /**
     * Find a button without a link
     *
     * @param CheckSubjectInterface $subject
     * @return CheckResultInterface|null
     */
    private function findMissing(CheckSubjectInterface $subject): ?CheckResultInterface
    {
        foreach ($subject->getOwnItems() as $number => $item) {
            $button = trim($item->getButton()->forStore($subject->getStoreId()));
            if ($button !== '' && $item->getLink()?->isEmpty() !== false) {
                return $this->items->warn(
                    'link_missing',
                    (string) __('A button leads nowhere'),
                    (string) __('“%1” has no link.', $button),
                    $number,
                    'link'
                );
            }
        }

        return null;
    }

    /**
     * Find a link to something that is gone or hidden
     *
     * @param CheckSubjectInterface $subject
     * @param array<int,ItemLinkInterface> $links
     * @param array<int,LinkedTargetInterface> $targets
     * @return CheckResultInterface|null
     */
    private function findLost(CheckSubjectInterface $subject, array $links, array $targets): ?CheckResultInterface
    {
        foreach ($targets as $number => $target) {
            if ($target->getState() !== LinkState::Open) {
                return $this->items->warn(
                    'link_lost',
                    (string) __('A link leads nowhere'),
                    $this->links->getKind($links[$number]->getKind())->getLostSentence(
                        $target->getState(),
                        $this->getName($subject, $number)
                    ),
                    $number,
                    'link.target'
                );
            }
        }

        return null;
    }

    /**
     * Find an address that did not answer the last time it was asked
     *
     * @param CheckSubjectInterface $subject
     * @param array<int,ItemLinkInterface> $links
     * @param array<int,LinkedTargetInterface> $targets
     * @return CheckResultInterface|null
     */
    private function findSilent(CheckSubjectInterface $subject, array $links, array $targets): ?CheckResultInterface
    {
        $asked = $this->asked->read();
        foreach ($targets as $number => $target) {
            $address = $target->getAddress();
            if ($links[$number]->getKind() === ItemLinkInterface::KIND_ADDRESS
                && ($asked[$address]['answers'] ?? null) === false
            ) {
                return $this->items->warn(
                    'link_silent',
                    (string) __('An address does not answer'),
                    (string) __(
                        '“%1” leads to %2, and there was no answer when it was asked last night.',
                        $this->getName($subject, $number),
                        $address
                    ),
                    $number,
                    'link.target'
                );
            }
        }

        return null;
    }

    /**
     * Get what an item is called
     *
     * @param CheckSubjectInterface $subject
     * @param int $number
     * @return string
     */
    private function getName(CheckSubjectInterface $subject, int $number): string
    {
        return $this->items->getName($subject->getOwnItems()[$number], $number, $subject->getStoreId());
    }
}
