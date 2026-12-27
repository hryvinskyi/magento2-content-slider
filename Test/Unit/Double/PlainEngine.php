<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\Carousel\Api\EngineInterface;

/**
 * An engine that says about itself what it is given
 */
class PlainEngine implements EngineInterface
{
    /**
     * @param string $code
     * @param string $label
     * @param list<EngineInterface::FEATURE_*> $features
     * @param list<string> $files
     * @param string $note
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        private readonly array $features = [],
        private readonly array $files = [],
        private readonly string $note = ''
    ) {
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
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getFeatures(): array
    {
        return $this->features;
    }

    /**
     * @inheritDoc
     */
    public function getScripts(): array
    {
        return $this->files;
    }

    /**
     * @inheritDoc
     */
    public function getModules(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getStyles(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getNote(): string
    {
        return $this->note;
    }

    /**
     * @inheritDoc
     */
    public function getStateLine(): string
    {
        return '';
    }
}
