<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Rule;

use Hryvinskyi\ContentProvider\Api\SourceInterface;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopSources;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingReaderInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingRefusalInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingValuesInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What has to be so for a slider to be saved
 */
class SliderRulesTest extends TestCase
{
    /**
     * @param array<string,mixed> $said
     * @param list<string> $problems the field with the item and the store view it is in, and the sentence
     * @return void
     */
    #[DataProvider('sliders')]
    public function testAProblemSaysWhereItIs(array $said, array $problems): void
    {
        $shop = new Workshop();

        self::assertSame($problems, $this->words($shop->rules->check($shop->slider($said + ['code' => 'a']), null)));
    }

    /**
     * @return array<string,array{array<string,mixed>,list<string>}>
     */
    public static function sliders(): array
    {
        $css = static fn (string $css): array => ['css' => $css];
        $address = static fn (string $target): array => [
            'button' => Documents::text('Buy'),
            'title' => Documents::text('Bags'),
            'link' => ['kind' => 'address', 'target' => $target],
        ];
        $title = 'An item with a button needs a title: it is what a screen reader reads first.';
        $scheme = 'This kind of address cannot be used. Begin with https://, mailto: or tel:, or take an address of'
            . ' this shop.';
        $order = 'The last day is before the first.';
        $field = static fn (string $key, string $name): array => ['key' => $key, 'name' => $name, 'kind' => 'text'];
        $class = 'A class holds only letters, digits, “-” and “_”. Put a space between two of them.';

        return [
            'one day is a period' => [['from' => '2026-11-26', 'until' => '2026-11-26'], []],
            'an item over before it begins' => [
                self::withItem(['from' => '2026-11-27', 'until' => '2026-11-26']),
                ['1/until@0: ' . $order],
            ],
            'a name nothing can be made of' => [
                ['code' => ''],
                ['-/name@0: Use a letter or a digit in the name: its code is made of them.'],
            ],
            'a name that is too long' => [
                ['name' => str_repeat('å', 256)],
                ['-/name@0: This name is too long. The most is 255 characters.'],
            ],
            'an item without a button needs nothing' => [self::withItem([]), []],
            'a store view with a button of its own and no title' => [
                self::withItem([
                    'button' => Documents::text('', [2 => 'Køb']),
                    'title' => Documents::text('Bags', [2 => ' ']),
                    'link' => ['kind' => 'category', 'target' => '14'],
                ]),
                ['1/title@2: ' . $title],
            ],
            'a button whose target was not chosen' => [
                self::withItem([
                    'button' => Documents::text('Buy'),
                    'title' => Documents::text('Bags'),
                    'link' => ['kind' => 'category', 'target' => ''],
                ]),
                ['1/link@0: The button “Buy” leads nowhere.'],
            ],
            'an address of which only the beginning is there' => [
                self::withItem($address('https://')),
                ['1/link.target@0: Write the address.'],
            ],
            'an address of a script' => [self::withItem($address('javascript:x')), ['1/link.target@0: ' . $scheme]],
            'items nobody sees while the slider takes them from elsewhere' => [
                ['source' => 'gone'] + self::withItem(['button' => Documents::text('Buy')]),
                [],
            ],
            'keys of own fields' => [
                ['fields' => [
                    $field('made_of', 'Made of'),
                    $field('made_of', 'Material'),
                    $field('Størrelse', 'Size'),
                    $field('note', ' '),
                ]],
                [
                    '-/fields.1.key@0: Two fields have the key “made_of”.',
                    '-/fields.2.key@0: A key holds only small Latin letters, digits and “_”.',
                    '-/fields.3.name@0: Give the field a name.',
                ],
            ],
            'classes' => [['css_class' => 'wide my-hero_2'], []],
            'a class that would end the attribute' => [['css_class' => 'a"b'], ['-/css_class@0: ' . $class]],
            'rules of a stylesheet' => [$css('.a > .b::before { content: "import" }'), []],
            'a stylesheet that ends its element' => [
                $css('.a{}</style><script>'),
                ['-/css@0: This CSS cannot be read near “</style><script>”.'],
            ],
            'a stylesheet from elsewhere' => [
                $css('.a{} @IMPORT url(x);'),
                ['-/css@0: This CSS cannot be read near “@IMPORT url(x);”.'],
            ],
            'the same, written in escapes' => [
                $css('@\69mport url(x);'),
                ['-/css@0: This CSS cannot be read near “@import url(x);”.'],
            ],
        ];
    }

    public function testSettingsOfTheChosenSourceAreReadAsTheSourceDescribesThem(): void
    {
        $refusal = $this->createStub(SettingRefusalInterface::class);
        $refusal->method('getCode')->willReturn('limit');
        $refusal->method('getSentence')->willReturn('The most is 48.');
        $values = $this->createStub(SettingValuesInterface::class);
        $values->method('getRefusals')->willReturn([$refusal]);
        $reader = $this->createStub(SettingReaderInterface::class);
        $reader->method('read')->willReturn($values);
        $shop = new Workshop(new ShopSources(['products' => $this->createStub(SourceInterface::class)]), $reader);
        $kept = [
            ['code' => 'gone', 'settings' => ['limit' => 900], 'mapping' => null],
            ['code' => 'products', 'settings' => ['limit' => 900], 'mapping' => null],
        ];
        $problemsOf = fn (string $source): array => $this->words(
            $shop->rules->check($shop->slider(['code' => 'a', 'source' => $source, 'sources' => $kept]), null)
        );

        self::assertSame(['-/sources.products.limit@0: The most is 48.'], $problemsOf('products'));
        self::assertSame([], $problemsOf('gone'), 'What a module that is gone would say is not known.');
    }

    /**
     * Write problems as lines
     *
     * @param list<ProblemInterface> $problems
     * @return list<string>
     */
    private function words(array $problems): array
    {
        return array_map(static fn (ProblemInterface $problem): string => sprintf(
            '%s/%s@%d: %s',
            $problem->getItemNumber() ?? '-',
            $problem->getField(),
            $problem->getStoreId(),
            $problem->getSentence()
        ), $problems);
    }

    /**
     * Say that a slider has one item
     *
     * @param array<string,mixed> $said
     * @return array{items: list<array<string,mixed>>}
     */
    private static function withItem(array $said): array
    {
        return ['items' => [Documents::item($said)]];
    }
}
