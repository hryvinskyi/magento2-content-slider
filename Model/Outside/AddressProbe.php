<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

/**
 * Finds out whether an address outside the shop answers
 *
 * Each redirect goes through the guard like the address itself. An answer that asks for a person, or refuses a
 * program, is an answer: only what is not found, was taken away or fails counts as none.
 */
class AddressProbe
{
    private const SECONDS = 5.0;
    private const REDIRECTS = 3;
    private const NOT_THERE = [404, 410];

    /**
     * @param AddressGuard $guard
     * @param HeadReaderInterface $reader
     * @param StopwatchInterface $stopwatch
     */
    public function __construct(
        private readonly AddressGuard $guard,
        private readonly HeadReaderInterface $reader,
        private readonly StopwatchInterface $stopwatch
    ) {
    }

    /**
     * Ask an address
     *
     * @param string $url
     * @return bool|null null when that cannot be found out: the server may not ask it, or it is redirected too often
     */
    public function answers(string $url): ?bool
    {
        $end = $this->stopwatch->seconds() + self::SECONDS;
        for ($step = 0; $step <= self::REDIRECTS; $step++) {
            $target = $this->guard->look($url);
            if ($target === null) {
                return null;
            }
            $left = $end - $this->stopwatch->seconds();
            $head = $target['address'] === '' || $left <= 0 ? null : $this->reader->read(
                $target['url'],
                $target['host'],
                $target['port'],
                $target['address'],
                $left
            );
            if ($head === null) {
                return false;
            }
            if ($head['status'] < 300 || $head['status'] > 399 || $head['location'] === '') {
                return $head['status'] < 500 && !in_array($head['status'], self::NOT_THERE, true);
            }
            $url = $this->follow($target['url'], $head['location']);
        }

        return null;
    }

    /**
     * Get the address a redirect names, seen from the one that answered
     *
     * @param string $from
     * @param string $location
     * @return string
     */
    private function follow(string $from, string $location): string
    {
        if (preg_match('~^[a-z][a-z0-9+.\-]*:~i', $location) === 1) {
            return $location;
        }
        preg_match('~^((https?:)//[^/?#]+)([^?#]*/)?([^/?#]*)~', $from, $parts);
        [, $origin, $scheme, $folder, $file] = $parts + ['', '', '', '/', ''];
        $beginnings = ['//' => $scheme, '/' => $origin, '?' => $origin . $folder . $file];
        foreach ($beginnings as $sign => $beginning) {
            if (str_starts_with($location, $sign)) {
                return $beginning . $location;
            }
        }

        return $origin . $folder . $location;
    }
}
