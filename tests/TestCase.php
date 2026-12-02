<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Tests;

use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\Laravel\BladeDirectives;
use Mdgascar\MalagasyIntl\Laravel\MalagasyIntlServiceProvider;
use Mdgascar\MalagasyIntl\Malagasy;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    /**
     * @param \Illuminate\Foundation\Application $app
     *
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [MalagasyIntlServiceProvider::class];
    }

    /**
     * Sets one `malagasy-intl.ariary` option before the package reads it.
     */
    protected function useAriaryOption(string $key, string $value): void
    {
        $this->app?->forgetInstance(AriaryFormatSettings::class);
        $this->app?->forgetInstance(BladeDirectives::class);
        $this->app?->forgetInstance(Malagasy::class);
        config()->set(MalagasyIntlServiceProvider::NAME . '.ariary.' . $key, $value);
    }
}
