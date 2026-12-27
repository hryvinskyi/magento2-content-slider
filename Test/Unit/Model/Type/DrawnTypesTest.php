<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Type;

use Hryvinskyi\ContentSlider\Test\Unit\Double\ShopTypes;
use Hryvinskyi\UiFormElements\Api\Settings\SettingInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingOptionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The five types as they are drawn: their tabs, their settings in order, and every word of them
 */
class DrawnTypesTest extends TestCase
{
    private const RATIOS = '21:9, 16:9, 3:2, 4:3, 1:1, 4:5, 3:4, 9:16';

    private const SCREENS = [
        'screens | Screens | select | The shop’s: phone, tablet, desktop; This slider’s own | shop',
        'tablet_from | Tablet starts at | number px | | 768',
        'desktop_from | Desktop starts at | number px | | 1200',
    ];
    private const SHADE = 'Shade over the picture | segmented | None; Under the text; All of it';
    private const SHADE_STRENGTH = 'shade_strength | Strength | range % 0-80/5 | | 35';
    private const PLAY = [
        'loop | After the last one, start again | switch | | on',
        'autoplay | Play by itself | switch | | off',
        'seconds | Each one stays for | number seconds 2-/0.5 | | 6',
        'pause | Pause button | fixed | | Always shown',
    ];
    private const EFFECT = 'effect | Change | segmented | Slide; Fade | slide';
    private const GAP = 'gap | Space between | segmented | None; S; M; L | medium';
    private const CARD = 'card | Draw products with | radio | The slider’s own item; The theme’s product card | own';
    private const TEXT_PLACE = 'text_place | The text goes | segmented | Under the picture; Over it | under';

    /**
     * @param string $code
     * @param string $words the name and the line under it
     * @param array<string,list<string>> $tabs the settings of each by its name
     * @return void
     */
    #[DataProvider('types')]
    public function testATypeHasItsSettingsInTheDrawnTabsAndOrder(string $code, string $words, array $tabs): void
    {
        $shop = new ShopTypes();
        $type = $shop->pool->get($code);
        $drawn = array_fill_keys(array_values($type->getTabs()), []);
        foreach ($shop->settings->describe($code, 0) as $setting) {
            $drawn[$type->getTabs()[$setting->getGroup()]][] = $this->line($setting);
        }

        self::assertSame($words, $type->getLabel() . ': ' . $type->getDescription());
        self::assertSame($tabs, $drawn);
    }

