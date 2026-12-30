<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Base\Library\View;

class ViewUtility
{
    public static function registerViewPaths($view, $module = null): void
    {
        foreach ([$module, 'base'] as $moduleName) {
            if ($moduleName === null || $moduleName === '') {
                continue;
            }

            $path = realpath(__DIR__ . '/../../../Resources/views/' . $moduleName);
            if ($path === false) {
                continue;
            }

            $view->addPath($path);
            $view->addPath($path, 'MarkticOffers');
        }
    }
}
