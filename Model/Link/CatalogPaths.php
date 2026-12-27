<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Link;

use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;

/**
 * Where the pages of categories and products stand in a store view
 */
class CatalogPaths
{
    public const CATEGORY = 'category';
    public const PRODUCT = 'product';

    /**
     * @param UrlFinderInterface $rewrites
     */
    public function __construct(private readonly UrlFinderInterface $rewrites)
    {
    }

    /**
     * Get the paths of pages after the address of the store view
     *
     * A product has the path that names no category. A page without words of its own has the path with its id.
     *
     * @param string $type one of the constants
     * @param list<int> $ids
     * @param int $storeId
     * @return array<int,string> by the id
     */
    public function of(string $type, array $ids, int $storeId): array
    {
        $paths = [];
        foreach ($ids as $id) {
            $paths[$id] = sprintf('catalog/%s/view/id/%d', $type, $id);
        }
        if ($paths === []) {
            return [];
        }
        $places = array_flip($paths);
        $rewrites = $this->rewrites->findAllByData([
            UrlRewrite::ENTITY_TYPE => $type,
            UrlRewrite::ENTITY_ID => $ids,
            UrlRewrite::STORE_ID => $storeId,
            UrlRewrite::REDIRECT_TYPE => 0,
        ]);
        foreach ($rewrites as $rewrite) {
            $id = $places[$rewrite->getTargetPath()] ?? null;
            if ($id !== null) {
                $paths[$id] = $rewrite->getRequestPath();
            }
        }

        return $paths;
    }
}
