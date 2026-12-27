<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Link;

use Hryvinskyi\ContentSlider\Model\Address\SeenAddress;
use Hryvinskyi\ContentSliderApi\Api\AddressRuleInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkedTargetInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkState;
use Hryvinskyi\ContentSliderApi\Api\LinkedTargetFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\LinkTargetInterface;

/**
 * An address a person typed, or a source gave
 *
 * One without a scheme is a page of the store view, unless it says itself where it starts from. One a link may not
 * have counts as gone, so nothing is printed for it. Whether an outside address answers is not known here.
 */
class AddressTarget implements LinkTargetInterface
{
    use SeenAddress;

    private const COMPLETE = '~^(?:[/#?]|[a-z][a-z0-9+.\-]*:)~i';

    /**
     * @param AddressRuleInterface $rule
     * @param ShopAddressInterface $shop
     * @param LinkedTargetFactoryInterface $targets
     */
    public function __construct(
        private readonly AddressRuleInterface $rule,
        private readonly ShopAddressInterface $shop,
        private readonly LinkedTargetFactoryInterface $targets
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return ItemLinkInterface::KIND_ADDRESS;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __('Address');
    }

    /**
     * @inheritDoc
     */
    public function read(array $targets, int $storeId): array
    {
        return array_map(
            fn (string $target): LinkedTargetInterface => $this->readOne($target, $storeId),
            $targets
        );
    }

    /**
     * @inheritDoc
     */
    public function getLostSentence(LinkState $state, string $item): string
    {
        return (string) __('“%1” leads to an address that cannot be used.', $item);
    }

    /**
     * Read one address
     *
     * @param string $written
     * @param int $storeId
     * @return LinkedTargetInterface
     */
    private function readOne(string $written, int $storeId): LinkedTargetInterface
    {
        if (!$this->rule->isAllowed($written)) {
            return $this->targets->target(LinkState::Gone, '', '');
        }
        $address = $this->toSeen($written);
        $isComplete = preg_match(self::COMPLETE, $address) === 1;

        return $this->targets->target(
            LinkState::Open,
            $isComplete ? $address : $this->shop->of($storeId) . $address,
            $address
        );
    }
}
