<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Document;

use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;
use Hryvinskyi\ContentSliderApi\Api\Exception\InvalidDocumentException;

/**
 * The form of a text that may differ by store view
 */
class TextForm
{
    /**
     * @param Members $members
     * @param SliderPartsInterface $parts
     */
    public function __construct(private readonly Members $members, private readonly SliderPartsInterface $parts)
    {
    }

    /**
     * Read a text
     *
     * @param mixed $value
     * @param string $path
     * @return StoreTextInterface
     * @throws InvalidDocumentException
     */
    public function read(mixed $value, string $path): StoreTextInterface
    {
        $members = $this->members->of($value, $path, ['shared', 'own']);
        $rows = $this->members->distinct(
            $members['own'],
            $this->members->path($path, 'own'),
            $this->readRow(...),
            static fn (array $row): int => $row[0],
            'store'
        );

        return $this->parts->text(
            $this->members->text($members['shared'], $this->members->path($path, 'shared')),
            array_column($rows, 1, 0)
        );
    }

    /**
     * Write a text
     *
     * @param StoreTextInterface $text
     * @return array{shared: string, own: list<array{store: int, text: string}>}
     */
    public function write(StoreTextInterface $text): array
    {
        $rows = [];
        foreach ($text->getOwn() as $storeId => $own) {
            $rows[] = ['store' => $storeId, 'text' => $own];
        }

        return ['shared' => $text->getShared(), 'own' => $rows];
    }

    /**
     * Read the text of one store view
     *
     * @param mixed $value
     * @param string $path
     * @return array{int,string}
     * @throws InvalidDocumentException
     */
    private function readRow(mixed $value, string $path): array
    {
        $row = $this->members->of($value, $path, ['store', 'text']);
        $store = $this->members->path($path, 'store');
        $storeId = $this->members->whole($row['store'], $store);

        return [
            $storeId === 0 ? $this->members->refuse($store) : $storeId,
            $this->members->text($row['text'], $this->members->path($path, 'text')),
        ];
    }
}
