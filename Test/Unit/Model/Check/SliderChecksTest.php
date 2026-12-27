<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Check;

use Hryvinskyi\ContentProvider\Api\Data\SourceFieldInterface;
use Hryvinskyi\ContentSlider\Test\Unit\Double\CheckedShop;
use Hryvinskyi\ContentSlider\Test\Unit\Double\FoundItems;
use Hryvinskyi\ContentSlider\Test\Unit\Double\KnownPictures;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSliderApi\Api\Config\PicturesInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a person who edits a slider is told about it, on 26 November 2026
 */
class SliderChecksTest extends TestCase
{
    private const OPEN = 'open_item = Open it';
    private const DARK = ['darkest' => 0.01, 'brightest' => 0.02];
    private const STILL = '+ Nothing moves by itself / So nothing needs a pause button.';
    private const LINKS = '+ Every button leads somewhere / Categories, products and pages are checked as you edit,'
        . ' addresses outside the shop once a night.';

    public function testWarningsComeFirstAndTheRestKeepsItsOrder(): void
    {
        $shop = $this->shop(new KnownPictures(['dusk.jpg' => 1600], ['dusk.jpg' => self::DARK], ['dusk.jpg' => 98304]));

        self::assertSame([
            '! “Dusk” is hard to read / Dark text on a dark picture: a contrast of 2.8 : 1 where 3 : 1 is the least for'
                . ' a title of this size. / 1 look.colour: use_light_text = Use light text for this item',
            '! The picture of “Dusk” is small / 1600 px wide. Across a full window it needs 1920, twice that on a sharp'
                . ' screen. / 1 picture.path: ' . self::OPEN,
            '! A picture says nothing to a screen reader / “Dusk” has no line for what its picture shows.'
                . ' / 1 picture.shows: ' . self::OPEN,
            self::LINKS,
            '+ One item waits for its day / “Gifts” comes on 1 Dec. Change the date above the preview to see it.',
            self::STILL,
            '+ The first item loads about 96 KB / As AVIF, asked for early because it is likely the largest thing on'
                . ' the page. The rest wait.',
        ], $shop->check(['items' => [
            self::item('Dusk', ['picture' => Documents::picture('dusk.jpg')]),
            self::item('Gifts', ['from' => '2026-12-01']),
        ]]));
    }

    public function testASliderWithoutItemsOfItsOwnHasNothingToCheck(): void
    {
        self::assertSame([], $this->shop()->check([]));
    }

    public function testATypeThatIsNotInstalledHasNothingToCheck(): void
    {
        self::assertSame([], $this->shop()->check(['type' => 'gone', 'items' => [self::item('Dusk')]]));
    }

    public function testWithoutAMeasureOfPicturesNothingIsSaidAboutTheirLightSizeAndWeight(): void
    {
        self::assertSame(
            [self::LINKS, self::STILL],
            $this->shop()->check(['items' => [self::pictured('Dusk', 'dusk.jpg')]])
        );
    }

    /**
     * @param array<string,mixed> $settings of the type
     * @param array<string,mixed> $look of the item
     * @param array{darkest: float, brightest: float} $light
     * @param Screen $screen
     * @param list<string> $expected
     * @param string $type
     * @return void
     */
    #[DataProvider('contrasts')]
    public function testTextIsMeasuredAgainstThePictureUnderIt(
        array $settings,
        array $look,
        array $light,
        Screen $screen,
        array $expected,
        string $type = 'slideshow'
    ): void {
        $lines = $this->shop(new KnownPictures([], ['dusk.jpg' => $light]))->check([
            'type' => $type,
            'types' => [['code' => $type, 'settings' => ['load_first' => '1'] + $settings]],
            'items' => [self::pictured('Dusk', 'dusk.jpg', ['look' => array_replace(
                ['position' => null, 'colour' => null, 'shade' => null, 'strength' => null],
                $look
            )])],
        ], $screen);

        self::assertSame($expected, self::about('hard to read', $lines));
    }

