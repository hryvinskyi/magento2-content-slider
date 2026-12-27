<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Engine;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Filesystem\Directory\ReadFactory;

/**
 * Weighs files as their modules ship them
 *
 * A theme can put a file of its own in place of one; for a number that is rounded to kilobytes that is close enough.
 */
class ModuleFileWeight implements FileWeightInterface
{
    private const FOLDERS = ['view/frontend/web/', 'view/base/web/'];

    /**
     * @param ComponentRegistrarInterface $modules
     * @param ReadFactory $directories
     */
    public function __construct(
        private readonly ComponentRegistrarInterface $modules,
        private readonly ReadFactory $directories
    ) {
    }

    /**
     * @inheritDoc
     */
    public function weigh(array $files): int
    {
        return array_sum(array_map($this->weighOne(...), $files));
    }

    /**
     * Weigh a file
     *
     * @param string $file
     * @return int 0 for one that cannot be read
     */
    private function weighOne(string $file): int
    {
        $content = $this->read($file);

        return $content === '' ? 0 : strlen((string) gzencode($content));
    }

    /**
     * Read a file
     *
     * @param string $file
     * @return string '' for one that cannot be read
     */
    private function read(string $file): string
    {
        [$module, $path] = explode('::', $file, 2) + ['', ''];
        $folder = $path === '' ? null : $this->modules->getPath(ComponentRegistrar::MODULE, $module);
        if ($folder === null) {
            return '';
        }
        $directory = $this->directories->create($folder);
        foreach (self::FOLDERS as $web) {
            try {
                if ($directory->isFile($web . $path)) {
                    return $directory->readFile($web . $path);
                }
            } catch (FileSystemException | ValidatorException) {
                return '';
            }
        }

        return '';
    }
}
