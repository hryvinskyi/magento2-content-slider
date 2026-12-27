<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Data;

use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use PHPUnit\Framework\TestCase;

/**
 * Which files an item names, and how it follows them to new addresses
 */
class SliderItemTest extends TestCase
{
    public function testEveryFileAnItemNamesIsKnownAndFollowed(): void
    {
        $item = $this->item([
            'picture' => Documents::picture('a.jpg', ['tablet' => 'b.jpg', 'phone' => 'c.jpg']),
            'pictures' => ['d.jpg', 'a.jpg'],
            'video' => ['address' => 'loop.mp4', 'plays' => 'itself', 'still' => 'e.jpg'],
            'values' => [['key' => 'logo', 'value' => 'f.jpg'], ['key' => 'note', 'value' => 'a.jpg']],
        ]);
        $files = ['a.jpg', 'b.jpg', 'c.jpg', 'd.jpg', 'loop.mp4', 'e.jpg', 'f.jpg'];
        $moved = array_map(static fn (string $file): string => 'new/' . $file, $files);
        $followed = $item->withAddresses(array_combine($files, $moved));

        self::assertSame($files, $item->getFiles());
        self::assertSame($moved, $followed->getFiles());
        self::assertSame('a.jpg', $followed->getOwnValues()[1]->getValue(), 'A text that reads as a file is a text.');
    }

    public function testTheVideoOfAnotherHostIsNoFileOfTheShop(): void
    {
        $address = 'https://www.example.com/watch.mp4';
        $item = $this->item(['video' => ['address' => $address, 'plays' => 'press', 'still' => null]]);

        self::assertSame([], $item->getFiles());
        self::assertSame($address, $item->withAddresses([$address => 'x.mp4'])->getVideo()?->getAddress());
    }

    /**
     * Get an item of a slider with a picture and a text of its own
     *
     * @param array<string,mixed> $said
     * @return SliderItemInterface
     */
    private function item(array $said): SliderItemInterface
    {
        return (new Workshop())->slider([
            'fields' => [
                ['key' => 'logo', 'name' => 'Logo', 'kind' => 'picture'],
                ['key' => 'note', 'name' => 'Note', 'kind' => 'text'],
            ],
            'items' => [Documents::item($said)],
        ])->getItems()[0];
    }
}
