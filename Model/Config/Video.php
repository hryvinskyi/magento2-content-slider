<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Config;

use Hryvinskyi\ContentSliderApi\Api\Config\VideoInterface;
use Magento\Framework\Encryption\EncryptorInterface;

/**
 * Reads how videos of other hosts are treated
 */
class Video implements VideoInterface
{
    /**
     * @param ShopSettings $settings
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        private readonly ShopSettings $settings,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAsking(int $storeId): string
    {
        return $this->settings->text(self::XML_PATH_ASK, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function usesNoCookieAddress(int $storeId): bool
    {
        return $this->settings->flag(self::XML_PATH_NO_COOKIE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getYouTubeKey(): string
    {
        $kept = $this->settings->text(self::XML_PATH_YOUTUBE_KEY);

        return $kept === '' ? '' : $this->encryptor->decrypt($kept);
    }
}
