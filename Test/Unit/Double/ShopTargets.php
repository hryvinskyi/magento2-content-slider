<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentSliderApi\Api\Data\LinkState;
use Hryvinskyi\ContentSliderApi\Api\LinkTargetInterface;

/**
 * A kind of target whose things have the state a test says, and which counts how often it is asked
 *
 * The cache tag of a thing is the kind and what was asked for, such as `page_about`.
 */
class ShopTargets implements LinkTargetInterface
{
    /**
     * @var list<string> what was asked for, one line for each question
     */
    public array $asked = [];

    /**
     * @param string $code
     * @param array<array-key,LinkState> $states by the target; what is absent is gone
     */
    public function __construct(private readonly string $code, private readonly array $states = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return ucfirst($this->code);
    }

    /**
     * @inheritDoc
     */
    public function read(array $targets, int $storeId): array
    {
        $this->asked[] = implode(', ', $targets) . ' for ' . $storeId;

        return array_map(function (string $target): object {
            $state = $this->states[$target] ?? LinkState::Gone;
            $address = $state === LinkState::Open ? 'https://shop.test/' . $target : '';

            return (new PlainFindings())->target(
                $state,
                $address,
                'No. ' . $target,
                [$this->code . '_' . $target]
            );
        }, $targets);
    }

    /**
     * @inheritDoc
     */
    public function getLostSentence(LinkState $state, string $item): string
    {
        return sprintf('“%s” leads to a %s that is %s.', $item, $this->code, $state->value);
    }
}
