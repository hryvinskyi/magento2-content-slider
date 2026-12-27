<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Outside;

use Hryvinskyi\ContentSlider\Model\Outside\CurlHeadReader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * What the server does with one address, against a small web server of the test
 */
class CurlHeadReaderTest extends TestCase
{
    /**
     * A name that never resolves, so only the address it is given can lead the request anywhere
     */
    private const NAME = 'checked.invalid';

    /**
     * @var Process|null
     */
    private static ?Process $server = null;

    /**
     * @var int
     */
    private static int $port = 0;

    /**
     * @inheritDoc
     */
    public static function setUpBeforeClass(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            if (self::start()) {
                return;
            }
        }
        self::fail('The web server of the test did not start.');
    }

    /**
     * @inheritDoc
     */
    public static function tearDownAfterClass(): void
    {
        self::$server?->stop(3.0);
        self::$server = null;
    }

    public function testItGoesToTheGivenAddressAndNotToAProxy(): void
    {
        putenv('http_proxy=http://127.0.0.1:9');
        try {
            $answer = $this->read('/there');
        } finally {
            putenv('http_proxy');
        }

        self::assertSame(['status' => 200, 'location' => ''], $answer);
    }

    public function testARedirectIsToldAndNotFollowed(): void
    {
        self::assertSame(['status' => 302, 'location' => '/there'], $this->read('/moved'));
    }

    public function testOnlyTheHeadOfAnAnswerIsRead(): void
    {
        $started = microtime(true);

        self::assertSame(['status' => 200, 'location' => ''], $this->read('/endless'));
        self::assertLessThan(1.5, microtime(true) - $started);
    }

    public function testAnAnswerThatComesTooLateIsNone(): void
    {
        self::assertNull($this->read('/slow', 0.5));
    }

    /**
     * Read the head of an answer
     *
     * @param string $path
     * @param float $seconds
     * @return array{status: int, location: string}|null
     */
    private function read(string $path, float $seconds = 5.0): ?array
    {
        return (new CurlHeadReader())->read(
            'http://' . self::NAME . ':' . self::$port . $path,
            self::NAME,
            self::$port,
            '127.0.0.1',
            $seconds
        );
    }

    /**
     * Start the web server on a free port
     *
     * @return bool false when the port was taken meanwhile
     */
    private static function start(): bool
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            return false;
        }
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        self::$port = (int) substr($name, (int) strrpos($name, ':') + 1);
        self::$server = new Process(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, __DIR__ . '/_files/pages.php'],
            null,
            ['PHP_CLI_SERVER_WORKERS' => '1']
        );
        self::$server->start();

        return self::$server->waitUntil(
            static fn (string $type, string $output): bool => str_contains($output, 'started')
        );
    }
}
