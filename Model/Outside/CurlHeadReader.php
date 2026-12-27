<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

/**
 * Asks with curl, and hangs up when the body begins
 *
 * Curl is told where the name stands, uses no proxy and follows nothing, so it reaches the given address only.
 */
class CurlHeadReader implements HeadReaderInterface
{
    private const AGENT = 'Mozilla/5.0 (compatible; link check)';

    /**
     * @inheritDoc
     */
    public function read(string $url, string $host, int $port, string $address, float $seconds): ?array
    {
        $handle = curl_init();
        if ($handle === false || $url === '') {
            return null;
        }
        $location = '';
        curl_setopt_array($handle, [
            CURLOPT_URL => $url,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_RESOLVE => $host === $address ? [] : [sprintf(
                '%s:%d:%s',
                $host,
                $port,
                str_contains($address, ':') ? '[' . $address . ']' : $address
            )],
            CURLOPT_TIMEOUT_MS => max(1, (int) ceil($seconds * 1000)),
            CURLOPT_NOSIGNAL => true,
            CURLOPT_USERAGENT => self::AGENT,
            CURLOPT_HEADERFUNCTION => static function (\CurlHandle $handle, string $line) use (&$location): int {
                if (preg_match('~^location:(.*)$~is', $line, $found) === 1) {
                    $location = trim($found[1]);
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static fn (\CurlHandle $handle, string $body): int => 0,
        ]);
        curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        return $status === 0 ? null : ['status' => $status, 'location' => $location];
    }
}
