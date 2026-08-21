<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $basePath = Application::inferBasePath();
        $cachedConfig = $basePath.'/bootstrap/cache/config.php';
        $temporaryConfig = $cachedConfig.'.testing';

        $restoreConfig = false;

        if (is_file($cachedConfig)) {
            rename($cachedConfig, $temporaryConfig);
            $restoreConfig = true;
        }

        try {
            $app = require Application::inferBasePath().'/bootstrap/app.php';
            $app->make(Kernel::class)->bootstrap();

            return $app;
        } finally {
            if ($restoreConfig) {
                rename($temporaryConfig, $cachedConfig);
            }
        }
    }
}
