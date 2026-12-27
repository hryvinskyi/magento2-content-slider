<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Type;

/**
 * The tabs the settings of the module's types stand in
 */
enum SettingGroup: string
{
    /** What is special about the type; the tab has the type's name */
    case Own = 'own';
    case Media = 'media';
    case Content = 'content';
    case General = 'general';
}
