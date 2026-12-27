<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSlider\Model\Data\UseFactoryInterface;
use Hryvinskyi\ContentSlider\Model\Save\Conflicts;
use Hryvinskyi\ContentSlider\Model\Source\SourceFolders;
use Hryvinskyi\ContentSlider\Model\Store\AllOrNothingInterface;
use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSourceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderPicturesInterface;

/**
 * Looks through all sliders for files and folders, and writes those that follow one
 */
class SliderPictures implements SliderPicturesInterface
{
    /**
     * @param SliderStoreInterface $sliders
     * @param AllOrNothingInterface $work
     * @param SourceFolders $folders
     * @param UseFactoryInterface $uses
     * @param Conflicts $conflicts
     * @param SliderPartsInterface $parts
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly SliderStoreInterface $sliders,
        private readonly AllOrNothingInterface $work,
        private readonly SourceFolders $folders,
        private readonly UseFactoryInterface $uses,
        private readonly Conflicts $conflicts,
        private readonly SliderPartsInterface $parts,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getUses(?array $paths = null): array
    {
        $uses = [];
        foreach ($this->sliders->getAll() as $slider) {
            foreach ($slider->getItems() as $position => $item) {
                $files = $item->getFiles();
                foreach ($paths === null ? $files : array_intersect($files, $paths) as $file) {
                    $uses[] = $this->uses->picture($slider, $position + 1, $file);
                }
            }
        }

        return $uses;
    }

    /**
     * @inheritDoc
     */
    public function getTakers(string $folder): array
    {
        $uses = [];
        foreach ($this->sliders->getAll() as $slider) {
            foreach ($slider->getSources() as $source) {
                foreach ($this->folders->getInside($source, $folder) as $taken) {
                    $uses[] = $this->uses->folder($slider, $taken, $source->getCode() === $slider->getSourceCode());
                }
            }
        }

        return $uses;
    }

    /**
     * @inheritDoc
     */
    public function changeAddresses(array $addresses, string $person): array
    {
        $old = array_map('strval', array_keys($addresses));

        return $this->rewrite(
            static fn (SliderInterface $slider): bool => array_filter(
                $slider->getItems(),
                static fn (SliderItemInterface $item): bool => array_intersect($item->getFiles(), $old) !== []
            ) !== [],
            static fn (SliderInterface $slider): SliderInterface => $slider->withItems(array_map(
                static fn (SliderItemInterface $item): SliderItemInterface => $item->withAddresses($addresses),
                $slider->getItems()
            )),
            $person
        );
    }

    /**
     * @inheritDoc
     */
    public function changeFolder(string $from, string $to, string $person): array
    {
        $isTaken = fn (KeptSourceInterface $source): bool => $this->folders->getInside($source, $from) !== [];
        $moved = fn (KeptSourceInterface $source): KeptSourceInterface => $source->withValues(array_map(
            static fn (string $folder): string => $to . substr($folder, strlen($from)),
            $this->folders->getInside($source, $from)
        ));

        return $this->rewrite(
            static fn (SliderInterface $slider): bool => array_filter($slider->getSources(), $isTaken) !== [],
            static fn (SliderInterface $slider): SliderInterface => $slider->withSources(
                array_map($moved, $slider->getSources())
            ),
            $person
        );
    }

    /**
     * Write the sliders something is so for
     *
     * @param \Closure(SliderInterface):bool $isMeant
     * @param \Closure(SliderInterface):SliderInterface $change
     * @param string $person
     * @return list<int> their ids
     */
    private function rewrite(\Closure $isMeant, \Closure $change, string $person): array
    {
        return $this->work->together(function () use ($isMeant, $change, $person): array {
            $meant = [];
            foreach (array_filter($this->sliders->getAll(), $isMeant) as $slider) {
                $meant[$slider->getId()] = $slider;
            }
            ksort($meant);
            $made = $this->parts->change($person, $this->clock->now());
            foreach ($meant as $slider) {
                $this->sliders->put($change($this->unchanged($slider, $made)), $made);
            }

            return array_keys($meant);
        });
    }

    /**
     * Get a slider nobody else can change now, still as it was read
     *
     * @param SliderInterface $read
     * @param ChangeInterface $now stands for the change of a slider that was deleted
     * @return SliderInterface
     */
    private function unchanged(SliderInterface $read, ChangeInterface $now): SliderInterface
    {
        $held = $this->sliders->hold($read->getId());
        if ($held === null || $held->getRevision() !== $read->getRevision()) {
            $this->conflicts->ofSlider($held?->getLastChange() ?? $now);
        }

        return $held;
    }
}
