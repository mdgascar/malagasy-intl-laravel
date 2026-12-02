<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Tests;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\Laravel\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AriaryFormatSettingsTest extends TestCase
{
    private const int AMOUNT = 1500;
    private const float DECIMAL_AMOUNT = 1500.5;

    public function testAnEmptyConfigKeepsTheCoreDefaults(): void
    {
        $options = AriaryFormatSettings::fromConfig([]);

        self::assertSame(Grouping::Space, $options->grouping);
        self::assertSame(SymbolPosition::After, $options->symbolPosition);
        self::assertSame(DecimalSeparator::Comma, $options->decimal);
    }

    public function testTheConfigPicksEachOption(): void
    {
        $options = AriaryFormatSettings::fromConfig([
            AriaryFormatSettings::GROUPING => 'comma',
            AriaryFormatSettings::SYMBOL_POSITION => 'after',
            AriaryFormatSettings::DECIMAL => 'dot',
            AriaryFormatSettings::CURRENCY_DISPLAY => 'code',
        ]);

        self::assertSame(self::nbsp('1,500.5 MGA'), $options->format(Ariary::fromFloat(self::DECIMAL_AMOUNT)));
    }

    public function testAnUnknownValueNamesTheKeyAndTheChoices(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('malagasy-intl.ariary.grouping must be one of "space", "dot", "comma", "none", got \'tab\'.');

        AriaryFormatSettings::fromConfig([AriaryFormatSettings::GROUPING => 'tab']);
    }

    public function testANonTextValueIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('malagasy-intl.ariary.decimal must be one of "comma", "dot", got true.');

        AriaryFormatSettings::fromConfig([AriaryFormatSettings::DECIMAL => true]);
    }

    public function testTheSameGroupingAndDecimalIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('malagasy-intl.ariary: grouping and decimal cannot both be "dot".');

        AriaryFormatSettings::fromConfig([AriaryFormatSettings::GROUPING => 'dot', AriaryFormatSettings::DECIMAL => 'dot']);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function readableAmounts(): iterable
    {
        yield 'an Ariary' => [Ariary::fromInt(self::AMOUNT)];
        yield 'an int' => [self::AMOUNT];
        yield 'a float' => [(float) self::AMOUNT];
        yield 'Malagasy text with spaces' => ['Ar 1 500'];
        yield 'Malagasy text with a dot' => ['1.500 Ar'];
    }

    #[DataProvider('readableAmounts')]
    public function testParseAcceptsAnAmountInEveryFormAnAppHasIt(mixed $value): void
    {
        self::assertEquals(self::AMOUNT, AriaryFormatSettings::fromConfig([])->parse($value)->amount());
    }

    public function testParseUsesTheConfiguredDecimalSeparator(): void
    {
        $options = AriaryFormatSettings::fromConfig([AriaryFormatSettings::DECIMAL => 'dot']);

        self::assertSame(self::DECIMAL_AMOUNT, $options->parse('1 500.5')->amount());
    }

    public function testEnglishStyleConfigReadsEnglishStyleText(): void
    {
        $options = AriaryFormatSettings::fromConfig([AriaryFormatSettings::GROUPING => 'comma', AriaryFormatSettings::DECIMAL => 'dot']);

        self::assertSame(self::DECIMAL_AMOUNT, $options->parse('1,500.5')->amount());
        self::assertNull($options->tryParse('1 500'));
    }

    public function testNoGroupingConfigReadsOnlyPlainNumbers(): void
    {
        $options = AriaryFormatSettings::fromConfig([AriaryFormatSettings::GROUPING => 'none']);

        self::assertSame(self::DECIMAL_AMOUNT, $options->parse('1500,5')->amount());
        self::assertNull($options->tryParse('1 500'));
    }

    public function testParseRejectsOtherTypesWithInvalidType(): void
    {
        try {
            AriaryFormatSettings::fromConfig([])->parse([self::AMOUNT]);
            self::fail('Expected MalagasyIntlException');
        } catch (MalagasyIntlException $exception) {
            self::assertSame(ErrorCode::InvalidType, $exception->errorCode);
        }
    }

    public function testTryParseReturnsNullForInvalidInput(): void
    {
        $options = AriaryFormatSettings::fromConfig([]);

        self::assertNull($options->tryParse(INF));
        self::assertNull($options->tryParse('abc'));
        self::assertNull($options->tryParse(null));
    }

    /**
     * The core writes U+00A0 (no-break space) between groups and after the symbol.
     */
    private static function nbsp(string $text): string
    {
        return str_replace(' ', "\u{00A0}", $text);
    }
}
