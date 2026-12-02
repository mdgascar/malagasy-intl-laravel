<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Tests;

use Mdgascar\MalagasyIntl\Malagasy;

final class MalagasyBindingTest extends TestCase
{
    private const int AMOUNT = 1500;
    private const string SYMBOL_FIRST = "Ar\u{00A0}1\u{00A0}500";
    private const string DEFAULT_LAYOUT = "1\u{00A0}500\u{00A0}Ar";
    private const string OPTION_SYMBOL_POSITION = 'symbol_position';
    private const string BEFORE = 'before';

    public function testTheFacadeWritesMoneyInTheConfiguredLayout(): void
    {
        self::assertSame(self::DEFAULT_LAYOUT, $this->app?->make(Malagasy::class)->money(self::AMOUNT));

        $this->useAriaryOption(self::OPTION_SYMBOL_POSITION, self::BEFORE);

        self::assertSame(self::SYMBOL_FIRST, $this->app?->make(Malagasy::class)->money(self::AMOUNT));
    }
}
