<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Store;

use Hryvinskyi\ContentSlider\Model\Store\CodeTakenException;
use Hryvinskyi\ContentSlider\Model\Store\Database;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use PHPUnit\Framework\TestCase;

/**
 * When another request takes a code first, everything that was written together is written once more
 */
class DatabaseTest extends TestCase
{
    /**
     * @var int
     */
    private int $level = 0;

    /**
     * A part that stands inside other work cannot begin again by itself: what was written before it is lost as well
     *
     * @return void
     */
    public function testWorkIsDoneAgainFromItsBeginningWhenACodeWasTakenInAPartOfIt(): void
    {
        $database = $this->database();
        $steps = [];

        $done = $database->together(function () use ($database, &$steps): string {
            $steps[] = 'begin';

            return $database->together(function () use (&$steps): string {
                $steps[] = 'write';

                return count($steps) === 2 ? self::refuse() : 'saved';
            });
        });

        self::assertSame(['saved', ['begin', 'write', 'begin', 'write'], 0], [$done, $steps, $this->level]);
    }

    /**
     * @return void
     */
    public function testACodeThatIsTakenEveryTimeStopsTheWork(): void
    {
        $tries = 0;
        $refusal = null;

        try {
            $this->database()->together(static function () use (&$tries): string {
                return ++$tries > 2 ? 'saved' : self::refuse();
            });
        } catch (CodeTakenException $taken) {
            $refusal = $taken->getMessage();
        }

        self::assertSame(['Taken.', 2, 0], [$refusal, $tries, $this->level]);
    }

    /**
     * Say that another request took the code
     *
     * @return never
     */
    private static function refuse(): never
    {
        throw new CodeTakenException('Taken.');
    }

    /**
     * Get the database over a connection that only counts its transactions
     *
     * @return Database
     */
    private function database(): Database
    {
        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('getTransactionLevel')->willReturnCallback(fn (): int => $this->level);
        $connection->method('beginTransaction')->willReturnCallback(fn (): int => ++$this->level);
        $connection->method('commit')->willReturnCallback(fn (): int => --$this->level);
        $connection->method('rollBack')->willReturnCallback(fn (): int => --$this->level);
        $resource = $this->createStub(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);

        return new Database($resource);
    }
}