    /**
     * @return array<string,array{0: array<string,mixed>, 1: array<string,mixed>, 2: array{darkest: float,
     *     brightest: float}, 3: Screen, 4: list<string>, 5?: string}>
     */
    public static function contrasts(): array
    {
        $dark = static fn (string $contrast, string $action): array => ['! “Dusk” is hard to read / Dark text on a dark'
            . ' picture: a contrast of ' . $contrast . ' : 1 where 3 : 1 is the least for a title of this size.'
            . ' / 1 look.colour: ' . $action];
        $light = static fn (string $contrast, string $action): array => ['! “Dusk” is hard to read / Light text on a'
            . ' light picture: a contrast of ' . $contrast . ' : 1 where 3 : 1 is the least for a title of this size.'
            . ' / 1 look.colour: ' . $action];
        $useLight = 'use_light_text = Use light text for this item';
        $useDark = 'use_dark_text = Use dark text for this item';
        $bright = ['darkest' => 0.3, 'brightest' => 0.8];

        return [
            'no shade' => [['shade' => 'none'], [], ['darkest' => 0.1, 'brightest' => 0.1], Screen::Desktop, $dark(
                '2.3',
                $useLight
            )],
            'the same picture under the usual shade' => [
                [],
                [],
                ['darkest' => 0.1, 'brightest' => 0.1],
                Screen::Desktop,
                [],
            ],
            'a shade of the item' => [
                ['shade' => 'none'],
                ['shade' => 'gradient', 'strength' => 80],
                self::DARK,
                Screen::Desktop,
                [],
            ],
            'light text of the item on a light picture' => [
                [],
                ['colour' => 'light'],
                $bright,
                Screen::Desktop,
                $light('2.5', $useDark),
            ],
            'neither colour can be read' => [
                [],
                [],
                ['darkest' => 0.0, 'brightest' => 1.0],
                Screen::Desktop,
                $dark('2.2', self::OPEN),
            ],
            'all of the picture under the shade' => [
                ['shade' => 'full', 'shade_strength' => 5],
                [],
                self::DARK,
                Screen::Desktop,
                [],
            ],
            'under the picture on a phone' => [[], [], self::DARK, Screen::Phone, []],
            'over it on a phone, where the shade is stronger' => [
                ['phone_text' => 'over', 'shade_strength' => 20],
                [],
                self::DARK,
                Screen::Phone,
                $dark('2.6', $useLight),
            ],
            'a type that writes beside the picture' => [[], [], self::DARK, Screen::Desktop, [], 'panel'],
        ];
    }

    /**
     * @param string $type
     * @param int $width
     * @param bool $isSmall
     * @return void
     */
    #[DataProvider('widths')]
    public function testAPictureAcrossTheWindowNeeds1920Pixels(string $type, int $width, bool $isSmall): void
    {
        $lines = $this->shop(new KnownPictures(['big.jpg' => 4000, 'a.jpg' => $width]))->check([
            'type' => $type,
            'items' => [self::pictured('Bags', 'big.jpg'), self::pictured('Dusk', 'a.jpg')],
        ]);

        self::assertSame(
            $isSmall ? ['! The picture of “Dusk” is small / ' . $width . ' px wide. Across a full window it needs 1920,'
                . ' twice that on a sharp screen. / 2 picture.path: ' . self::OPEN] : [],
            self::about('is small', $lines)
        );
    }

    /**
     * @return array<string,array{string,int,bool}>
     */
    public static function widths(): array
    {
        return [
            'one pixel less' => ['slideshow', 1919, true],
            'just enough' => ['slideshow', 1920, false],
            'beside a panel' => ['panel', 1919, true],
            'one of several in a row' => ['slider', 1919, false],
            'one of a grid' => ['gridslider', 1919, false],
        ];
    }

    /**
     * @param list<array<string,mixed>> $items
     * @param array<string,bool|null> $answers
     * @param list<string> $expected
     * @return void
     */
    #[DataProvider('links')]
    public function testEveryLinkLeadsSomewhereOrIsNamed(array $items, array $answers, array $expected): void
    {
        $lines = $this->shop(null, new FoundItems(), $answers)->check(['items' => $items]);

        self::assertSame($expected, array_values(array_diff($lines, [self::STILL])));
    }

