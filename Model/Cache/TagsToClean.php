<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

use Magento\Framework\DataObject\IdentityInterface;

/**
 * The tags one cleaning names, as the page caches are told what changed
 *
 * It names no tag by itself: a copy with some comes from withTags().
 */
class TagsToClean implements IdentityInterface
{
    /**
     * @var list<string>
     */
    private array $tags = [];

    /**
     * Get a copy that names tags
     *
     * @param list<string> $tags
     * @return self
     */
    public function withTags(array $tags): self
    {
        $copy = clone $this;
        $copy->tags = $tags;

        return $copy;
    }

    /**
     * Get the tags
     *
     * @return list<string>
     */
    public function getIdentities(): array
    {
        return $this->tags;
    }
}
