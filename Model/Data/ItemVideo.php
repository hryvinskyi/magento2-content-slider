<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ItemVideoInterface;

/**
 * A video of the shop or of another host
 */
class ItemVideo implements ItemVideoInterface
{
    private const FILE = '~\.(?:mp4|webm)$~Di';

    /**
     * What an address of another host has and a path inside the media directory never does
     */
    private const ELSEWHERE = '~:|//~';

    /**
     * @param string $address
     * @param bool $playsByItself
     * @param string|null $stillPath
     */
    public function __construct(
        private string $address,
        private readonly bool $playsByItself,
        private ?string $stillPath = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAddress(): string
    {
        return $this->address;
    }

    /**
     * @inheritDoc
     */
    public function isFile(): bool
    {
        return preg_match(self::FILE, $this->address) === 1 && preg_match(self::ELSEWHERE, $this->address) !== 1;
    }

    /**
     * @inheritDoc
     */
    public function playsByItself(): bool
    {
        return $this->playsByItself;
    }

    /**
     * @inheritDoc
     */
    public function getStillPath(): ?string
    {
        return $this->stillPath;
    }

    /**
     * @inheritDoc
     */
    public function getFiles(): array
    {
        $files = $this->isFile() ? [$this->address] : [];

        return $this->stillPath === null ? $files : [...$files, $this->stillPath];
    }

    /**
     * @inheritDoc
     */
    public function withAddresses(array $addresses): static
    {
        $moved = clone $this;
        $moved->address = $this->isFile() ? $addresses[$this->address] ?? $this->address : $this->address;
        $moved->stillPath = $addresses[$this->stillPath ?? ''] ?? $this->stillPath;

        return $moved;
    }
}
