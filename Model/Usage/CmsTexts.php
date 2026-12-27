<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Usage;

use Hryvinskyi\ContentSlider\Model\Store\Database;
use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * Reads the pages and blocks of the CMS from their tables, a hundred at a time
 *
 * Each part begins after the last id of the one before, so what is deleted meanwhile makes it miss nothing.
 */
class CmsTexts implements CmsTextsInterface
{
    private const PART = 100;
    private const TABLES = [
        PageKind::Page->value => ['cms_page', 'page_id'],
        PageKind::Block->value => ['cms_block', 'block_id'],
    ];

    /**
     * @param Database $database
     * @param ResourceConnection $resource
     */
    public function __construct(
        private readonly Database $database,
        private readonly ResourceConnection $resource
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAll(): iterable
    {
        foreach (PageKind::cases() as $kind) {
            $last = 0;
            do {
                $rows = $this->database->rows(
                    $this->ids($kind)
                        ->columns(['title', 'content'])
                        ->where(self::TABLES[$kind->value][1] . ' > ?', $last)
                        ->order('id')
                        ->limit(self::PART)
                );
                foreach ($rows as $row) {
                    $last = (int) ($row['id'] ?? 0);
                    yield [
                        'kind' => $kind,
                        'id' => $last,
                        'title' => $row['title'] ?? '',
                        'text' => $row['content'] ?? '',
                    ];
                }
            } while (count($rows) === self::PART);
        }
    }

    /**
     * Begin to read the pages or the blocks, with their ids
     *
     * @param PageKind $kind
     * @return Select
     */
    public function ids(PageKind $kind): Select
    {
        [$table, $id] = self::TABLES[$kind->value];

        return $this->database->connection()->select()->from($this->resource->getTableName($table), ['id' => $id]);
    }
}