    /**
     * @return array<string,array{list<array<string,mixed>>,array<string,bool|null>,list<string>}>
     */
    public static function links(): array
    {
        $shop = self::linked('Shop', 'address', 'https://a.test/x');
        $silent = '! An address does not answer / “Shop” leads to https://a.test/x, and there was no answer when it was'
            . ' asked last night. / 1 link.target: ' . self::OPEN;

        return [
            'a button without a link; only the first is named' => [
                [self::item('Bags'), self::item('Dusk', ['button' => Documents::text('See it')]), self::item('Gifts', [
                    'button' => Documents::text('Give it'),
                    'link' => ['kind' => 'address', 'target' => 'https://'],
                ])],
                [],
                ['! A button leads nowhere / “See it” has no link. / 2 link: ' . self::OPEN],
            ],
            'a target that is there' => [[self::linked('Bags', 'category', '14')], [], [self::LINKS]],
            'a target that is hidden' => [
                [self::linked('Bags', 'category', '14'), self::linked('Belts', 'category', '15')],
                [],
                ['! A link leads nowhere / “Belts” leads to a category that is hidden. / 2 link.target: ' . self::OPEN],
            ],
            'a target that is gone' => [
                [self::linked('Belts', 'category', '16')],
                [],
                ['! A link leads nowhere / “Belts” leads to a category that is gone. / 1 link.target: ' . self::OPEN],
            ],
            'an address that did not answer' => [[$shop], ['https://a.test/x' => false], [$silent]],
            'an address that answered' => [[$shop], ['https://a.test/x' => true], [self::LINKS]],
            'an address that was not asked' => [[$shop], ['https://a.test/x' => null], [self::LINKS]],
        ];
    }

    public function testSeveralItemsThatWaitAreCountedAndTheNextOneIsNamed(): void
    {
        $lines = $this->shop()->check(['items' => [
            self::item('Later', ['from' => '2026-12-24']),
            self::item('Today', ['from' => '2026-11-26']),
            self::item('Gifts', ['from' => '2026-12-01']),
            self::item('Never', ['from' => '2026-12-01', 'shown' => false]),
        ]]);

        self::assertSame(
            ['+ 2 items wait for their day / “Gifts” comes first, on 1 Dec. Change the date above the preview to see'
                . ' it.'],
            self::about('wait', $lines)
        );
    }

    /**
     * @param FoundItems $source
     * @param list<string> $expected
     * @return void
     */
    #[DataProvider('sources')]
    public function testASourceIsCheckedByWhatItFinds(FoundItems $source, array $expected): void
    {
        $lines = $this->shop(null, $source)->check(['source' => 'found', 'type' => 'slider']);

        self::assertSame($expected, array_values(array_diff($lines, [self::STILL])));
    }

    /**
     * @return array<string,array{FoundItems,list<string>}>
     */
    public static function sources(): array
    {
        $goods = ['title' => SourceFieldInterface::TEXT, 'price' => SourceFieldInterface::PRICE];
        $prices = [
            '+ Prices are right for everybody / They come from the theme’s price block, by customer group and store'
                . ' view, not from the slider.',
            '+ Loads one query for all items / And is written again when one of these products changes.',
        ];
        $named = ['title' => SourceFieldInterface::TEXT];
        $bags = [['title' => 'Bags']];
        $files = ['title' => SourceFieldInterface::TEXT, 'picture' => SourceFieldInterface::PICTURE];
        $rated = ['author' => SourceFieldInterface::TEXT, 'stars' => SourceFieldInterface::STARS];
        $file = static fn (string $name, string $title = ''): array => ['title' => $title, 'picture' => $name];
        $silent = 'say nothing to a screen reader / A file has no description. Take the title from the file name, or'
            . ' use Custom items.';

        return [
            'products' => [new FoundItems($goods, [['title' => 'Weekender', 'price' => '€320']], 'product'), $prices],
            'no product' => [new FoundItems($goods, [], 'product'), [
                '! No product fits / The place stays empty until one does. Put a second slider in the same place to'
                    . ' fill it.',
                ...$prices,
            ]],
            'one category without a picture' => [
                new FoundItems($named, $bags, 'category', ['Belt bags']),
                ['+ One category is left out / Belt bags has no picture.'],
            ],
            'two of them' => [
                new FoundItems($named, $bags, 'category', ['Belt bags', 'Straps']),
                ['+ 2 categories are left out / Belt bags and Straps have no picture.'],
            ],
            'more than are named' => [
                new FoundItems($named, $bags, 'category', ['Belt bags', 'Straps'], 3),
                ['+ 5 categories are left out / Belt bags, Straps and 3 more have no picture.'],
            ],
            'categories that all have one' => [new FoundItems($named, $bags, 'category'), []],
            'one picture of a folder without a title' => [
                new FoundItems($files, [$file('a.jpg'), $file('b.jpg', 'B')]),
                ['! One picture says nothing to a screen reader / A file has no description. Take the title from the'
                    . ' file name, or use Custom items.'],
            ],
            'two of them without one' => [
                new FoundItems($files, [$file('a.jpg'), $file('b.jpg')]),
                ['! 2 pictures ' . $silent],
            ],
            'pictures with titles' => [new FoundItems($files, [$file('b.jpg', 'B')]), []],
            'reviews' => [
                new FoundItems($rated, [['author' => 'Marta K.', 'stars' => 5]], 'review'),
                ['+ Nothing private is shown / Nicknames only, as on the product page.'],
            ],
        ];
    }

