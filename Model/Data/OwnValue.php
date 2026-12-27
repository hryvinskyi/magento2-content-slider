<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldKind;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnValueInterface;

/**
 * A value in the form the kind of its field has
 */
class OwnValue implements OwnValueInterface
{
    /**
     * @var string|bool|list<string>
     */
    private string|bool|array $value;

    /**
     * @param string $key
     * @param OwnFieldKind $kind
     * @param mixed $value
     * @throws \InvalidArgumentException when the kind has no such value
     */
    public function __construct(
        private readonly string $key,
        private readonly OwnFieldKind $kind,
        mixed $value
    ) {
        $this->value = match ($kind) {
            OwnFieldKind::Switch => is_bool($value) ? $value : $this->refuse(),
            OwnFieldKind::Tags => $this->words($value),
            OwnFieldKind::Text, OwnFieldKind::Long, OwnFieldKind::Picture => is_string($value)
                ? $value
                : $this->refuse(),
        };
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * @inheritDoc
     */
    public function getKind(): OwnFieldKind
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getValue(): string|bool|array
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function getFiles(): array
    {
        return $this->textOf(OwnFieldKind::Picture);
    }

    /**
     * @inheritDoc
     */
    public function withAddresses(array $addresses): static
    {
        return $this->with(OwnFieldKind::Picture, static fn (string $path): string => $addresses[$path] ?? $path);
    }

    /**
     * @inheritDoc
     */
    public function getMarkupTexts(): array
    {
        return $this->textOf(OwnFieldKind::Long);
    }

    /**
     * @inheritDoc
     */
    public function withMarkupTexts(\Closure $change): static
    {
        return $this->with(OwnFieldKind::Long, $change);
    }

    /**
     * Get the text of a field of one kind
     *
     * @param OwnFieldKind $kind
     * @return list<string> empty for a field of another kind and for an empty text
     */
    private function textOf(OwnFieldKind $kind): array
    {
        return $this->kind === $kind && is_string($this->value) && $this->value !== '' ? [$this->value] : [];
    }

    /**
     * Get the value with its text changed when the field is of one kind
     *
     * @param OwnFieldKind $kind
     * @param \Closure(string):string $change
     * @return static
     */
    private function with(OwnFieldKind $kind, \Closure $change): static
    {
        $changed = clone $this;
        foreach ($this->textOf($kind) as $text) {
            $changed->value = $change($text);
        }

        return $changed;
    }

    /**
     * Get a list of words
     *
     * @param mixed $value
     * @return list<string>
     */
    private function words(mixed $value): array
    {
        $words = [];
        foreach (is_array($value) && array_is_list($value) ? $value : $this->refuse() as $word) {
            $words[] = is_string($word) ? $word : $this->refuse();
        }

        return $words;
    }

    /**
     * Refuse a value
     *
     * @return never
     */
    private function refuse(): never
    {
        throw new \InvalidArgumentException(sprintf('A field of the kind "%s" has no such value.', $this->kind->value));
    }
}
