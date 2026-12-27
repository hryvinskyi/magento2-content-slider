<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Place;

use Hryvinskyi\ContentSlider\Model\Save\Conflicts;
use Hryvinskyi\ContentSlider\Model\Store\PlaceStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOrderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Exception\InvalidDocumentException;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderChangedException;

/**
 * Puts a slider into its places and takes it out of others, in the order a person asked for
 *
 * A slider that comes to a place without a word about the order stands last. Places are always held in the order of
 * their codes, so two saves never wait for each other in turn.
 */
class PlaceOrders
{
    /**
     * What stands for a slider that had no id when the order was made
     */
    private const NEW_SLIDER = 0;

    /**
     * @param PlaceStoreInterface $places
     * @param Conflicts $conflicts
     */
    public function __construct(
        private readonly PlaceStoreInterface $places,
        private readonly Conflicts $conflicts
    ) {
    }

    /**
     * Write the places of a slider
     *
     * @param int $sliderId
     * @param SliderInterface $slider with the places it is wanted in and the orders asked for
     * @param SliderInterface|null $stored as the shop had it; null for a new one
     * @param ChangeInterface $change
     * @return void
     * @throws SliderChangedException when an order is not the one the person saw any more
     * @throws InvalidDocumentException when an order names other sliders than those that stand there
     */
    public function write(
        int $sliderId,
        SliderInterface $slider,
        ?SliderInterface $stored,
        ChangeInterface $change
    ): void {
        $wantedIn = $slider->getPlaces();
        $places = [...$wantedIn, ...$stored?->getPlaces() ?? []];
        $orders = [];
        foreach ($slider->getPlaceOrders() as $order) {
            $places[] = $order->getPlace();
            $orders[$order->getPlace()] = $order;
        }
        $places = array_unique($places);
        sort($places, SORT_STRING);
        foreach ($places as $place) {
            $now = $this->places->holdOrder($place);
            $next = $this->withSlider($now, $sliderId, in_array($place, $wantedIn, true));
            if (isset($orders[$place])) {
                $next = $this->ordered($next, $now, $orders[$place], $sliderId);
            }
            if ($next !== $now) {
                $this->places->putOrder($place, $next, $change);
            }
        }
    }

    /**
     * Take a slider out of every place it stands in
     *
     * @param SliderInterface $stored
     * @param ChangeInterface $change
     * @return void
     */
    public function leave(SliderInterface $stored, ChangeInterface $change): void
    {
        $places = $stored->getPlaces();
        sort($places, SORT_STRING);
        foreach ($places as $place) {
            $this->places->putOrder(
                $place,
                $this->withSlider($this->places->holdOrder($place), $stored->getId(), false),
                $change
            );
        }
    }

    /**
     * Get the sliders of a place with a slider among them, or without it
     *
     * @param list<int> $sliderIds
     * @param int $sliderId
     * @param bool $isThere
     * @return list<int>
     */
    private function withSlider(array $sliderIds, int $sliderId, bool $isThere): array
    {
        if ($isThere) {
            return in_array($sliderId, $sliderIds, true) ? $sliderIds : [...$sliderIds, $sliderId];
        }

        return array_values(array_filter($sliderIds, static fn (int $id): bool => $id !== $sliderId));
    }

    /**
     * Get the sliders of a place in the order that was asked for
     *
     * @param list<int> $sliderIds those that will stand there
     * @param list<int> $now those that stand there
     * @param PlaceOrderInterface $order
     * @param int $sliderId
     * @return list<int>
     * @throws SliderChangedException
     * @throws InvalidDocumentException
     */
    private function ordered(array $sliderIds, array $now, PlaceOrderInterface $order, int $sliderId): array
    {
        $place = $order->getPlace();
        if ($order->getSeen() !== $now) {
            $change = $this->places->getLastChange($place);
            // Where nobody ever changed anything nobody was first: the document tells of an order there never was
            if ($change === null) {
                $this->refuseOtherSliders($place);
            }
            $this->conflicts->ofPlace($change, $place);
        }
        $wanted = array_map(
            static fn (int $id): int => $id === self::NEW_SLIDER ? $sliderId : $id,
            $order->getWanted()
        );
        $sorted = $wanted;
        sort($sorted);
        sort($sliderIds);
        if ($sorted !== $sliderIds) {
            $this->refuseOtherSliders($place);
        }

        return $wanted;
    }

    /**
     * Refuse an order that is not one of this place
     *
     * @param string $place
     * @return never
     * @throws InvalidDocumentException
     */
    private function refuseOtherSliders(string $place): never
    {
        throw new InvalidDocumentException(
            __('The order at %1 names other sliders than those that stand there.', $place),
            'orders'
        );
    }
}
