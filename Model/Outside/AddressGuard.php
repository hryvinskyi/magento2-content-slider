<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

/**
 * Decides which addresses the server may ask, and where in the network
 *
 * Anybody who may edit a slider can write an address, so the server never lets one lead it inside its own network. The
 * name is resolved here, once, and the caller asks the address that was found: a name that changes meanwhile leads
 * nowhere else.
 */
class AddressGuard
{
    private const PORTS = ['http' => 80, 'https' => 443];

    /**
     * What a name server and every web client read alike: no escaped signs, and no last part that makes it a number
     */
    private const NAME = '~^(?:[a-z0-9_\-]+\.)*(?!(?:\d+|0x[0-9a-f]*)$)[a-z0-9_\-]+$~i';

    /**
     * @param HostResolverInterface $names
     * @param InsideNetworks $inside
     */
    public function __construct(
        private readonly HostResolverInterface $names,
        private readonly InsideNetworks $inside
    ) {
    }

    /**
     * Look at an address
     *
     * @param string $url
     * @return array{url: string, host: string, port: int, address: string}|null null for one the server may not ask;
     *     the address is '' for a name nobody knows
     */
    public function look(string $url): ?array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $written = $parts['host'] ?? '';
        if ($parts === false || !isset(self::PORTS[$scheme]) || $written === '') {
            return null;
        }
        $port = $parts['port'] ?? self::PORTS[$scheme];
        if (isset($parts['user']) || isset($parts['pass']) || !in_array($port, self::PORTS, true)) {
            return null;
        }

        $literal = trim($written, '[]');
        $isLiteral = filter_var($literal, FILTER_VALIDATE_IP) !== false;
        $host = $isLiteral ? $literal : $this->getName($written);
        $addresses = $isLiteral ? [$literal] : ($host === '' ? [] : $this->names->resolve($host));
        foreach ($addresses as $address) {
            if ($this->inside->has($address)) {
                return null;
            }
        }

        return $host === '' ? null : [
            'url' => $scheme . '://' . ($isLiteral ? $written : $host)
                . (isset($parts['port']) ? ':' . $port : '')
                . $this->getPath($parts['path'] ?? '/')
                . (isset($parts['query']) ? '?' . $this->getPath($parts['query']) : ''),
            'host' => $host,
            'port' => $port,
            'address' => $addresses[0] ?? '',
        ];
    }

    /**
     * Get the name of a host as name servers know it
     *
     * @param string $host
     * @return string '' for what cannot be a name
     */
    private function getName(string $host): string
    {
        $name = rtrim((string) idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46), '.');

        return preg_match(self::NAME, $name) === 1 ? $name : '';
    }

    /**
     * Write the signs an address may not have as they are sent
     *
     * @param string $part
     * @return string
     */
    private function getPath(string $part): string
    {
        return (string) preg_replace_callback(
            '~[^\x21-\x7E]~',
            static fn (array $found): string => rawurlencode($found[0]),
            $part
        );
    }
}
