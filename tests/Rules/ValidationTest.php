<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Tests\Rules;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Mdgascar\MalagasyIntl\Ariary\AllowedSign;
use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\Laravel\Rules\AriaryAmount;
use Mdgascar\MalagasyIntl\Laravel\Rules\MalagasyPhone;
use Mdgascar\MalagasyIntl\Laravel\Rules\MalagasyText;
use Mdgascar\MalagasyIntl\Laravel\Tests\TestCase;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneLineType;
use Mdgascar\MalagasyIntl\ReadableText;
use PHPUnit\Framework\Attributes\DataProvider;

final class ValidationTest extends TestCase
{
    private const int NUMBER_NOT_TEXT = 20261123;
    private const string FIELD = 'field';
    private const string VALID_PHONE = '034 12 345 67';
    /** 031 is not assigned to any operator. */
    private const string UNKNOWN_OPERATOR_PHONE = '031 12 345 67';
    private const string VALID_AMOUNT = 'Ar 1 500,50';
    private const int JSON_AMOUNT = 1500;
    /** A dot is not a decimal point by default. */
    private const string DOT_DECIMAL_TEXT = '1.5';
    private const string PHONE_MESSAGE_EN = 'The field field must be a valid Malagasy phone number.';
    private const string MOBILE_MESSAGE_EN = 'The field field must be a valid Malagasy mobile number.';
    private const string FIXED_LINE_PHONE = '020 22 421 19';
    private const string MOBILE_RULE = MalagasyPhone::NAME . ':mobile';
    private const string AMOUNT_MESSAGE_EN = 'The field field must be a valid Ariary amount.';

    /**
     * @return iterable<string, array{mixed, mixed, bool}>
     */
    public static function cases(): iterable
    {
        foreach (['string rule' => MalagasyPhone::NAME, 'rule object' => new MalagasyPhone()] as $form => $rule) {
            yield "phone {$form}, valid" => [$rule, self::VALID_PHONE, true];
            yield "phone {$form}, international" => [$rule, '+261 34 12 345 67', true];
            yield "phone {$form}, unknown operator" => [$rule, self::UNKNOWN_OPERATOR_PHONE, false];
            yield "phone {$form}, not text" => [$rule, [self::VALID_PHONE], false];
            yield "phone {$form}, fixed line" => [$rule, self::FIXED_LINE_PHONE, true];
        }
        foreach (['string rule' => self::MOBILE_RULE, 'rule object' => new MalagasyPhone(PhoneLineType::Mobile)] as $form => $rule) {
            yield "mobile {$form}, mobile" => [$rule, self::VALID_PHONE, true];
            yield "mobile {$form}, fixed line" => [$rule, self::FIXED_LINE_PHONE, false];
        }
        foreach (['string rule' => AriaryAmount::NAME, 'rule object' => new AriaryAmount(new AriaryFormatSettings())] as $form => $rule) {
            yield "ariary {$form}, text" => [$rule, self::VALID_AMOUNT, true];
            yield "ariary {$form}, JSON number" => [$rule, self::JSON_AMOUNT, true];
            yield "ariary {$form}, negative" => [$rule, -self::JSON_AMOUNT, false];
            yield "ariary {$form}, a dot is not a decimal point" => [$rule, self::DOT_DECIMAL_TEXT, false];
            yield "ariary {$form}, not an amount" => [$rule, 'abc', false];
        }
        $negativeRule = AriaryAmount::NAME . ':' . AriaryAmount::NEGATIVE;
        foreach (['string rule' => $negativeRule, 'rule object' => (new AriaryAmount(new AriaryFormatSettings()))->allowing(AllowedSign::Any)] as $form => $rule) {
            yield "signed ariary {$form}, negative" => [$rule, -self::JSON_AMOUNT, true];
        }
    }

    /**
     * @return iterable<string, array{ReadableText, mixed, bool}>
     */
    public static function readableTexts(): iterable
    {
        yield 'words' => [ReadableText::Words, 'iraika amby roapolo', true];
        yield 'words, not words' => [ReadableText::Words, 'abc', false];
        yield 'words, not text' => [ReadableText::Words, [], false];
        yield 'ordinal' => [ReadableText::Ordinal, 'fahatelo', true];
        yield 'ordinal, a cardinal' => [ReadableText::Ordinal, 'telo', false];
        yield 'date in digits' => [ReadableText::Date, '2026-11-23', true];
        yield 'date in words' => [ReadableText::Date, '23 Novambra 2026', true];
        yield 'date, not a day' => [ReadableText::Date, '2026-02-30', false];
        yield 'date, not text' => [ReadableText::Date, self::NUMBER_NOT_TEXT, false];
        yield 'time in digits' => [ReadableText::Time, '14:30', true];
        yield 'time in words' => [ReadableText::Time, "amin'ny roa ora sy telopolo minitra tolakandro", true];
        yield 'time, not an hour' => [ReadableText::Time, '25:00', false];
        yield 'date and time in digits' => [ReadableText::DateTime, '2026-11-23T14:30', true];
        yield 'date and time in words' => [ReadableText::DateTime, "23 Novambra 2026 amin'ny roa ora sy telopolo minitra tolakandro", true];
        yield 'date and time, a date only' => [ReadableText::DateTime, '2026-11-23', false];
    }

