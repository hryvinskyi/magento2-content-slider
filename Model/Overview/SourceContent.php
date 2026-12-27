<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentProvider\Api\Data\MappedItemInterface;
use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderSourceInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Says what the source of a slider gives now
 *
 * A source that is not installed, or fails, leaves only its own row without a number: the failure is logged.
 */
class SourceContent
{
    private const MOST_PICTURES = 2;
    private const MIDDLE = 50;
    private const GUEST = 0;

    /**
     * @param SliderSourceInterface $sources
     * @param StoreManagerInterface $stores
     * @param SliderPartsInterface $parts
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly SliderSourceInterface $sources,
        private readonly StoreManagerInterface $stores,
        private readonly SliderPartsInterface $parts,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Ask the source of a slider
     *
     * @param SliderInterface $slider
     * @param string $day `Y-m-d`
     * @return array{pictures: list<ItemPictureInterface>, count: int|null, waiting: list<string>}
     */
    public function of(SliderInterface $slider, string $day): array
    {
        $items = $this->ask($slider, $day);
        $paths = array_filter(array_map(
            static fn (MappedItemInterface $item): string => $item->getPicture(),
            $items ?? []
        ), static fn (string $path): bool => $path !== '');

        return [
            'pictures' => array_map(
                $this->picture(...),
                array_slice(array_values($paths), 0, self::MOST_PICTURES)
            ),
            'count' => $items === null ? null : count($items),
            'waiting' => [],
        ];
    }

    /**
     * Ask the source of a slider for its items
     *
     * @param SliderInterface $slider
     * @param string $day
     * @return list<MappedItemInterface>|null null when it fails or is not installed
     */
    private function ask(SliderInterface $slider, string $day): ?array
    {
        try {
            $storeId = (int) $this->stores->getDefaultStoreView()?->getId();

            return $this->sources->ask($slider, $storeId, self::GUEST, $day, isPreview: true)?->getItems();
        } catch (\Throwable $failure) {
            $this->logger->error('The source of a slider could not be asked for the list.', [
                'slider' => $slider->getId(),
                'source' => $slider->getSourceCode(),
                'exception' => $failure,
            ]);

            return null;
        }
    }

    /**
     * Get a picture that nobody chose a point of
     *
     * @param string $path
     * @return ItemPictureInterface
     */
    private function picture(string $path): ItemPictureInterface
    {
        return $this->parts->picture($path, self::MIDDLE, self::MIDDLE, '', null, null);
    }
}
