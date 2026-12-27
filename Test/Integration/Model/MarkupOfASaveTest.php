<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model;

use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Magento\Backend\Model\Auth;
use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Framework\Authorization\RoleLocatorInterface;
use Magento\TestFramework\Bootstrap as TestBootstrap;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * Which markup a person of the shop may write into a slider
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class MarkupOfASaveTest extends SliderTestCase
{
    public function testTheRightToEditPagesDecidesOverTheMarkupOfTheTextsASaveChanges(): void
    {
        $this->service(Auth::class)->login(TestBootstrap::ADMIN_NAME, TestBootstrap::ADMIN_PASSWORD);
        $slider = $this->save([
            'items' => [
                Documents::item(['text' => Documents::text(
                    '<p onclick="x()">Bags</p><script>x()</script><iframe src="/x"></iframe>'
                )]),
                Documents::item(['text' => Documents::text('<p>Shoes</p>')]),
            ],
        ]);
        self::assertSame(['<p>Bags</p>', '<p>Shoes</p>'], $this->texts($slider));

        $role = $this->service(RoleLocatorInterface::class)->getAclRoleId();
        self::assertIsScalar($role, 'Nobody is signed in.');
        $this->service(AclBuilder::class)->getAcl()->deny((string) $role, 'Magento_Cms::save');
        $items = $this->said($slider)['items'];
        self::assertIsArray($items);
        self::assertInstanceOf(\stdClass::class, $items[1]);
        $items[1]->text = Documents::text('<p>Red <b>shoes</b></p>');

        $this->resave($slider, ['from' => '2026-11-26', 'items' => $items]);

        self::assertSame(['<p>Bags</p>', 'Red shoes'], $this->texts($this->stored($slider)));
    }

    /**
     * Get the texts of the items
     *
     * @param SliderInterface $slider
     * @return list<string>
     */
    private function texts(SliderInterface $slider): array
    {
        $texts = [];
        foreach ($slider->getItems() as $item) {
            $texts[] = $item->getText()->getShared();
        }

        return $texts;
    }
}
