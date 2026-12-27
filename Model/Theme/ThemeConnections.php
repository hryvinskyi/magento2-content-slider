<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Theme;

use Hryvinskyi\ContentSliderApi\Api\Theme\ThemeConnectionInterface;
use Hryvinskyi\ContentSliderApi\Api\Theme\ThemeConnectionsInterface;

/**
 * Holds the connections the installed modules registered
 *
 * The first one that fits the theme is taken. A connection for a narrower family of themes stands before a wider one:
 * the `sortOrder` of its entry in `di.xml` is lower.
 */
class ThemeConnections implements ThemeConnectionsInterface
{
    /**
     * @var list<ThemeConnectionInterface>
     */
    private readonly array $connections;

    /**
     * @param array<array-key,mixed> $connections in the order they are asked
     * @throws \InvalidArgumentException when an entry is no connection
     */
    public function __construct(array $connections = [])
    {
        $typed = [];
        foreach ($connections as $name => $connection) {
            if (!$connection instanceof ThemeConnectionInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'The theme connection "%s" does not implement %s.',
                    $name,
                    ThemeConnectionInterface::class
                ));
            }
            $typed[] = $connection;
        }
        $this->connections = $typed;
    }

    /**
     * @inheritDoc
     */
    public function describe(int $storeId): ?string
    {
        foreach ($this->connections as $connection) {
            if ($connection->fits($storeId)) {
                return $connection->getDescription();
            }
        }

        return null;
    }
}