    /**
     * @return array<string,array{string,string,array<string,list<string>>}>
     */
    public static function types(): array
    {
        return [
            'slideshow' => [
                'slideshow',
                'Slideshow: One item at a time, over its picture. For the top of a page.',
                [
                    'Slideshow' => [
                        self::arrows('inside'),
                        self::arrowsOnHover('off'),
                        self::navigation('Dots; Pictures; 1 / 5; None', 'dots'),
                        self::EFFECT,
                        'slow_zoom | Slow zoom while it stands | switch | | off',
                        ...self::PLAY,
                    ],
                    'Media' => [
                        self::ratio('21:9 16:9 4:5'),
                        'shade | ' . self::SHADE . ' | gradient',
                        self::SHADE_STRENGTH,
                        ...self::SCREENS,
                    ],
                    'Content' => [
                        'position | Where the text stands | position | | middle-left',
                        'phone_text | On a phone | segmented | Under the picture; Over it | under',
                        'text_colour | Colour of the text | segmented | Dark; Light | dark',
                        'text_width | Width of the text | segmented | Narrow; Wide | narrow',
                        ...self::texts('large', 'on', 'on'),
                    ],
                    'General' => self::general('full'),
                ],
            ],
            'slider' => [
                'slider',
                'Slider: A row that scrolls, with several items in view.',
                [
                    'Slider' => [
                        self::columns('Items in view', '0.5', '4 3 1.3'),
                        self::GAP,
                        'step | An arrow moves by | segmented | One item; A full view | one',
                        self::arrows('outside'),
                        self::arrowsOnHover('off'),
                        self::navigation('Progress bar; Dots; None', 'none'),
                        ...self::PLAY,
                    ],
                    'Media' => [
                        self::ratio('4:5 4:5 4:5'),
                        'shade | ' . self::SHADE . ' | none',
                        self::SHADE_STRENGTH,
                        ...self::SCREENS,
                    ],
                    'Content' => [self::CARD, self::TEXT_PLACE, ...self::texts('small', 'off', 'off')],
                    'General' => self::general('content'),
                ],
            ],
            'slideset' => [
                'slideset',
                'Slideset: Sets of items that change together; visitors can filter by tag.',
                [
                    'Slideset' => [
                        self::columns('Items in view', '1', '4 2 2'),
                        self::GAP,
                        'filter | Let visitors filter by tag | switch | | on',
                        self::EFFECT,
                        self::arrows('outside'),
                        self::navigation('Dots; 1 / 3; None', 'dots'),
                        ...self::PLAY,
                    ],
                    'Media' => [
                        self::ratio('1:1 1:1 1:1'),
                        'shade | ' . self::SHADE . ' | none',
                        self::SHADE_STRENGTH,
                        ...self::SCREENS,
                    ],
                    'Content' => [self::CARD, self::TEXT_PLACE, ...self::texts('small', 'off', 'off')],
                    'General' => self::general('content'),
                ],
            ],
            'panel' => [
                'panel',
                'Slideshow Panel: The picture on one side, the text in a panel beside it.',
                [
                    'Panel' => [
                        'side | The text goes | segmented | Left; Right; Above; Below | right',
                        'share | The picture takes | segmented | Half; 60%; 70% | 60',
                        'panel | Panel | segmented | Plain; Tinted; Dark | cream',
                        self::arrows('inside'),
                        self::navigation('Dots; 1 / 5; None', 'dots'),
                        self::EFFECT,
                        ...self::PLAY,
                    ],
                    'Media' => [self::ratio('16:9 16:9 4:3'), ...self::SCREENS],
                    'Content' => self::texts('medium', 'on', 'on'),
                    'General' => self::general('content'),
                ],
            ],
            'grid slider' => [
                'gridslider',
                'Grid Slider: A grid where each item is a small slideshow of its own pictures.',
                [
                    'Grid' => [
                        self::columns('Columns', '1', '3 2 1'),
                        self::GAP,
                        self::arrows('inside'),
                        self::arrowsOnHover('on'),
                        self::navigation('Dots; None', 'dots'),
                        self::PLAY[0],
                    ],
                    'Media' => [self::ratio('1:1 1:1 1:1'), ...self::SCREENS],
                    'Content' => [self::CARD, ...self::texts('small', 'off', 'off')],
                    'General' => self::general('content'),
                ],
            ],
        ];
    }

    public function testTheTypesStandInTheDrawnOrder(): void
    {
        self::assertSame(
            ['slideshow', 'slider', 'slideset', 'panel', 'gridslider'],
            array_keys((new ShopTypes())->pool->getAll())
        );
    }

    public function testASettingHasTheDrawnSentencesBesideIt(): void
    {
        $written = [];
        foreach (['slideshow', 'slider', 'slideset', 'panel', 'gridslider'] as $type) {
            foreach ((new ShopTypes())->settings->describe($type, 0) as $setting) {
                foreach ($this->sentences($setting) as $of => $sentence) {
                    $written[$of][$type] = $sentence;
                }
            }
        }
        $sentences = [];
        foreach ($written as $of => $byType) {
            // Written once where every type with the setting says the same, and by the type where one of them does not
            $isShared = count(array_unique($byType)) === 1;
            foreach ($byType as $type => $sentence) {
                $sentences[$isShared ? $of : $type . ' ' . $of] = $sentence;
            }
        }
        $sentences = array_filter($sentences, static fn (string $sentence): bool => $sentence !== '');

        self::assertSame([
            'arrows_on_hover' => 'They always show on a touch screen and when reached from the keyboard.',
            'effect' => 'Visitors who ask their device for less motion get no movement either way.',
            'pause' => 'Anything that moves for more than five seconds needs a way to stop it. It also pauses under the'
                . ' pointer, while something in it has the focus, and in a background tab.',
            'ratio' => 'Pictures are cut to it around their focus point, once, when they are saved. The page asks for'
                . ' the size it shows.',
            'screens' => 'The shop’s screens are set once, in Settings.',
            'desktop_from' => 'Pictures of this slider are cut for these screens as well.',
            'text_colour' => 'An item with a very different picture can have its own.',
            'whole_link' => 'Off, only the button is.',
            'heading placeholder' => 'No heading',
            'label placeholder' => 'The heading, or the slider’s name',
            'label' => 'Read out when somebody reaches the slider.',
            'load_first' => 'The rest wait until they are about to come into view.',
            'engine library' => 'A library of 13 KB.',
            'css placeholder' => '.cs__title { letter-spacing: .02em }',
            'css' => 'Written for this slider only: a rule here never reaches the rest of the page.',
            'slider columns' => 'A half shows that there is more to scroll to.',
            'gridslider columns' => 'Every item is in view; each one turns its own pictures.',
            'card own' => 'Picture, title, price and badge, set below.',
            'card theme' => 'The same card as in a category, with swatches, stock and Add to Cart.',
            'filter' => 'Only tags that some item has are offered.',
            'side' => 'On a phone it is always below.',
        ], $sentences);
    }

