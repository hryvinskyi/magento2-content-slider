<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Document;

use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldKind;
use Hryvinskyi\ContentSliderApi\Api\Exception\InvalidDocumentException;

/**
 * Reads and writes the fields a slider adds to its items
 */
class OwnFieldForm
{
    /**
     * @param Members $members
     * @param SliderPartsInterface $parts
     */
    public function __construct(private readonly Members $members, private readonly SliderPartsInterface $parts)
    {
    }

    /**
     * Read the fields
     *
     * @param mixed $value
     * @param string $path
     * @return list<OwnFieldInterface>
     * @throws InvalidDocumentException
     */
    public function read(mixed $value, string $path): array
    {
        return $this->members->list($value, $path, $this->readField(...));
    }

    /**
     * Write the fields
     *
     * @param list<OwnFieldInterface> $fields
     * @return list<array{key: string, name: string, kind: string}>
     */
    public function write(array $fields): array
    {
        return array_map(static fn (OwnFieldInterface $field): array => [
            'key' => $field->getKey(),
            'name' => $field->getName(),
            'kind' => $field->getKind()->value,
        ], $fields);
    }

    /**
     * Read a field
     *
     * @param mixed $value
     * @param string $path
     * @return OwnFieldInterface
     * @throws InvalidDocumentException
     */
    private function readField(mixed $value, string $path): OwnFieldInterface
    {
        $field = $this->members->of($value, $path, ['key', 'name', 'kind']);
        $kind = $this->members->path($path, 'kind');

        return $this->parts->ownField(
            $this->members->text($field['key'], $this->members->path($path, 'key')),
            $this->members->text($field['name'], $this->members->path($path, 'name')),
            OwnFieldKind::tryFrom($this->members->text($field['kind'], $kind)) ?? $this->members->refuse($kind)
        );
    }
}
