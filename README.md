<p align="center"><img src="https://raw.githubusercontent.com/mdgascar/.github/main/profile/assets/mark.png" alt="md.gascar" width="72"></p>

# malagasy-intl-laravel

[![CI](https://github.com/mdgascar/malagasy-intl-laravel/actions/workflows/ci.yml/badge.svg)](https://github.com/mdgascar/malagasy-intl-laravel/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/mdgascar/malagasy-intl-laravel)](https://packagist.org/packages/mdgascar/malagasy-intl-laravel)

Laravel validation rules, Eloquent casts and Blade directives for Malagasy phone
numbers, Ariary amounts, number words and dates. Laravel 12 and 13, PHP 8.3+.

All the parsing and formatting comes from [mdgascar/malagasy-intl](https://github.com/mdgascar/malagasy-intl-php),
which follows the shared [malagasy-intl spec](https://github.com/mdgascar/malagasy-intl-spec). This
package only wires it into Laravel. Docs and playground:
[mdgascar.github.io/malagasy-docs](https://mdgascar.github.io/malagasy-docs/).

```sh
composer require mdgascar/malagasy-intl-laravel
```

Laravel discovers the service provider on its own.

The core `Malagasy` facade is bound in the container with your `ariary` config: `app(Malagasy::class)->money(1500)`, or type-hint `Malagasy` in a constructor.

## Requirements

PHP 8.3, 8.4 or 8.5 with Laravel 12 or 13. Full list:
[Supported versions](https://mdgascar.github.io/malagasy-docs/docs/supported-versions/).

## Validation

```php
use Mdgascar\MalagasyIntl\Laravel\Rules\AriaryAmount;
use Mdgascar\MalagasyIntl\Laravel\Rules\MalagasyPhone;

$request->validate([
    'phone' => ['required', 'mg_phone'],   // or new MalagasyPhone()
    'mobile' => ['required', 'mg_phone:mobile'], // mobile only, e.g. for SMS
    'total' => ['required', 'mg_ariary'],  // or an AriaryAmount parameter of rules()
]);
```

| Rule                                                       | Passes for                                                                                                                 | Fails for                                                     |
| ---------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------- |
| `mg_phone` / `MalagasyPhone`                               | `034 12 345 67`, `+261 34 12 345 67`, `020 22 421 19` (fixed line)                                                         | `031 12 345 67` (no operator), anything not text              |
| `mg_phone:mobile` / `MalagasyPhone(PhoneLineType::Mobile)` | `034 12 345 67`                                                                                                            | `020 22 421 19` (fixed line)                                  |
| `mg_ariary` / `AriaryAmount`                               | `Ar 1 500`, `1.500 Ar`, `1 500,50`, `1500` from JSON; negatives only with `mg_ariary:negative` or `sign: AllowedSign::Any` | `- 1`, `1.5` (a dot is not a decimal point by default), `abc` |
| `mg_words` / `MalagasyText(ReadableText::Words)`           | `iraika amby roapolo`                                                                                                      | `abc`                                                         |
| `mg_ordinal` / `MalagasyText(ReadableText::Ordinal)`       | `fahatelo`                                                                                                                 | `telo`                                                        |
| `mg_date` / `MalagasyText(ReadableText::Date)`             | `2026-11-23`, `23 Novambra 2026`                                                                                           | `2026-02-30`                                                  |
| `mg_time` / `MalagasyText(ReadableText::Time)`             | `14:30`, `amin'ny roa ora sy telopolo minitra tolakandro`                                                                  | `25:00`                                                       |
| `mg_datetime` / `MalagasyText(ReadableText::DateTime)`     | `2026-11-23T14:30`                                                                                                         | `2026-11-23`                                                  |

Outside a rules array, `(new MalagasyPhone())->passes($value)` returns the same answer as a
bool. `new AriaryAmount($settings)` reads with other `AriaryFormatSettings` (from the core) than the app's config. In a form request, type-hint it: `rules(AriaryAmount $total)` gets the app's config from the container, and `$total->allowing(AllowedSign::Any)` also accepts negative amounts.

Messages come in English and French and follow the app locale. To change them or add a
language, run `php artisan vendor:publish --tag=malagasy-intl-lang` and edit or add
`lang/vendor/malagasy-intl/{locale}/validation.php`, or use Laravel's usual custom messages.
In another locale without its own file, Laravel falls back to the English message.

## Eloquent casts

```php
use Mdgascar\MalagasyIntl\Laravel\Casts\AsAriary;
use Mdgascar\MalagasyIntl\Laravel\Casts\AsPhoneNumber;

final class Order extends Model
{
    protected function casts(): array
    {
        return [
            'phone' => AsPhoneNumber::class, // string column, stored as E.164: +261341234567
            'total' => AsAriary::class,      // integer or decimal column, exact digits
        ];
    }
}

$order = Order::create(['phone' => '034 12 345 67', 'total' => 'Ar 1 500']);

$order->phone->operator;  // Operator::Yas
$order->phone->e164;      // '+261341234567'
$order->total->amount();  // 1500
$order->total->digits;    // '1500' (stored as is, never rounded)
$order->total->spell();   // 'dimanjato sy arivo ariary'
```

Assigning parses the value, so an invalid phone number or amount throws
`MalagasyIntlException` before it reaches the database. Validate input first.

## Blade

```blade
@ariary($order->total)     {{-- 1 500 Ar --}}
@mgPhone($order->phone)    {{-- 034 12 345 67 --}}
@mgSpell(2026)             {{-- enina amby roapolo sy roa arivo --}}
@mgOrdinal(3)              {{-- fahatelo --}}
@mgTime('14:30')           {{-- amin'ny roa ora sy telopolo minitra tolakandro --}}
@mgDateTime($order->created_at) {{-- 23 Novambra 2026 amin'ny roa ora sy telopolo minitra tolakandro --}}
@mgPhoneInput($old)       {{-- 034 12 34: a phone field as typed --}}
@mgAmountInput($old)      {{-- 1 500: an amount field as typed --}}
@mgDate($order->created_at) {{-- 27 Novambra 2026 --}}

@mgPhone($order->phone, \Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumberFormat::International)
@mgSpell(30000000, \Mdgascar\MalagasyIntl\NumberWords\NumberSystem::Traditional) {{-- telo safatsiroa --}}
@mgDate($order->created_at, \Mdgascar\MalagasyIntl\DateTime\DateStyle::Numeric)
```

Each directive takes the typed value (`Ariary`, `PhoneNumber`, any `DateTimeInterface`
such as Carbon) or the raw one (an int, phone text, an ISO date such as `2026-11-27`). It
prints nothing for `null`, and escapes its output.

## Configuration

Only Ariary amounts have options. Publish the config with
`php artisan vendor:publish --tag=malagasy-intl`, or set the environment variables:

| Key                       | Env                                     | Values                          | Default  |
| ------------------------- | --------------------------------------- | ------------------------------- | -------- |
| `ariary.grouping`         | `MALAGASY_INTL_ARIARY_GROUPING`         | `space`, `dot`, `comma`, `none` | `space`  |
| `ariary.symbol_position`  | `MALAGASY_INTL_ARIARY_SYMBOL_POSITION`  | `after`, `before`               | `after`  |
| `ariary.currency_display` | `MALAGASY_INTL_ARIARY_CURRENCY_DISPLAY` | `symbol`, `code` (`MGA`)        | `symbol` |
| `ariary.decimal`          | `MALAGASY_INTL_ARIARY_DECIMAL`          | `comma`, `dot`                  | `comma`  |

`@ariary` writes with these options. `mg_ariary` and `AsAriary` read every Malagasy
separator (space or dot) with the configured decimal separator. With `grouping` set to
`comma` they read English-style text such as `1,500.50` instead; with `none` they read only
plain numbers such as `1500,50`. An unknown value, or the
same character for grouping and decimal, throws `InvalidArgumentException` naming the key.

## Versioning

This package has its own version number, following Semantic Versioning, and it says which
`mdgascar/malagasy-intl` versions it works with. Changes are listed in [CHANGELOG.md](CHANGELOG.md).

## Contributing

See [CONTRIBUTING.md](.github/CONTRIBUTING.md) and the organisation
[contributing guide](https://github.com/mdgascar/.github/blob/main/CONTRIBUTING.md).

## License

[MIT](LICENSE)
