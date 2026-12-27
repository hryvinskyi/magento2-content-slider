<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;

/**
 * A picture with the ones that stand in for it
 */
class ItemPicture implements ItemPictureInterface
{
    /**
     * @param string $path
     * @param int $pointX
     * @param int $pointY
     * @param string $description
     * @param string|null $tabletPath
     * @param string|null $phonePath
     * @throws \InvalidArgumentException when the point is not on the picture
     */
    public function __construct(
        private string $path,
        private readonly int $pointX,
        private readonly int $pointY,
        private readonly string $description,
        private ?string $tabletPath = null,
        private ?string $phonePath = null
    ) {
        if (min($pointX, $pointY) < 0 || max($pointX, $pointY) > 100) {
            throw new \InvalidArgumentException('The point is given in percent of the picture.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @inheritDoc
     */
    public function getPointX(): int
    {
        return $this->pointX;
    }

    /**
     * @inheritDoc
     */
    public function getPointY(): int
    {
        return $this->pointY;
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @inheritDoc
     */
    public function getTabletPath(): ?string
    {
        return $this->tabletPath;
    }

    /**
     * @inheritDoc
     */
    public function getPhonePath(): ?string
    {
        return $this->phonePath;
    }

    /**
     * @inheritDoc
     */
    public function getFiles(): array
    {
        $files = array_filter(
            [$this->path, $this->tabletPath, $this->phonePath],
            static fn (?string $path): bool => $path !== null
        );

        return array_values(array_unique($files));
    }

    /**
     * @inheritDoc
     */
    public function withAddresses(array $addresses): static
    {
        $moved = clone $this;
        $moved->path = $addresses[$this->path] ?? $this->path;
        $moved->tabletPath = $addresses[$this->tabletPath ?? ''] ?? $this->tabletPath;
        $moved->phonePath = $addresses[$this->phonePath ?? ''] ?? $this->phonePath;

        return $moved;
    }
}
