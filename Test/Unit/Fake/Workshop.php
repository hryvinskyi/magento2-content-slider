<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Fake;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ContentProvider\Model\Mapping\FieldMappingForm;
use Hryvinskyi\ContentSlider\Model\Address\AddressRule;
use Hryvinskyi\ContentSlider\Model\Document\ItemForm;
use Hryvinskyi\ContentSlider\Model\Document\KeptForm;
use Hryvinskyi\ContentSlider\Model\Document\Members;
use Hryvinskyi\ContentSlider\Model\Document\OwnFieldForm;
use Hryvinskyi\ContentSlider\Model\Document\SliderDocument;
use Hryvinskyi\ContentSlider\Model\Document\TextForm;
use Hryvinskyi\ContentSlider\Model\Place\Place;
use Hryvinskyi\ContentSlider\Model\Place\PlaceNames;
use Hryvinskyi\ContentSlider\Model\Place\PlaceOrders;
use Hryvinskyi\ContentSlider\Model\Place\PlacePool;
use Hryvinskyi\ContentSlider\Model\Rule\CssClassRule;
use Hryvinskyi\ContentSlider\Model\Rule\CssRule;
use Hryvinskyi\ContentSlider\Model\Rule\Item\LinkRule;
use Hryvinskyi\ContentSlider\Model\Rule\Item\PeriodRule as ItemPeriodRule;
use Hryvinskyi\ContentSlider\Model\Rule\Item\TitleRule;
use Hryvinskyi\ContentSlider\Model\Rule\NameRule;
use Hryvinskyi\ContentSlider\Model\Rule\OwnFieldsRule;
use Hryvinskyi\ContentSlider\Model\Rule\OwnItemsRule;
use Hryvinskyi\ContentSlider\Model\Rule\PeriodRule;
use Hryvinskyi\ContentSlider\Model\Rule\SliderRules;
use Hryvinskyi\ContentSlider\Model\Rule\SourceSettingsRule;
use Hryvinskyi\ContentSlider\Model\Save\Conflicts;
use Hryvinskyi\ContentSlider\Model\Save\MomentWordsInterface;
use Hryvinskyi\ContentSlider\Model\Save\Preparation;
use Hryvinskyi\ContentSlider\Model\Save\Refusals;
use Hryvinskyi\ContentSlider\Model\Save\SavedTexts;
use Hryvinskyi\ContentSlider\Model\SliderActions;
use Hryvinskyi\ContentSlider\Model\SliderCodes;
use Hryvinskyi\ContentSlider\Model\SliderPictures;
use Hryvinskyi\ContentSlider\Model\SliderRepository;
use Hryvinskyi\ContentSlider\Model\Source\SourceFolders;
use Hryvinskyi\ContentSlider\Model\Text\MarkupRightInterface;
use Hryvinskyi\ContentSlider\Model\Text\TextCleaner;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingReaderInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingValuesInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\DomDocument\DomDocumentFactory;
use Magento\Framework\Filter\Translit;

/**
 * The services of the module put together over a store in memory
 */
class Workshop
{
    /**
     * @var MemoryStore
     */
    public readonly MemoryStore $store;

    /**
     * @var SliderDocument
     */
    public readonly SliderDocument $document;

    /**
     * @var SliderRules
     */
    public readonly SliderRules $rules;

    /**
     * @var SliderRepository
     */
    public readonly SliderRepository $sliders;

    /**
     * @var SliderActions
     */
    public readonly SliderActions $actions;

    /**
     * @var SliderPictures
     */
    public readonly SliderPictures $pictures;

