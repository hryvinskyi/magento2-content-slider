<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Text;

use Hryvinskyi\ContentSlider\Model\Address\AddressRule;
use Hryvinskyi\ContentSlider\Model\Text\TextCleaner;
use Magento\Framework\DomDocument\DomDocumentFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What stays of a text that may hold HTML
 */
class TextCleanerTest extends TestCase
{
    /**
     * @param string $given
     * @param string $clean
     * @return void
     */
    #[DataProvider('texts')]
    public function testOnlySimpleHtmlStays(string $given, string $clean): void
    {
        $cleaner = $this->cleaner();

        self::assertSame($clean, $cleaner->clean($given));
        self::assertSame($clean, $cleaner->clean($clean), 'A clean text stays as it is.');
    }

    /**
     * @return array<string,array{string,string}>
     */
    public static function texts(): array
    {
        return [
            'words that only look like HTML' => ["5 < 6 & 7 > 6,\nTom & Jerry", "5 < 6 & 7 > 6,\nTom & Jerry"],
            'a directive is words' => ['{{widget type="x"}} <b>å</b>', '{{widget type="x"}} <b>å</b>'],
            'simple HTML' => [
                '<h3>A</h3><p class="lead">b<br/><em>c</em></p><ul><li>d</li></ul>',
                '<h3>A</h3><p class="lead">b<br><em>c</em></p><ul><li>d</li></ul>',
            ],
            'a link' => [
                '<a href="/bags?a=1&amp;b=2" target="_blank" title="&quot;x&quot;">b</a>',
                '<a href="/bags?a=1&amp;b=2" target="_blank" title="&quot;x&quot;">b</a>',
            ],
            'a link of a script' => ['<a href="jav&#x09;ascript:alert(1)">b</a>', '<a>b</a>'],
            'a script, also one that is not closed' => ['a<script>alert(1)</script>b<script src=x>c', 'ab'],
            'an event handler and a style' => ['<p onclick="x()" style="position:fixed">a</p>', '<p>a</p>'],
            'a frame, and what is drawn or embedded' => [
                'a<iframe src="x">b</iframe><svg><a href="x">c</a></svg><object>d</object><style>e</style>f',
                'af',
            ],
            'a picture' => ['a<img src=x onerror=alert(1)>b', 'ab'],
            'an unknown element leaves its words, apart from its neighbours' => [
                '<div>a</div><div><b>b</b></div>',
                'a <b>b</b> ',
            ],
            'a comment' => ['a<!-- <b>x</b> -->b', 'ab'],
            'words that would begin an element' => ['&lt;script&gt;<b>a</b>', '&lt;script&gt;<b>a</b>'],
        ];
    }

    public function testWithoutMarkupTheWordsStayApart(): void
    {
        self::assertSame(
            '5 &lt; 6 one two',
            $this->cleaner()->withoutMarkup('<p>5 &lt; 6</p><script>x</script><p>one<br>two</p>')
        );
    }

    /**
     * @return TextCleaner
     */
    private function cleaner(): TextCleaner
    {
        return new TextCleaner(new DomDocumentFactory(), new AddressRule());
    }
}
