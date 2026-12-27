<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;

/**
 * Keeps the order of the sliders in each place, and who changed it
 *
 * The row that says who changed a place is also what a save holds, so there is one from the first save on.
 */
class PlaceTable implements PlaceStoreInterface
{
    private const SLIDERS = '_place';
    private const CHANGES = '_place_change';
    private const PLACE = 'place';
    private const SLIDER = 'slider_id';
    private const RANK = 'sort_order';

    /**
     * @param Database $database
     * @param StoredChange $changes
     */
    public function __construct(private readonly Database $database, private readonly StoredChange $changes)
    {
    }

    /**
     * Read the places several sliders stand in
     *
     * @param list<int> $sliderIds
     * @return array<int,list<string>> by the slider
     */
    public function placesOf(array $sliderIds): array
    {
        $places = [];
        if ($sliderIds === []) {
            return $places;
        }
        $select = $this->database->connection()->select()
            ->from($this->database->table(self::SLIDERS), [self::SLIDER, self::PLACE])
            ->where(self::SLIDER . ' IN (?)', $sliderIds)
            ->order(self::PLACE);
        foreach ($this->database->rows($select) as $row) {
            $places[(int) ($row[self::SLIDER] ?? 0)][] = $row[self::PLACE] ?? '';
        }

        return $places;
    }

    /**
     * @inheritDoc
     */
    public function getOrder(string $place): array
    {
        return $this->read($place, false);
    }

    /**
     * @inheritDoc
     */
    public function holdOrder(string $place): array
    {
        // Writes the row or holds the one there is, in one step: two first saves in a place do not block each other
        $this->database->connection()->insertOnDuplicate(
            $this->database->table(self::CHANGES),
            [self::PLACE => $place],
            [self::PLACE]
        );

        return $this->read($place, true);
    }

    /**
     * @inheritDoc
     */
    public function getLastChange(string $place): ?ChangeInterface
    {
        $select = $this->database->connection()->select()
            ->from($this->database->table(self::CHANGES))
            ->where(self::PLACE . ' = ?', $place)
            ->forUpdate();

        return $this->changes->read($this->database->rows($select)[0] ?? []);
    }

    /**
     * @inheritDoc
     */
    public function putOrder(string $place, array $sliderIds, ChangeInterface $change): void
    {
        $connection = $this->database->connection();
        $table = $this->database->table(self::SLIDERS);
        $now = $this->read($place, true);
        $gone = array_diff($now, $sliderIds);
        if ($gone !== []) {
            $connection->delete($table, [self::PLACE . ' = ?' => $place, self::SLIDER . ' IN (?)' => $gone]);
        }
        foreach ($sliderIds as $rank => $sliderId) {
            // A row that is there is not written anew: that would wait for whoever holds its slider
            in_array($sliderId, $now, true)
                ? $connection->update(
                    $table,
                    [self::RANK => $rank],
                    [self::PLACE . ' = ?' => $place, self::SLIDER . ' = ?' => $sliderId]
                )
                : $connection->insert(
                    $table,
                    [self::PLACE => $place, self::SLIDER => $sliderId, self::RANK => $rank]
                );
        }
        $connection->update(
            $this->database->table(self::CHANGES),
            $this->changes->write($change),
            [self::PLACE . ' = ?' => $place]
        );
    }

    /**
     * Read the sliders of a place
     *
     * @param string $place
     * @param bool $isHeld whether to read what is there now, whatever this transaction read before, and hold it
     * @return list<int>
     */
    private function read(string $place, bool $isHeld): array
    {
        $select = $this->database->connection()->select()
            ->from($this->database->table(self::SLIDERS), [self::SLIDER])
            ->where(self::PLACE . ' = ?', $place)
            ->order([self::RANK, self::SLIDER])
            ->forUpdate($isHeld);

        return array_map(
            static fn (array $row): int => (int) ($row[self::SLIDER] ?? 0),
            $this->database->rows($select)
        );
    }
}
