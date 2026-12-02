<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Tests;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\Laravel\AriaryFormatConfig;
use PHPUnit\Framework\TestCase;

final class AriaryFormatConfigTest extends TestCase
{
    private const float DECIMAL_AMOUNT = 1500.5;

    public function testAnEmptyConfigKeepsTheCoreDefaults(): void
    {
        $options = AriaryFormatConfig::read([]);

        self::assertSame(Grouping::Space, $options->grouping);
        self::assertSame(SymbolPosition::After, $options->symbolPosition);
        self::assertSame(DecimalSeparator::Comma, $options->decimal);
    }

    public function testTheConfigPicksEachOption(): void
    {
        $options = AriaryFormatConfig::read([
            AriaryFormatConfig::GROUPING => 'comma',
            AriaryFormatConfig::SYMBOL_POSITION => 'after',
            AriaryFormatConfig::DECIMAL => 'dot',
            AriaryFormatConfig::CURRENCY_DISPLAY => 'code',
        ]);

        self::assertSame(self::nbsp('1,500.5 MGA'), $options->format(Ariary::fromFloat(self::DECIMAL_AMOUNT)));
    }

    public function testAnUnknownValueNamesTheKeyAndTheChoices(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('malagasy-intl.ariary.grouping must be one of "space", "dot", "comma", "none", got \'tab\'.');

        AriaryFormatConfig::read([AriaryFormatConfig::GROUPING => 'tab']);
    }

    public function testANonTextValueIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('malagasy-intl.ariary.decimal must be one of "comma", "dot", got true.');

        AriaryFormatConfig::read([AriaryFormatConfig::DECIMAL => true]);
    }

    public function testTheSameGroupingAndDecimalIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('malagasy-intl.ariary: grouping and decimal cannot both be "dot".');

        AriaryFormatConfig::read([AriaryFormatConfig::GROUPING => 'dot', AriaryFormatConfig::DECIMAL => 'dot']);
    }

    /**
     * The core writes U+00A0 (no-break space) between groups and after the symbol.
     */
    private static function nbsp(string $text): string
    {
        return str_replace(' ', "\u{00A0}", $text);
    }
}
