<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckAction;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\Shade;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\TextColour;
use Hryvinskyi\ContentSliderApi\Api\PictureFactsInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;

/**
 * A title over its picture can be read
 *
 * A picture that is shaded as a whole is left to the person who chose so.
 */
class ContrastCheck implements CheckInterface
{
    /**
     * How much stronger the shade under the text is on a phone, where the text takes more of the picture
     */
    private const ON_PHONE = 1.6;

    /**
     * The settings of a type that can write over a picture
     */
    private const SETTINGS = [
        SettingCodeInterface::POSITION,
        SettingCodeInterface::PHONE_TEXT,
        SettingCodeInterface::TEXT_COLOUR,
        SettingCodeInterface::SHADE,
        SettingCodeInterface::SHADE_STRENGTH,
    ];

    /**
     * @param PictureFactsInterface $pictures
     * @param Contrast $contrast
     * @param ItemFindings $items
     */
    public function __construct(
        private readonly PictureFactsInterface $pictures,
        private readonly Contrast $contrast,
        private readonly ItemFindings $items
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(CheckSubjectInterface $subject): array
    {
        if (!$this->isOverPicture($subject)) {
            return [];
        }
        foreach ($subject->getOwnItems() as $number => $item) {
            $result = $this->checkItem($subject, $item, $number);
            if ($result !== null) {
                return [$result];
            }
        }

        return [];
    }

    /**
     * Whether the type writes over the picture on this screen
     *
     * @param CheckSubjectInterface $subject
     * @return bool
     */
    private function isOverPicture(CheckSubjectInterface $subject): bool
    {
        $settings = $subject->getSettings();

        return array_diff(self::SETTINGS, array_keys($settings->getAll())) === []
            && ($subject->getScreen() !== Screen::Phone
                || $settings->getText(SettingCodeInterface::PHONE_TEXT) === 'over');
    }

    /**
     * Check the title of one item
     *
     * @param CheckSubjectInterface $subject
     * @param SliderItemInterface $item
     * @param int $number
     * @return CheckResultInterface|null
     */
    private function checkItem(
        CheckSubjectInterface $subject,
        SliderItemInterface $item,
        int $number
    ): ?CheckResultInterface {
        $settings = $subject->getSettings();
        $look = $item->getLook();
        $shade = $look->getShade() ?? Shade::from($settings->getText(SettingCodeInterface::SHADE));
        $hasTitle = trim($item->getTitle()->forStore($subject->getStoreId())) !== '';
        if (!$hasTitle || $item->getPicture() === null || $shade === Shade::Full) {
            return null;
        }
        $light = $this->pictures->getLightUnderText($subject, $item);
        if ($light === null) {
            return null;
        }

        $strength = $shade === Shade::None ? 0.0 : min(1.0, ($subject->getScreen() === Screen::Phone
            ? self::ON_PHONE
            : 1.0) * ($look->getShadeStrength() ?? $settings->getNumber(SettingCodeInterface::SHADE_STRENGTH)) / 100);
        $colour = $look->getTextColour() ?? TextColour::from($settings->getText(SettingCodeInterface::TEXT_COLOUR));
        $contrast = $this->contrast->measure($colour, $light, $strength);
        if ($contrast >= Contrast::LEAST) {
            return null;
        }
        $other = $colour === TextColour::Dark ? TextColour::Light : TextColour::Dark;

        return $this->warn(
            $this->items->getName($item, $number, $subject->getStoreId()),
            $number,
            $colour,
            $contrast,
            $this->contrast->measure($other, $light, $strength) >= Contrast::LEAST
        );
    }

    /**
     * Warn about a title
     *
     * @param string $name
     * @param int $number
     * @param TextColour $colour
     * @param float $contrast
     * @param bool $isOtherBetter whether the other colour can be read
     * @return CheckResultInterface
     */
    private function warn(
        string $name,
        int $number,
        TextColour $colour,
        float $contrast,
        bool $isOtherBetter
    ): CheckResultInterface {
        $isDark = $colour === TextColour::Dark;
        $title = (string) __('“%1” is hard to read', $name);
        $measured = number_format(floor($contrast * 10) / 10, 1, '.', '');
        $text = $isDark
            ? (string) __(
                'Dark text on a dark picture: a contrast of %1 : 1 where 3 : 1 is the least for a title of this size.',
                $measured
            )
            : (string) __(
                'Light text on a light picture: a contrast of %1 : 1 where 3 : 1 is the least for a title of this'
                . ' size.',
                $measured
            );
        if (!$isOtherBetter) {
            return $this->items->warn('contrast', $title, $text, $number, 'look.colour');
        }

        return $this->items->warnWith(
            'contrast',
            $title,
            $text,
            $number,
            'look.colour',
            $isDark ? CheckAction::UseLightText : CheckAction::UseDarkText,
            $isDark
                ? (string) __('Use light text for this item')
                : (string) __('Use dark text for this item')
        );
    }
}
