<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Rule;

use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\ProblemFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRuleInterface;

/**
 * Every own field has a name, and a key a template can print it by
 */
class OwnFieldsRule implements SliderRuleInterface
{
    private const KEY = '~^[a-z0-9_]+$~D';

    /**
     * @param ProblemFactoryInterface $problems
     */
    public function __construct(private readonly ProblemFactoryInterface $problems)
    {
    }

    /**
     * @inheritDoc
     */
    public function check(SliderInterface $slider, ?SliderInterface $stored): array
    {
        $problems = [];
        $keys = [];
        foreach ($slider->getOwnFields() as $position => $field) {
            $path = 'fields.' . $position;
            if (trim($field->getName()) === '') {
                $problems[] = $this->problems->problem(
                    'field_name_missing',
                    $path . '.name',
                    (string) __('Give the field a name.')
                );
            }
            $key = $this->checkKey($field->getKey(), $path . '.key', $keys);
            if ($key !== null) {
                $problems[] = $key;
            }
            $keys[] = $field->getKey();
        }

        return $problems;
    }

    /**
     * Check a key
     *
     * @param string $key
     * @param string $path
     * @param list<string> $before the keys of the fields above
     * @return ProblemInterface|null
     */
    private function checkKey(string $key, string $path, array $before): ?ProblemInterface
    {
        if (preg_match(self::KEY, $key) !== 1) {
            return $this->problems->problem(
                'field_key',
                $path,
                (string) __('A key holds only small Latin letters, digits and “_”.')
            );
        }

        return !in_array($key, $before, true) ? null : $this->problems->problem(
            'field_key_taken',
            $path,
            (string) __('Two fields have the key “%1”.', $key)
        );
    }
}
