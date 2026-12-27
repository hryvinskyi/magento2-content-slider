<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

/**
 * Asks the name servers the system uses
 */
class DnsResolver implements HostResolverInterface
{
    private const RECORDS = [DNS_A => 'ip', DNS_AAAA => 'ipv6'];

    /**
     * @inheritDoc
     */
    public function resolve(string $host): array
    {
        $addresses = [];
        foreach (self::RECORDS as $type => $member) {
            foreach ($this->getRecords($host, $type) as $record) {
                $address = is_array($record) ? ($record[$member] ?? null) : null;
                if (is_string($address)) {
                    $addresses[] = $address;
                }
            }
        }

        return array_values(array_unique($addresses));
    }

    /**
     * Get the records of one type
     *
     * @param string $host
     * @param int $type
     * @return array<mixed> empty also when the servers cannot be asked, of which PHP warns
     */
    private function getRecords(string $host, int $type): array
    {
        try {
            return dns_get_record($host, $type) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }
}
