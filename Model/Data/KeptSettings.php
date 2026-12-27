<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\KeptSettingsInterface;

/**
 * Settings kept as the JSON they were given as
 *
 * They stay a text on their way through the container: it takes an array with a key `argument` or `instance` for a
 * piece of its configuration, and a setting may have any name.
 */
class KeptSettings implements KeptSettingsInterface
{
    /**
     * @param string $code
     * @param string $json
     * @throws \InvalidArgumentException when it is not a JSON object
     */
    public function __construct(private readonly string $code, private string $json)
    {
        if (!json_decode($json) instanceof \stdClass) {
            throw new \InvalidArgumentException('Settings are a JSON object.');
        }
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
    public function getValues(): array
    {
        $values = [];
        foreach ((array) json_decode($this->json, true) as $code => $value) {
            $values[(string) $code] = $value;
        }

        return $values;
    }

    /**
     * @inheritDoc
     */
    public function getJson(): string
    {
        return $this->json;
    }

    /**
     * Get the same with some values changed
     *
     * @param array<string,mixed> $values
     * @return static
     */
    public function withValues(array $values): static
    {
        $settings = json_decode($this->json);
        if (!$settings instanceof \stdClass) {
            throw new \LogicException('Settings are a JSON object.');
        }
        foreach ($values as $code => $value) {
            $settings->{$code} = $value;
        }
        $changed = clone $this;
        $changed->json = json_encode(
            $settings,
            JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        return $changed;
    }
}
