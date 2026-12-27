<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Document;

use Hryvinskyi\ContentProvider\Api\Exception\MappingRefusedException;
use Hryvinskyi\ContentProvider\Api\FieldMappingFormInterface;
use Hryvinskyi\ContentProvider\Api\FieldMappingInterface;
use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSettingsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSourceInterface;
use Hryvinskyi\ContentSliderApi\Api\Exception\InvalidDocumentException;

/**
 * The form of what a slider keeps for its sources and types
 *
 * Settings go through as they are, down to the difference between an empty object and an empty list: the module that
 * understands them may not be installed.
 */
class KeptForm
{
    private const CODE = 'code';
    private const SETTINGS = 'settings';
    private const MAPPING = 'mapping';

    /**
     * How the document of a slider is written
     */
    public const JSON = JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES;

    /**
     * @param Members $members
     * @param SliderPartsInterface $parts
     * @param FieldMappingFormInterface $mappings
     */
    public function __construct(
        private readonly Members $members,
        private readonly SliderPartsInterface $parts,
        private readonly FieldMappingFormInterface $mappings
    ) {
    }

    /**
     * Read the types
     *
     * @param mixed $value
     * @param string $path
     * @return list<KeptSettingsInterface>
     * @throws InvalidDocumentException
     */
    public function readTypes(mixed $value, string $path): array
    {
        return $this->members->distinct($value, $path, $this->readType(...), $this->codeOf(...), self::CODE);
    }

    /**
     * Read the sources
     *
     * @param mixed $value
     * @param string $path
     * @return list<KeptSourceInterface>
     * @throws InvalidDocumentException
     */
    public function readSources(mixed $value, string $path): array
    {
        return $this->members->distinct($value, $path, $this->readSource(...), $this->codeOf(...), self::CODE);
    }

    /**
     * Write a type
     *
     * @param KeptSettingsInterface $type
     * @return array{code: string, settings: mixed}
     */
    public function writeType(KeptSettingsInterface $type): array
    {
        return [self::CODE => $type->getCode(), self::SETTINGS => json_decode($type->getJson())];
    }

    /**
     * Write a source
     *
     * @param KeptSourceInterface $source
     * @return array{code: string, settings: mixed, mapping: array<string,mixed>|null}
     */
    public function writeSource(KeptSourceInterface $source): array
    {
        $mapping = $source->getMapping();

        return $this->writeType($source) + [
            self::MAPPING => $mapping === null ? null : $this->mappings->write($mapping),
        ];
    }

    /**
     * Get what tells one kept thing from another
     *
     * @param KeptSettingsInterface $settings
     * @return string
     */
    private function codeOf(KeptSettingsInterface $settings): string
    {
        return $settings->getCode();
    }

    /**
     * Read a type
     *
     * @param mixed $value
     * @param string $path
     * @return KeptSettingsInterface
     * @throws InvalidDocumentException
     */
    private function readType(mixed $value, string $path): KeptSettingsInterface
    {
        $members = $this->members->of($value, $path, [self::CODE, self::SETTINGS]);
        [$code, $settings] = $this->readKept($members, $path);

        return $this->parts->settings($code, $settings);
    }

    /**
     * Read a source
     *
     * @param mixed $value
     * @param string $path
     * @return KeptSourceInterface
     * @throws InvalidDocumentException
     */
    private function readSource(mixed $value, string $path): KeptSourceInterface
    {
        $members = $this->members->of($value, $path, [self::CODE, self::SETTINGS, self::MAPPING]);
        [$code, $settings] = $this->readKept($members, $path);

        return $this->parts->source(
            $code,
            $settings,
            $this->members->optional(
                $members[self::MAPPING],
                $this->members->path($path, self::MAPPING),
                $this->readMapping(...)
            )
        );
    }

    /**
     * Read a code and the settings under it
     *
     * @param array<string,mixed> $members
     * @param string $path
     * @return array{string,string} the code, and the settings as JSON
     * @throws InvalidDocumentException
     */
    private function readKept(array $members, string $path): array
    {
        $settings = $members[self::SETTINGS] ?? null;
        if (!$settings instanceof \stdClass) {
            $this->members->refuse($this->members->path($path, self::SETTINGS));
        }

        return [
            $this->members->code($members[self::CODE] ?? null, $this->members->path($path, self::CODE)),
            json_encode($settings, self::JSON),
        ];
    }

    /**
     * Read a mapping
     *
     * @param mixed $value
     * @param string $path
     * @return FieldMappingInterface
     * @throws InvalidDocumentException
     */
    private function readMapping(mixed $value, string $path): FieldMappingInterface
    {
        $form = json_decode(json_encode($value, self::JSON), true);
        try {
            return $this->mappings->read(is_array($form) ? $form : []);
        } catch (MappingRefusedException $refusal) {
            $this->members->refuse($path, $refusal);
        }
    }
}
