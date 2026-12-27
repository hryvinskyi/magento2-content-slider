<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

/**
 * Knows the addresses that do not lead to the internet: private, loopback, link-local, multicast and reserved ones
 *
 * Of version 6 only one block is given out for the internet at all, so everything outside of it is inside, but for
 * version 4 addresses written as version 6: there the version 4 address decides.
 */
class InsideNetworks
{
    private const VERSION_4 = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.0.0.0/24',
        '192.0.2.0/24',
        '192.88.99.0/24',
        '192.168.0.0/16',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
        '224.0.0.0/4',
        '240.0.0.0/4',
    ];
    private const VERSION_6_INTERNET = '2000::/3';
    private const VERSION_6 = ['2001::/23', '2001:db8::/32', '2002::/16', '3fff::/20'];
    private const VERSION_4_IN_6 = ['::ffff:0:0/96', '64:ff9b::/96'];

    /**
     * Whether an address is inside
     *
     * @param string $address
     * @return bool true also for what is no address
     */
    public function has(string $address): bool
    {
        $bytes = filter_var($address, FILTER_VALIDATE_IP) === false ? false : inet_pton($address);
        if ($bytes === false) {
            return true;
        }
        if (strlen($bytes) === 16 && $this->isInOneOf($bytes, self::VERSION_4_IN_6)) {
            $bytes = substr($bytes, 12);
        }

        return strlen($bytes) === 4
            ? $this->isInOneOf($bytes, self::VERSION_4)
            : !$this->isInOneOf($bytes, [self::VERSION_6_INTERNET]) || $this->isInOneOf($bytes, self::VERSION_6);
    }

    /**
     * Whether an address is in one of some networks of its version
     *
     * @param string $bytes
     * @param list<string> $networks
     * @return bool
     */
    private function isInOneOf(string $bytes, array $networks): bool
    {
        foreach ($networks as $network) {
            [$start, $size] = explode('/', $network);
            if ($this->getStart($bytes, (int) $size) === inet_pton($start)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the first address of the network of a size an address is in
     *
     * @param string $bytes
     * @param int $size in bits
     * @return string
     */
    private function getStart(string $bytes, int $size): string
    {
        $bits = str_pad(str_repeat('1', $size), strlen($bytes) * 8, '0');

        return $bytes & pack('C*', ...array_map('bindec', str_split($bits, 8)));
    }
}
