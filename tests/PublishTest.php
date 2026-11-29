<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Tests;

use Illuminate\Support\ServiceProvider;
use Mdgascar\MalagasyIntl\Laravel\MalagasyIntlServiceProvider;

final class PublishTest extends TestCase
{
    public function testTheConfigAndTheTranslationsCanBePublished(): void
    {
        $config = ServiceProvider::pathsToPublish(MalagasyIntlServiceProvider::class, MalagasyIntlServiceProvider::NAME);
        $lang = ServiceProvider::pathsToPublish(MalagasyIntlServiceProvider::class, MalagasyIntlServiceProvider::LANG_TAG);

        self::assertSame([config_path('malagasy-intl.php')], array_values($config));
        self::assertSame([lang_path('vendor/malagasy-intl')], array_values($lang));
    }
}