    /**
     * @param string $type
     * @param array<string,mixed> $settings
     * @param array<string,mixed> $item
     * @param list<string> $expected
     * @return void
     */
    #[DataProvider('movements')]
    public function testWhatMovesByItselfCanBeStopped(string $type, array $settings, array $item, array $expected): void
    {
        $lines = $this->shop()->check([
            'type' => $type,
            'types' => [['code' => $type, 'settings' => ['load_first' => '1'] + $settings]],
            'items' => [self::item('Dusk', $item)],
        ]);

        self::assertSame($expected, array_values(array_diff($lines, [self::LINKS])));
    }

    /**
     * @return array<string,array{string,array<string,mixed>,array<string,mixed>,list<string>}>
     */
    public static function movements(): array
    {
        $stops = ['+ It can be stopped / A pause button is always there, and it stops under the pointer and for'
            . ' visitors who ask for less motion.'];
        $video = static fn (string $plays): array => [
            'video' => ['address' => 'loop.mp4', 'plays' => $plays, 'still' => null],
        ];

        return [
            'it plays' => ['slideshow', ['autoplay' => true], [], $stops],
            'its engine cannot' => ['slideshow', ['autoplay' => true, 'engine' => 'small'], [], [self::STILL]],
            'a type that never does' => ['gridslider', [], [], [self::STILL]],
            'a video that plays by itself' => ['slideshow', [], $video('itself'), []],
            'a picture that grows slowly' => ['slideshow', ['slow_zoom' => true], [], []],
        ];
    }

    /**
     * @param string $type
     * @param array<string,mixed> $settings
     * @param Screen $screen
     * @param string $formats
     * @param string $expected
     * @return void
     */
    #[DataProvider('weights')]
    public function testTheWeightIsThatOfWhatIsLoadedAtOnce(
        string $type,
        array $settings,
        Screen $screen,
        string $formats,
        string $expected
    ): void {
        $kilobytes = ['a.jpg' => 1, 'b.jpg' => 10, 'c.jpg' => 100, 'd.jpg' => 1000, 'phone.jpg' => 30];
        $shop = $this->shop(
            new KnownPictures([], [], array_map(static fn (int $weight): int => $weight * 1024, $kilobytes)),
            new FoundItems(),
            [],
            $formats
        );
        $items = [
            self::item('Off', ['shown' => false, 'picture' => Documents::picture('d.jpg', ['shows' => 'It'])]),
            self::item('Over', ['until' => '2026-11-25', 'picture' => Documents::picture('d.jpg', ['shows' => 'It'])]),
            self::item('A', ['picture' => Documents::picture('a.jpg', ['shows' => 'It', 'phone' => 'phone.jpg'])]),
            self::pictured('B', 'b.jpg'),
            self::pictured('C', 'c.jpg'),
            self::pictured('D', 'd.jpg'),
        ];
        $lines = $shop->check([
            'type' => $type,
            'types' => [['code' => $type, 'settings' => ['gap' => 'none'] + $settings]],
            'items' => $items,
        ], $screen);

        self::assertSame([$expected], self::about('load', $lines));
    }