    #[DataProvider('readableTexts')]
    public function testEachReadableTextPassesOrFailsInBothForms(ReadableText $kind, mixed $value, bool $passes): void
    {
        self::assertSame($passes, !$this->validate($value, $kind->value)->fails());
        self::assertSame($passes, !$this->validate($value, new MalagasyText($kind))->fails());
    }

    public function testTheMessageOfAReadableTextFollowsTheAppLocale(): void
    {
        $this->app?->setLocale('fr');

        self::assertSame(['Le champ field doit être une date valide.'], $this->validate('x', new MalagasyText(ReadableText::Date))->errors()->get(self::FIELD));
        self::assertSame(['Le champ field doit être une heure valide.'], $this->validate('x', ReadableText::Time->value)->errors()->get(self::FIELD));
    }

    #[DataProvider('cases')]
    public function testEachRulePassesOrFailsInBothForms(mixed $rule, mixed $value, bool $passes): void
    {
        self::assertSame($passes, !$this->validate($value, $rule)->fails());
    }

    /**
     * @return iterable<string, array{mixed, string, string}>
     */
    public static function messages(): iterable
    {
        yield 'phone string rule, en' => [MalagasyPhone::NAME, 'en', self::PHONE_MESSAGE_EN];
        yield 'phone rule object, en' => [new MalagasyPhone(), 'en', self::PHONE_MESSAGE_EN];
        yield 'ariary string rule, en' => [AriaryAmount::NAME, 'en', self::AMOUNT_MESSAGE_EN];
        yield 'ariary rule object, en' => [new AriaryAmount(new AriaryFormatSettings()), 'en', self::AMOUNT_MESSAGE_EN];
        yield 'phone string rule, fr' => [MalagasyPhone::NAME, 'fr', 'Le champ field doit être un numéro de téléphone malgache valide.'];
        yield 'mobile string rule, en' => [self::MOBILE_RULE, 'en', self::MOBILE_MESSAGE_EN];
        yield 'mobile rule object, en' => [new MalagasyPhone(PhoneLineType::Mobile), 'en', self::MOBILE_MESSAGE_EN];
        yield 'mobile string rule, fr' => [self::MOBILE_RULE, 'fr', 'Le champ field doit être un numéro de mobile malgache valide.'];
        yield 'ariary rule object, a locale without its own file falls back to en' => [new AriaryAmount(new AriaryFormatSettings()), 'mg', self::AMOUNT_MESSAGE_EN];
    }

    #[DataProvider('messages')]
    public function testTheMessageFollowsTheAppLocale(mixed $rule, string $locale, string $message): void
    {
        $this->app?->setLocale($locale);

        self::assertSame([$message], $this->validate('x', $rule)->errors()->get(self::FIELD));
    }

    public function testAnAppCustomMessageWins(): void
    {
        $validator = Validator::make(
            [self::FIELD => self::UNKNOWN_OPERATOR_PHONE],
            [self::FIELD => MalagasyPhone::NAME],
            [self::FIELD . '.' . MalagasyPhone::NAME => 'Bad :attribute.'],
        );

        self::assertSame(['Bad field.'], $validator->errors()->get(self::FIELD));
    }

    public function testAnAppTranslationForTheStringRuleWins(): void
    {
        Lang::addLines(['validation.' . MalagasyPhone::NAME => 'App :attribute.'], 'en');

        self::assertSame(['App field.'], $this->validate('x', MalagasyPhone::NAME)->errors()->get(self::FIELD));
    }

    public function testTheAriaryRuleReadsWithTheConfiguredConvention(): void
    {
        $this->useAriaryOption('grouping', 'comma');
        $this->useAriaryOption('decimal', 'dot');

        self::assertFalse($this->validate('1,500.50', AriaryAmount::NAME)->fails());
        self::assertTrue($this->validate(self::VALID_AMOUNT, $this->app?->make(AriaryAmount::class))->fails());
    }

    public function testTheContainerBuildsTheRuleAndASignCanBeAllowed(): void
    {
        $rule = $this->app?->make(AriaryAmount::class);

        self::assertInstanceOf(AriaryAmount::class, $rule);
        self::assertFalse($rule->passes(-self::JSON_AMOUNT));
        self::assertTrue($rule->allowing(AllowedSign::Any)->passes(-self::JSON_AMOUNT));
    }

    public function testARuleObjectCanBeGivenItsOwnOptions(): void
    {
        $rule = new AriaryAmount(new AriaryFormatSettings(Grouping::Comma, SymbolPosition::Before, DecimalSeparator::Dot));

        self::assertTrue($rule->passes('1,500.50'));
        self::assertFalse($rule->passes(self::VALID_AMOUNT));
    }

    private function validate(mixed $value, mixed $rule): ValidatorContract
    {
        return Validator::make([self::FIELD => $value], [self::FIELD => [$rule]]);
    }
}
