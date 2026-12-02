<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;

final class BladeTest extends TestCase
{
    private const int AMOUNT = 1500;
    private const float DECIMAL_AMOUNT = 1500.5;
    private const string E164 = '+261341234567';
    private const int WORDS_NUMBER = 21;
    private const int ORDINAL_NUMBER = 3;
    private const float WORDS_DECIMAL = 0.5;
    /** 30 000 000: 'telopolo tapitrisa' in the standard system. */
    private const int TRADITIONAL_NUMBER = 30_000_000;
    /** A float this large has lost its decimals; text keeps them (core spec words rule 13). */
    private const string EXACT_TEXT = '2000000000000000.9';
    private const array DIRECTIVE_NAMES = ['ariary', 'mgPhone', 'mgSpell', 'mgOrdinal', 'mgDate', 'mgTime', 'mgDateTime', 'mgPhoneInput', 'mgAmountInput'];
    private const string TYPED_PHONE = '0341234';
    private const string TYPED_AMOUNT = '1500';
    private const int YEAR = 2026;
    private const int MONTH = 11;
    private const int DAY = 23;
    private const string ISO_DATE = '2026-11-23';
    private const string ISO_DATE_TIME = '2026-11-23T14:30';
    private const string MORNING = '2026-11-23 07:15';
    private const string CLOCK_TIME = '14:30';
    private const string UNKNOWN_OPERATOR_PHONE = '031 12 345 67';
    private const string DATE_TIME_WORDS = '23 Novambra 2026 amin&#039;ny roa ora sy telopolo minitra tolakandro';
    private const string AFTERNOON_WORDS = 'amin&#039;ny roa ora sy telopolo minitra tolakandro';
    private const string MORNING_WORDS = 'amin&#039;ny fito ora sy dimy ambin&#039;ny folo minitra maraina';

    /**
     * @return iterable<string, array{string, array<string, mixed>, string}>
     */
    public static function directives(): iterable
    {
        yield 'ariary from an int' => ['@ariary($v)', ['v' => self::AMOUNT], self::nbsp('1 500 Ar')];
        yield 'ariary from an Ariary' => ['@ariary($v)', ['v' => Ariary::fromFloat(self::DECIMAL_AMOUNT)], self::nbsp('1 500,5 Ar')];
        yield 'phone from text' => ['@mgPhone($v)', ['v' => self::E164], '034 12 345 67'];
        yield 'phone with a format' => [
            '@mgPhone($v, \Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumberFormat::International)',
            ['v' => PhoneNumber::parse(self::E164)],
            '+261 34 12 345 67',
        ];
        yield 'words from an int' => ['@mgSpell($v)', ['v' => self::WORDS_NUMBER], 'iraika amby roapolo'];
        yield 'words from a float' => ['@mgSpell($v)', ['v' => self::WORDS_DECIMAL], 'aotra faingo dimy'];
        yield 'spell exact decimal text' => ['@mgSpell($v)', ['v' => self::EXACT_TEXT], 'roa tapitrisa lavitrisa faingo sivy'];
        yield 'words in the traditional system' => [
            '@mgSpell($v, \Mdgascar\MalagasyIntl\NumberWords\NumberSystem::Traditional)',
            ['v' => self::TRADITIONAL_NUMBER],
            'telo safatsiroa',
        ];
        yield 'phone typed' => ['@mgPhoneInput($v)', ['v' => self::TYPED_PHONE], '034 12 34'];
        yield 'phone typed, nothing' => ['@mgPhoneInput($v)', ['v' => null], ''];
        yield 'amount typed' => ['@mgAmountInput($v)', ['v' => self::TYPED_AMOUNT], "1\u{00A0}500"];
        yield 'amount typed, nothing' => ['@mgAmountInput($v)', ['v' => null], ''];
        yield 'date and time from text' => ['@mgDateTime($v)', ['v' => self::ISO_DATE_TIME], self::DATE_TIME_WORDS];
        yield 'date and time from a DateTime' => [
            '@mgDateTime($v, \Mdgascar\MalagasyIntl\DateTime\DateStyle::Full)',
            ['v' => new \DateTimeImmutable(self::MORNING)],
            'Alatsinainy 23 Novambra 2026 ' . self::MORNING_WORDS,
        ];
        yield 'time from text' => ['@mgTime($v)', ['v' => self::CLOCK_TIME], self::AFTERNOON_WORDS];
        yield 'time from a DateTime' => ['@mgTime($v)', ['v' => new \DateTimeImmutable(self::MORNING)], self::MORNING_WORDS];
        yield 'ordinal' => ['@mgOrdinal($v)', ['v' => self::ORDINAL_NUMBER], 'fahatelo'];
        yield 'ordinal of one' => ['@mgOrdinal($v)', ['v' => 1], 'voalohany'];
        yield 'date from a DateTime' => [
            '@mgDate($v)',
            ['v' => new \DateTimeImmutable(\sprintf('%d-%02d-%02d', self::YEAR, self::MONTH, self::DAY))],
            '23 Novambra 2026',
        ];
        yield 'date from text with a style' => [
            '@mgDate($v, \Mdgascar\MalagasyIntl\DateTime\DateStyle::Numeric)',
            ['v' => self::ISO_DATE],
            '23/11/2026',
        ];
        foreach (self::DIRECTIVE_NAMES as $name) {
            yield "@{$name} prints nothing for null" => ["@{$name}(\$v)", ['v' => null], ''];
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('directives')]
    public function testEachDirectivePrintsTheValueInMalagasy(string $template, array $data, string $expected): void
    {
        self::assertSame($expected, self::render($template, $data));
    }

    public function testAriaryFollowsTheConfig(): void
    {
        $this->useAriaryOption('grouping', 'dot');
        $this->useAriaryOption('symbol_position', 'after');

        self::assertSame(self::nbsp('1.500 Ar'), self::render('@ariary($v)', ['v' => self::AMOUNT]));
    }

    public function testAnInvalidValueThrows(): void
    {
        try {
            self::render('@mgPhone($v)', ['v' => self::UNKNOWN_OPERATOR_PHONE]);
            self::fail('Expected an exception');
        } catch (\Exception $exception) {
            self::assertInstanceOf(ViewException::class, $exception);
            self::assertInstanceOf(MalagasyIntlException::class, $exception->getPrevious());
        }
    }

    /**
     * Renders with a fresh compile, so no cached view hides a directive from the test.
     *
     * @param array<string, mixed> $data
     */
    private static function render(string $template, array $data): string
    {
        return Blade::render($template, $data, deleteCachedView: true);
    }

    /**
     * The core writes U+00A0 (no-break space) between groups and after the symbol.
     */
    private static function nbsp(string $text): string
    {
        return str_replace(' ', "\u{00A0}", $text);
    }
}
