<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Document;

use Hryvinskyi\ContentSliderApi\Api\Exception\InvalidDocumentException;

/**
 * Reads the members of a decoded JSON document and guesses nothing
 *
 * A member that is absent, unknown or of another form is refused with the path to it, such as `items.2.from`.
 */
class Members
{
    /**
     * What a path inside the media directory never has: a step to another folder, an empty one, a slash in front, the
     * colon of a scheme, a backslash or a control character
     */
    private const OUTSIDE = '~(?:^|/)\.{1,2}(?:/|$)|//|^/|/$|[:\\\\\x00-\x1f\x7f]~';

    /**
     * Refuse a document
     *
     * @param string $path
     * @param \Exception|null $cause
     * @return never
     * @throws InvalidDocumentException
     */
    public function refuse(string $path, ?\Exception $cause = null): never
    {
        throw new InvalidDocumentException(
            $path === '' ? __('This is not a slider.') : __('This is not a slider: “%1” cannot be read.', $path),
            $path,
            $cause
        );
    }

    /**
     * Get the path to a member
     *
     * @param string $path to the object or the list it is in
     * @param string|int $name
     * @return string
     */
    public function path(string $path, string|int $name): string
    {
        return $path === '' ? (string) $name : $path . '.' . $name;
    }

    /**
     * Read an object that has these members and no others
     *
     * @param mixed $value
     * @param string $path
     * @param list<string> $names
     * @return array<string,mixed>
     * @throws InvalidDocumentException
     */
    public function of(mixed $value, string $path, array $names): array
    {
        if (!$value instanceof \stdClass) {
            $this->refuse($path);
        }
        $members = [];
        foreach (get_object_vars($value) as $name => $member) {
            $members[(string) $name] = $member;
        }
        $odd = [...array_diff(array_keys($members), $names), ...array_diff($names, array_keys($members))];
        if ($odd !== []) {
            $this->refuse($this->path($path, $odd[0]));
        }

        return $members;
    }

    /**
     * Read a text
     *
     * @param mixed $value
     * @param string $path
     * @return string
     * @throws InvalidDocumentException
     */
    public function text(mixed $value, string $path): string
    {
        return is_string($value) ? $value : $this->refuse($path);
    }

    /**
     * Read a code: a text that is not empty
     *
     * @param mixed $value
     * @param string $path
     * @return string
     * @throws InvalidDocumentException
     */
    public function code(mixed $value, string $path): string
    {
        return is_string($value) && $value !== '' ? $value : $this->refuse($path);
    }

    /**
     * Read a yes or a no
     *
     * @param mixed $value
     * @param string $path
     * @return bool
     * @throws InvalidDocumentException
     */
    public function flag(mixed $value, string $path): bool
    {
        return is_bool($value) ? $value : $this->refuse($path);
    }

    /**
     * Read a whole number that is not below zero
     *
     * @param mixed $value
     * @param string $path
     * @return int
     * @throws InvalidDocumentException
     */
    public function whole(mixed $value, string $path): int
    {
        return is_int($value) && $value >= 0 ? $value : $this->refuse($path);
    }

    /**
     * Read the path of a file inside the media directory
     *
     * @param mixed $value
     * @param string $path
     * @return string
     * @throws InvalidDocumentException
     */
    public function file(mixed $value, string $path): string
    {
        $file = $this->code($value, $path);

        return preg_match(self::OUTSIDE, $file) === 1 ? $this->refuse($path) : $file;
    }

    /**
     * Read a value that may be null
     *
     * @template T
     * @param mixed $value
     * @param string $path
     * @param \Closure(mixed,string):T $read
     * @return T|null
     */
    public function optional(mixed $value, string $path, \Closure $read): mixed
    {
        return $value === null ? null : $read($value, $path);
    }

    /**
     * Read a list
     *
     * @template T
     * @param mixed $value
     * @param string $path
     * @param \Closure(mixed,string):T $read reads one of the list
     * @return list<T>
     * @throws InvalidDocumentException
     */
    public function list(mixed $value, string $path, \Closure $read): array
    {
        $list = [];
        foreach (is_array($value) ? array_values($value) : $this->refuse($path) as $position => $one) {
            $list[] = $read($one, $this->path($path, $position));
        }

        return $list;
    }

    /**
     * Read a list in which nothing stands twice
     *
     * @template T
     * @param mixed $value
     * @param string $path
     * @param \Closure(mixed,string):T $read
     * @param \Closure(T):(int|string|null) $identity what tells one from another; null when nothing does
     * @param string $member the member the identity is in, '' when it is all of it
     * @return list<T>
     * @throws InvalidDocumentException
     */
    public function distinct(
        mixed $value,
        string $path,
        \Closure $read,
        \Closure $identity,
        string $member = ''
    ): array {
        $list = $this->list($value, $path, $read);
        $known = [];
        foreach ($list as $position => $one) {
            $key = $identity($one);
            if ($key !== null && isset($known[$key])) {
                $place = $this->path($path, $position);
                $this->refuse($member === '' ? $place : $this->path($place, $member));
            }
            $known[$key ?? ''] = $key !== null;
        }

        return $list;
    }

    /**
     * Read ids, each once
     *
     * @param mixed $value
     * @param string $path
     * @return list<int>
     * @throws InvalidDocumentException
     */
    public function ids(mixed $value, string $path): array
    {
        return $this->distinct($value, $path, $this->whole(...), static fn (int $id): int => $id);
    }

    /**
     * Create a value, and refuse the document when it cannot be one
     *
     * @template T
     * @param string $path
     * @param \Closure():T $create
     * @return T
     * @throws InvalidDocumentException
     */
    public function value(string $path, \Closure $create): mixed
    {
        try {
            return $create();
        } catch (\InvalidArgumentException $fault) {
            $this->refuse($path, $fault);
        }
    }
}
