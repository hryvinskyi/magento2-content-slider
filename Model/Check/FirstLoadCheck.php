<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\PicturesInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLayout;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\ContentSliderApi\Api\PictureFactsInterface;

/**
 * How much a visitor loads before the slider moves
 *
 * In a row that is every picture that is in view, also in part.
 */
class FirstLoadCheck implements CheckInterface
{
    private const KILOBYTE = 1024;
    private const FORMAT_NAMES = ['avif' => 'AVIF', 'webp' => 'WebP'];

    /**
     * @param PictureFactsInterface $pictures
     * @param PicturesInterface $formats
     * @param CheckResultFactoryInterface $results
     */
    public function __construct(
        private readonly PictureFactsInterface $pictures,
        private readonly PicturesInterface $formats,
        private readonly CheckResultFactoryInterface $results
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(CheckSubjectInterface $subject): array
    {
        $settings = $subject->getSettings();
        $atOnce = array_key_exists(SettingCodeInterface::LOAD_FIRST, $settings->getAll())
            ? (int) $settings->getText(SettingCodeInterface::LOAD_FIRST)
            : 1;
        $isRow = $subject->getType()->getLayout() === ItemLayout::Row;
        $first = array_slice(
            $subject->getPictures(),
            0,
            max(1, $atOnce, $isRow ? $this->getColumns($subject) : 1)
        );
        if ($first === []) {
            return [];
        }
        if ($atOnce === 0) {
            return [$this->results->result(
                'first_load',
                CheckTone::Fine,
                (string) __('Nothing loads before it is near'),
                (string) __('Right for a slider further down the page.')
            )];
        }
        $bytes = $this->pictures->getWeight($subject, $first);

        return $bytes === null ? [] : [$this->say(
            max(1, (int) round($bytes / self::KILOBYTE)),
            $isRow,
            $atOnce
        )];
    }

    /**
     * Get how many items of a row are in view, those in part included
     *
     * @param CheckSubjectInterface $subject
     * @return int
     */
    private function getColumns(CheckSubjectInterface $subject): int
    {
        $settings = $subject->getSettings();

        return !array_key_exists(SettingCodeInterface::COLUMNS, $settings->getAll())
            ? 1
            : (int) ceil($settings->getNumberFor(SettingCodeInterface::COLUMNS, $subject->getScreen()));
    }

    /**
     * Say how much it is
     *
     * @param int $kilobytes
     * @param bool $isRow
     * @param int $atOnce
     * @return CheckResultInterface
     */
    private function say(int $kilobytes, bool $isRow, int $atOnce): CheckResultInterface
    {
        $ofItems = $atOnce === 1
            ? __('The first item loads about %1 KB', $kilobytes)
            : __('The first items load about %1 KB', $kilobytes);
        $format = array_key_first($this->formats->getQualities());

        return $this->results->result(
            'first_load',
            CheckTone::Fine,
            (string) ($isRow ? __('The first view loads about %1 KB', $kilobytes) : $ofItems),
            $format === null
                ? (string) __(
                    'Asked for early because it is likely the largest thing on the page. The rest wait.'
                )
                : (string) __(
                    'As %1, asked for early because it is likely the largest thing on the page. The rest wait.',
                    self::FORMAT_NAMES[$format] ?? strtoupper($format)
                )
        );
    }
}
