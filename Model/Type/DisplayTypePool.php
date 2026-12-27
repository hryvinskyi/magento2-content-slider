<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Type;

use Hryvinskyi\ContentSliderApi\Api\DisplayTypeInterface;
use Hryvinskyi\ContentSliderApi\Api\DisplayTypePoolInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Holds the types the installed modules registered
 */
class DisplayTypePool implements DisplayTypePoolInterface
{
    /**
     * @param array<string,DisplayTypeInterface> $types by the code
     */
    public function __construct(private readonly array $types = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function has(string $code): bool
    {
        return isset($this->types[$code]);
    }

    /**
     * @inheritDoc
     */
    public function get(string $code): DisplayTypeInterface
    {
        return $this->types[$code] ?? throw new NoSuchEntityException(__('There is no slider type “%1”.', $code));
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        $types = $this->types;
        uasort($types, static fn (DisplayTypeInterface $one, DisplayTypeInterface $other): int
            => $one->getSortOrder() <=> $other->getSortOrder());

        return $types;
    }
}