    /**
     * @param ShopSources $sources
     * @param SettingReaderInterface|null $settings null takes every value
     */
    public function __construct(ShopSources $sources = new ShopSources(), ?SettingReaderInterface $settings = null)
    {
        $parts = new PlainParts();
        $items = new PlainItemFactory();
        $factory = new PlainSliderFactory();
        $answers = new PlainAnswers();
        $members = new Members();
        $texts = new TextForm($members, $parts);
        $this->document = new SliderDocument(
            $members,
            $parts,
            $factory,
            $texts,
            new KeptForm($members, $parts, new FieldMappingForm(new PlainMappings())),
            new ItemForm($members, $parts, $items, $texts),
            new OwnFieldForm($members, $parts)
        );
        $this->store = new MemoryStore($factory, $items);
        $addresses = new AddressRule();
        $codes = new SliderCodes($this->store, new Translit(self::config()));
        $this->rules = new SliderRules([
            'name' => new NameRule($answers, $codes),
            'period' => new PeriodRule($answers),
            'fields' => new OwnFieldsRule($answers),
            'items' => new OwnItemsRule([
                'title' => new TitleRule($answers),
                'link' => new LinkRule($answers, $addresses),
                'period' => new ItemPeriodRule($answers),
            ]),
            'source' => new SourceSettingsRule($answers, $sources, $settings ?? self::anySettings()),
            'css_class' => new CssClassRule($answers),
            'css' => new CssRule($answers),
        ]);
        $clock = self::clock();
        $conflicts = new Conflicts(self::moments(), new PlaceNames(new PlacePool([
            'home' => new Place('home', 'Home page', 'At the top', 'home', 10),
        ])));
        $places = new PlaceOrders($this->store, $conflicts);
        $this->sliders = new SliderRepository(
            $this->store,
            $this->store,
            new Preparation(
                $codes,
                new SavedTexts(new TextCleaner(new DomDocumentFactory(), $addresses), self::right())
            ),
            $this->rules,
            $places,
            $conflicts,
            new Refusals(),
            $parts,
            $clock
        );
        $this->actions = new SliderActions($this->store, $this->store, $places, $parts, $clock);
        $this->pictures = new SliderPictures(
            $this->store,
            $this->store,
            new SourceFolders($sources),
            $answers,
            $conflicts,
            $parts,
            $clock
        );
    }

    /**
     * Read a slider with only what a test is about written out
     *
     * @param array<string,mixed> $said
     * @return SliderInterface
     */
    public function slider(array $said = []): SliderInterface
    {
        return $this->document->read(Documents::slider($said));
    }

    /**
     * Get a slider of the store
     *
     * @param int $sliderId
     * @return SliderInterface
     */
    public function stored(int $sliderId): SliderInterface
    {
        return $this->store->find($sliderId) ?? throw new \LogicException('The slider is not there.');
    }

    /**
     * Get the document of a slider of the store with some of it changed, as an editor sends it
     *
     * @param int $sliderId
     * @param array<string,mixed> $changes
     * @return SliderInterface
     */
    public function changed(int $sliderId, array $changes): SliderInterface
    {
        $document = json_decode($this->document->write($this->stored($sliderId)), false, 512, JSON_THROW_ON_ERROR);
        if (!$document instanceof \stdClass) {
            throw new \LogicException('A document is an object.');
        }
        foreach ($changes as $member => $value) {
            $document->{$member} = $value;
        }

        return $this->document->read(json_encode($document, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    /**
     * Get a reader of settings that takes every value
     *
     * @return SettingReaderInterface
     */
    private static function anySettings(): SettingReaderInterface
    {
        return new class implements SettingReaderInterface {
            /**
             * @inheritDoc
             */
            public function read(array $settings, array $given, array $facts = []): SettingValuesInterface
            {
                throw new \LogicException('No source is installed whose settings could be read.');
            }
        };
    }

    /**
     * Get a configuration that holds nothing
     *
     * @return ScopeConfigInterface
     */
    private static function config(): ScopeConfigInterface
    {
        return new ShopConfig([]);
    }

    /**
     * Get a clock that stands still
     *
     * @return UtcClockInterface
     */
    private static function clock(): UtcClockInterface
    {
        return new class implements UtcClockInterface {
            /**
             * @inheritDoc
             */
            public function now(): \DateTimeImmutable
            {
                return new \DateTimeImmutable('2026-11-26 09:30:00', new \DateTimeZone('UTC'));
            }
        };
    }

    /**
     * Get the right to write HTML
     *
     * @return MarkupRightInterface
     */
    private static function right(): MarkupRightInterface
    {
        return new class implements MarkupRightInterface {
            /**
             * @inheritDoc
             */
            public function isGiven(): bool
            {
                return true;
            }
        };
    }

    /**
     * Get the words for a moment
     *
     * @return MomentWordsInterface
     */
    private static function moments(): MomentWordsInterface
    {
        return new class implements MomentWordsInterface {
            /**
             * @inheritDoc
             */
            public function of(\DateTimeImmutable $moment): string
            {
                return $moment->format('H:i');
            }
        };
    }
}