    /**
     * @return array<string,array{string,array<string,mixed>,Screen,string,string}>
     */
    public static function weights(): array
    {
        $rest = 'sked for early because it is likely the largest thing on the page. The rest wait.';
        $avif = PicturesInterface::FORMATS_AVIF;
        $first = '+ The first item loads about 1 KB / ';

        return [
            'one' => ['panel', [], Screen::Desktop, $avif, $first . 'As AVIF, a' . $rest],
            'in another format' => ['panel', [], Screen::Desktop, PicturesInterface::FORMATS_WEBP, $first
                . 'As WebP, a' . $rest],
            'in no other format' => ['panel', [], Screen::Desktop, PicturesInterface::FORMATS_ORIGINAL, $first . 'A'
                . $rest],
            'two' => ['panel', ['load_first' => '2'], Screen::Desktop, $avif, '+ The first items load about 11 KB / As'
                . ' AVIF, a' . $rest],
            'a row, as many as are begun' => ['slider', ['columns' => ['desktop' => 2.5, 'tablet' => 2, 'phone' => 1]],
                Screen::Desktop, $avif, '+ The first view loads about 111 KB / As AVIF, a' . $rest],
            'the picture of a phone' => ['panel', [], Screen::Phone, $avif, '+ The first item loads about 30 KB / As'
                . ' AVIF, a' . $rest],
            'nothing' => ['slider', ['load_first' => '0'], Screen::Desktop, $avif, '+ Nothing loads before it is near'
                . ' / Right for a slider further down the page.'],
        ];
    }

    public function testAnEngineThatAddsToThePageSaysHowMuch(): void
    {
        $about = fn (string $engine): array => self::about(' adds ', $this->shop()->check([
            'types' => [['code' => 'slideshow', 'settings' => ['engine' => $engine]]],
            'items' => [self::item('Dusk')],
        ]));

        self::assertSame(
            [['+ Library adds 13 KB / Only on pages with this slider.'], []],
            [$about('library'), $about('shop')]
        );
    }

    /**
     * Get a shop to check a slider in
     *
     * @param KnownPictures|null $pictures
     * @param FoundItems $source
     * @param array<string,bool|null> $answers
     * @param string $formats
     * @return CheckedShop
     */
    private function shop(
        ?KnownPictures $pictures = null,
        FoundItems $source = new FoundItems(),
        array $answers = [],
        string $formats = PicturesInterface::FORMATS_AVIF
    ): CheckedShop {
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($this->createStub(StoreInterface::class));

        return new CheckedShop($stores, $pictures, $source, $answers, $formats);
    }

    /**
     * Get the lines that say something about a thing
     *
     * @param string $words
     * @param list<string> $lines
     * @return list<string>
     */
    private static function about(string $words, array $lines): array
    {
        return array_values(array_filter(
            $lines,
            static fn (string $line): bool => str_contains(explode(' / ', $line)[0], $words)
        ));
    }

    /**
     * Get an item with a title
     *
     * @param string $title
     * @param array<string,mixed> $said
     * @return array<string,mixed>
     */
    private static function item(string $title, array $said = []): array
    {
        return Documents::item($said + ['title' => Documents::text($title)]);
    }

    /**
     * Get an item with a picture that is described
     *
     * @param string $title
     * @param string $path
     * @param array<string,mixed> $said
     * @return array<string,mixed>
     */
    private static function pictured(string $title, string $path, array $said = []): array
    {
        return self::item($title, $said + ['picture' => Documents::picture($path, ['shows' => 'A bench'])]);
    }

    /**
     * Get an item with a link
     *
     * @param string $title
     * @param string $kind
     * @param string $target
     * @return array<string,mixed>
     */
    private static function linked(string $title, string $kind, string $target): array
    {
        return self::item($title, ['link' => ['kind' => $kind, 'target' => $target]]);
    }
}