    /**
     * Write a setting as one line: its code, name, control with the unit and the limits, options, and default
     *
     * @param SettingInterface $setting
     * @return string
     */
    private function line(SettingInterface $setting): string
    {
        $limits = $setting->getLimits();
        $isLimited = !in_array($setting->getCode(), ['tablet_from', 'desktop_from'], true) && $limits !== null;
        $default = $setting->getDefault();
        $values = is_array($default) ? implode(' ', array_map($this->word(...), $default)) : $this->word($default);

        return trim((string) preg_replace('/ +/', ' ', implode(' ', [
            $setting->getCode(),
            '|',
            $setting->getLabel(),
            '|',
            $setting->getKind(),
            $setting->isMonospace() ? 'code' : $setting->getSuffix(),
            $isLimited ? $limits->getLeast() . '-' . $limits->getMost() . '/' . $limits->getStep() : '',
            '|',
            implode($setting->getKind() === 'screen_choice' ? ', ' : '; ', array_map(
                static fn (SettingOptionInterface $option): string => $option->getLabel(),
                $setting->getOptions()
            )),
            '|',
            $values,
        ])));
    }

    /**
     * Write one value
     *
     * @param mixed $value
     * @return string
     */
    private function word(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'on' : 'off';
        }

        return is_scalar($value) ? (string) $value : '?';
    }

    /**
     * Get every sentence that stands beside a setting or an option, '' where there is none
     *
     * @param SettingInterface $setting
     * @return array<string,string>
     */
    private function sentences(SettingInterface $setting): array
    {
        $sentences = [
            $setting->getCode() . ' placeholder' => $setting->getPlaceholder(),
            $setting->getCode() => $setting->getHelp(),
        ];
        foreach ($setting->getOptions() as $option) {
            $sentences[$setting->getCode() . ' ' . $option->getValue()] = $option->getDescription()
                . $option->getNote();
        }

        return $sentences;
    }

    /**
     * @param string $default
     * @return string
     */
    private static function arrows(string $default): string
    {
        return 'arrows | Arrows | segmented | Inside; Outside; None | ' . $default;
    }

    /**
     * @param string $default
     * @return string
     */
    private static function arrowsOnHover(string $default): string
    {
        return 'arrows_on_hover | Show the arrows on hover only | switch | | ' . $default;
    }

    /**
     * @param string $options
     * @param string $default
     * @return string
     */
    private static function navigation(string $options, string $default): string
    {
        return sprintf('navigation | Navigation | segmented | %s | %s', $options, $default);
    }

    /**
     * @param string $label
     * @param string $step
     * @param string $default
     * @return string
     */
    private static function columns(string $label, string $step, string $default): string
    {
        return sprintf('columns | %s | screens 1-8/%s | | %s', $label, $step, $default);
    }

    /**
     * @param string $default
     * @return string
     */
    private static function ratio(string $default): string
    {
        return sprintf('ratio | Shape of the picture | screen_choice | %s | %s', self::RATIOS, $default);
    }

    /**
     * @param string $size
     * @param string $text
     * @param string $button
     * @return list<string>
     */
    private static function texts(string $size, string $text, string $button): array
    {
        return [
            'show_title | Title | switch | | on',
            'title_size | Size | segmented | S; M; L | ' . $size,
            'show_text | Text | switch | | ' . $text,
            'show_badge | Badge | switch | | on',
            'show_button | Button | switch | | ' . $button,
            'button_style | Looks like | segmented | Filled; Outline; Link | filled',
            'whole_link | The whole item is a link | switch | | on',
        ];
    }

    /**
     * @param string $width
     * @return list<string>
     */
    private static function general(string $width): array
    {
        return [
            'width | Width | segmented | Full window; Page content | ' . $width,
            'heading | Heading above | text | |',
            'label | Name for screen readers | text | |',
            'load_first | Load at once | select | The first item; The first two items;'
                . ' Nothing: it is further down the page | 1',
            'engine | Moved by | select | The shop’s setting: Built-in; Built-in; Library; Small | shop',
            'css_class | CSS class | text code | |',
            'css | CSS of its own | css code | |',
        ];
    }
}
