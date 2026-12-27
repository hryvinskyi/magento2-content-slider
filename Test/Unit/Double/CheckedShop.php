<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentProvider\Model\Mapping\FieldValues;
use Hryvinskyi\ContentProvider\Model\Mapping\ItemMapper;
use Hryvinskyi\ContentProvider\Test\Unit\Fake\PlainMappedItems;
use Hryvinskyi\ContentProvider\Test\Unit\Fake\PlainQueries;
use Hryvinskyi\ContentSlider\Model\Address\AddressRule;
use Hryvinskyi\ContentSlider\Model\Check\AutoplayCheck;
use Hryvinskyi\ContentSlider\Model\Check\Contrast;
use Hryvinskyi\ContentSlider\Model\Check\ContrastCheck;
use Hryvinskyi\ContentSlider\Model\Check\DayWordsInterface;
use Hryvinskyi\ContentSlider\Model\Check\EngineWeightCheck;
use Hryvinskyi\ContentSlider\Model\Check\FilePicturesCheck;
use Hryvinskyi\ContentSlider\Model\Check\FirstLoadCheck;
use Hryvinskyi\ContentSlider\Model\Check\ItemFindings;
use Hryvinskyi\ContentSlider\Model\Check\LeftOutCheck;
use Hryvinskyi\ContentSlider\Model\Check\LinksCheck;
use Hryvinskyi\ContentSlider\Model\Check\NoPictureFacts;
use Hryvinskyi\ContentSlider\Model\Check\PictureTextCheck;
use Hryvinskyi\ContentSlider\Model\Check\PricedItemsCheck;
use Hryvinskyi\ContentSlider\Model\Check\RatedItemsCheck;
use Hryvinskyi\ContentSlider\Model\Check\SliderChecks;
use Hryvinskyi\ContentSlider\Model\Check\SmallPictureCheck;
use Hryvinskyi\ContentSlider\Model\Check\WaitingItemCheck;
use Hryvinskyi\ContentSlider\Model\Config\Pictures;
use Hryvinskyi\ContentSlider\Model\Config\ShopSettings;
use Hryvinskyi\ContentSlider\Model\Engine\AddedFiles;
use Hryvinskyi\ContentSlider\Model\Engine\FileWeightInterface;
use Hryvinskyi\ContentSlider\Model\Link\AddressTarget;
use Hryvinskyi\ContentSlider\Model\Link\LinkTargets;
use Hryvinskyi\ContentSlider\Model\Source\SliderSource;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopConfig;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopSources;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Config\PicturesInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkState;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;
use Hryvinskyi\UiFormElements\Test\Unit\Fake\ShippedReader;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The checks of the module put together for a shop of which a test says what matters to it
 */
class CheckedShop
{
    /**
     * @var SliderChecks
     */
    private readonly SliderChecks $checks;

    /**
     * @param StoreManagerInterface $stores
     * @param KnownPictures|null $pictures null when nothing measures pictures
     * @param FoundItems $source the source with the code `found`
     * @param array<string,bool|null> $answers what the nightly look found, by the address
     * @param string $formats
     */
    public function __construct(
        StoreManagerInterface $stores,
        ?KnownPictures $pictures = null,
        FoundItems $source = new FoundItems(),
        array $answers = [],
        string $formats = PicturesInterface::FORMATS_AVIF
    ) {
        $findings = new PlainFindings();
        $items = new ItemFindings($findings);
        $facts = $pictures ?? new NoPictureFacts();
        $engines = new ShopEngines();
        $sources = new ShopSources(['found' => $source]);
        $types = new ShopTypes($sources, $engines);
        $links = new LinkTargets([
            'address' => new AddressTarget(new AddressRule(), new ShopHome(), $findings),
            'category' => new ShopTargets('category', ['14' => LinkState::Open, '15' => LinkState::Hidden]),
        ]);
        $asked = array_map(static fn (?bool $answers): array => ['asked' => 1, 'answers' => $answers], $answers);
        $this->checks = new SliderChecks(
            $types->pool,
            $types->settings,
            $sources,
            new SliderSource(
                $sources,
                ShippedReader::create(),
                PlainQueries::factory(),
                new ItemMapper(new FieldValues(), PlainMappedItems::factory()),
                $stores,
                new PlainSourceAnswers()
            ),
            $findings,
            [
                'contrast' => new ContrastCheck($facts, new Contrast(), $items),
                'small_picture' => new SmallPictureCheck($facts, $items),
                'picture_text' => new PictureTextCheck($items),
                'links' => new LinksCheck($links, new AskedInMemory($asked), $items, $findings),
                'waiting' => new WaitingItemCheck($this->days(), $items, $findings),
                'priced' => new PricedItemsCheck($findings),
                'left_out' => new LeftOutCheck($findings),
                'files' => new FilePicturesCheck($findings),
                'rated' => new RatedItemsCheck($findings),
                'autoplay' => new AutoplayCheck($findings),
                'first_load' => new FirstLoadCheck($facts, new Pictures(new ShopSettings(new ShopConfig([
                    PicturesInterface::XML_PATH_FORMATS => ['default' => $formats],
                    PicturesInterface::XML_PATH_AVIF_QUALITY => ['default' => '55'],
                    PicturesInterface::XML_PATH_WEBP_QUALITY => ['default' => '75'],
                ]))), $findings),
                'engine' => new EngineWeightCheck(new AddedFiles($engines), $this->weights(), $findings),
            ]
        );
    }

    /**
     * Check a slider and write what was found as lines
     *
     * @param array<string,mixed> $said
     * @param Screen $screen
     * @return list<string> the tone, the title, the text, and the item with its field and the action
     */
    public function check(array $said, Screen $screen = Screen::Desktop): array
    {
        $results = $this->checks->check((new Workshop())->slider($said), 1, '2026-11-26', $screen);

        return array_map(static fn (CheckResultInterface $result): string => sprintf(
            '%s %s / %s%s',
            $result->getTone() === CheckTone::Warning ? '!' : '+',
            $result->getTitle(),
            $result->getText(),
            $result->getAction() === null ? '' : sprintf(
                ' / %d %s: %s = %s',
                $result->getItemNumber(),
                $result->getField(),
                $result->getAction()->value,
                $result->getActionLabel()
            )
        ), $results);
    }

    /**
     * Get the words for a day
     *
     * @return DayWordsInterface
     */
    private function days(): DayWordsInterface
    {
        return new class implements DayWordsInterface {
            /**
             * @inheritDoc
             */
            public function of(string $day): string
            {
                return (new \DateTimeImmutable($day))->format('j M');
            }
        };
    }

    /**
     * Get the weights of files: the library has 13 KB, everything else nothing
     *
     * @return FileWeightInterface
     */
    private function weights(): FileWeightInterface
    {
        return new class implements FileWeightInterface {
            /**
             * @inheritDoc
             */
            public function weigh(array $files): int
            {
                return in_array('library.js', $files, true) ? 13000 : 0;
            }
        };
    }
}
