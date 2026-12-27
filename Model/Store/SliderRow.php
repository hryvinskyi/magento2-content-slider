<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\ContentSlider\Model\Data\SliderFactoryInterface;
use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSlider\Model\Document\KeptForm;
use Hryvinskyi\ContentSlider\Model\Document\OwnFieldForm;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;

/**
 * A slider as the row of its table
 */
class SliderRow
{
    public const HEADING = 'heading';
    public const SCREEN_READER_NAME = 'screen_reader_name';

    /**
     * @param SliderFactoryInterface $sliders
     * @param SliderPartsInterface $parts
     * @param KeptForm $kept
     * @param OwnFieldForm $fields
     * @param StoredChange $changes
     */
    public function __construct(
        private readonly SliderFactoryInterface $sliders,
        private readonly SliderPartsInterface $parts,
        private readonly KeptForm $kept,
        private readonly OwnFieldForm $fields,
        private readonly StoredChange $changes
    ) {
    }

    /**
     * Read a slider
     *
     * @param array<string,string> $row
     * @param list<int> $storeIds
     * @param list<int> $groupIds
     * @param array<string,array<int,string>> $ownTexts by the field and the store view
     * @param list<SliderItemInterface> $items
     * @param list<string> $places
     * @return SliderInterface
     */
    public function read(
        array $row,
        array $storeIds,
        array $groupIds,
        array $ownTexts,
        array $items,
        array $places
    ): SliderInterface {
        return $this->sliders->create(
            (int) ($row['slider_id'] ?? 0),
            (int) ($row['revision'] ?? 0),
            $row['name'] ?? '',
            $row['code'] ?? '',
            ($row['is_on'] ?? '') === '1',
            $this->parts->period($row['starts_on'] ?? null, $row['ends_on'] ?? null),
            ($row['is_for_all_stores'] ?? '') === '1' ? null : $storeIds,
            ($row['is_for_all_groups'] ?? '') === '1' ? null : $groupIds,
            $this->parts->text($row[self::HEADING] ?? '', $ownTexts[self::HEADING] ?? []),
            $this->parts->text($row[self::SCREEN_READER_NAME] ?? '', $ownTexts[self::SCREEN_READER_NAME] ?? []),
            $row['source_code'] ?? '',
            $this->kept->readSources($this->list($row['sources'] ?? ''), 'sources'),
            $row['type_code'] ?? '',
            $this->kept->readTypes($this->list($row['types'] ?? ''), 'types'),
            $this->fields->read($this->list($row['own_fields'] ?? ''), 'fields'),
            $items,
            $places,
            [],
            $row['css_class'] ?? '',
            $row['css'] ?? '',
            $this->changes->read($row)
        );
    }

    /**
     * Write a slider, without its id and its revision
     *
     * @param SliderInterface $slider
     * @param ChangeInterface $change
     * @return array<string,int|string|null>
     */
    public function write(SliderInterface $slider, ChangeInterface $change): array
    {
        return [
            'name' => $slider->getName(),
            'code' => $slider->getCode(),
            'is_on' => (int) $slider->isOn(),
            'starts_on' => $slider->getPeriod()->getFrom(),
            'ends_on' => $slider->getPeriod()->getUntil(),
            'is_for_all_stores' => (int) ($slider->getStoreIds() === null),
            'is_for_all_groups' => (int) ($slider->getCustomerGroupIds() === null),
            self::HEADING => $slider->getHeading()->getShared(),
            self::SCREEN_READER_NAME => $slider->getScreenReaderName()->getShared(),
            'source_code' => $slider->getSourceCode(),
            'sources' => json_encode(array_map($this->kept->writeSource(...), $slider->getSources()), KeptForm::JSON),
            'type_code' => $slider->getTypeCode(),
            'types' => json_encode(array_map($this->kept->writeType(...), $slider->getTypes()), KeptForm::JSON),
            'own_fields' => json_encode($this->fields->write($slider->getOwnFields()), KeptForm::JSON),
            'css_class' => $slider->getCssClass(),
            'css' => $slider->getCss(),
        ] + $this->changes->write($change);
    }

    /**
     * Read a list that is kept as JSON
     *
     * @param string $json
     * @return mixed an object in it is an object
     */
    private function list(string $json): mixed
    {
        return json_decode($json === '' ? '[]' : $json, false, 512, JSON_THROW_ON_ERROR);
    }
}
