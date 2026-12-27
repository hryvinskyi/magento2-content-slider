<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Text;

use Magento\Framework\Authorization\RoleLocatorInterface;
use Magento\Framework\AuthorizationInterface;

/**
 * Asks whether the role of the person who is signed in may save CMS pages
 *
 * Without a role nobody is signed in and a program saves, which Magento would refuse every right.
 */
class RoleMarkupRight implements MarkupRightInterface
{
    private const RIGHT = 'Magento_Cms::save';

    /**
     * @param RoleLocatorInterface $roles
     * @param AuthorizationInterface $authorization
     */
    public function __construct(
        private readonly RoleLocatorInterface $roles,
        private readonly AuthorizationInterface $authorization
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isGiven(): bool
    {
        return (string) $this->roles->getAclRoleId() === '' || $this->authorization->isAllowed(self::RIGHT);
    }
}
