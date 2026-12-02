# Changelog

`mdgascar/malagasy-intl-laravel` (formerly `mdgascar/mdg-utils-laravel`) follows Semantic Versioning with its own version number.
Merging `dev` into `main` tags the version in the first heading below and creates the
GitHub release; Packagist picks up the tag.

## 0.11.0

Rules and casts now take their settings by injection, so no rule or cast looks up the container
itself. **Breaking:**

| Before                                     | Now                                                                                            |
| ------------------------------------------ | ---------------------------------------------------------------------------------------------- |
| `new AriaryAmount()`                       | `new AriaryAmount($settings)`, or a `rules(AriaryAmount $total)` parameter the container fills |
| `new AriaryAmount(sign: AllowedSign::Any)` | `$total->allowing(AllowedSign::Any)`                                                           |
| `new AsAriary($settings)`                  | `new AriaryCast($settings)`; models still use `AsAriary::class`                                |

`'mg_ariary'` and `'mg_ariary:negative'` in a rules array, and `AsAriary::class` in a model, do not change.

## 0.10.0

Requires `mdgascar/malagasy-intl` ^0.17 (spec 0.16.0). **Breaking:** times are said with `ora`
(hour) after the hour (`amin'ny roa ora sy telopolo minitra tolakandro` for 14:30). Dates, times
and phone numbers also accept the forms databases and APIs write: one-digit month and day, a
time after a date, seconds, `9h30`, a time zone (read in Madagascar time, UTC+3), a `(0)` after
`+261` and a phone number stored as a number.

**Breaking:** two classes moved into the core, so Laravel and Symfony share one copy.

| Before                                               | Now                                                 |
| ---------------------------------------------------- | --------------------------------------------------- |
| `Mdgascar\MalagasyIntl\Laravel\AriaryFormatSettings` | `Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings` |
| `AriaryFormatSettings::fromConfig($section)`         | `AriaryFormatConfig::read($section)`                |
| `Mdgascar\MalagasyIntl\Laravel\Rules\AllowedSign`    | `Mdgascar\MalagasyIntl\Ariary\AllowedSign`          |

The core `Malagasy` facade is bound in the container with your `ariary` config: `app(Malagasy::class)->money(1500)`, or type-hint `Malagasy` in a constructor.

New validation rules for text the core reads, in digits or Malagasy words: `mg_words`, `mg_ordinal`, `mg_date`, `mg_time` and `mg_datetime` (or `new MalagasyText(ReadableText::Date)`, with `ReadableText` from the core), with English and French messages. New Blade directives `@mgPhoneInput` and `@mgAmountInput` group a field as the user types, for example to redisplay `old('phone')`.

## 0.9.0

Requires `mdgascar/malagasy-intl` ^0.16 (spec 0.15.0). **Breaking:** amounts are written with
the symbol after them by default (`1 500 Ar`); set `symbol_position` to `before` to keep
`Ar 1 500`. Negative amounts are written and accepted (`-1 500 Ar`).

The `mg_ariary` rule and `AriaryAmount` accept amounts from 0 up; `mg_ariary:negative` or
`new AriaryAmount(sign: AllowedSign::Any)` also accept negative amounts (refunds, balances).

## 0.8.0

Requires `mdgascar/malagasy-intl` ^0.15 (spec 0.14.0). New grouping value `none`: amounts are
written with no thousand separator (`Ar 1500`) and read only as plain numbers (`1500,50`).

## 0.7.0

Requires `mdgascar/malagasy-intl` ^0.14 (spec 0.13.0). **Breaking:** times are spelled with
every minute counted (`amin'ny roa sy telopolo minitra tolakandro` for 14:30), and the parts of
the day change at night (`alina` 0–3 and 20–23, `hariva` 18–19).

## 0.6.0

Requires `mdgascar/malagasy-intl` ^0.13 (spec 0.12.0). **Breaking: renamed** so each name says
what it does. Blade directives, rules and casts keep their names and behaviour.

| Before                                                     | Now                                          |
| ---------------------------------------------------------- | -------------------------------------------- |
| Composer `mdgascar/mdg-utils-laravel`                      | `mdgascar/malagasy-intl-laravel`             |
| namespace `Mdgascar\MdgUtils\Laravel`                      | `Mdgascar\MalagasyIntl\Laravel`              |
| `MdgUtilsServiceProvider`                                  | `MalagasyIntlServiceProvider`                |
| config file `config/mdg-utils.php`                         | `config/malagasy-intl.php`                   |
| `config('mdg-utils.ariary.…')`                             | `config('malagasy-intl.ariary.…')`           |
| env `MDG_UTILS_ARIARY_*`                                   | `MALAGASY_INTL_ARIARY_*`                     |
| publish tag `mdg-utils`                                    | `malagasy-intl`                              |
| translation namespace `mdg-utils::`                        | `malagasy-intl::`                            |
| `AriaryOptions` (`read`, `tryRead`)                        | `AriaryFormatSettings` (`parse`, `tryParse`) |
| `new AriaryAmount(options: …)`, `new AsAriary(options: …)` | `settings: …`                                |

To upgrade: `composer remove mdgascar/mdg-utils-laravel && composer require
mdgascar/malagasy-intl-laravel`, rename a published `config/mdg-utils.php` to
`config/malagasy-intl.php`, and rename the `MDG_UTILS_` variables in `.env`.

## 0.5.0

Requires `mdgascar/mdg-utils` ^0.12 (spec 0.11.0).

- `@mgDateTime($order->created_at)` prints `23 Novambra 2026 amin'ny roa sy sasany tolakandro`.

- `@mgTime($order->created_at)` prints `amin'ny roa sy sasany tolakandro`.
- Config `mdg-utils.ariary.currency_display` (`MDG_UTILS_ARIARY_CURRENCY_DISPLAY`): `symbol`
  (default, `Ar 1 500`) or `code` (`MGA 1 500`).

## 0.4.0

Requires `mdgascar/mdg-utils` ^0.10 (spec 0.9.0).

- **Breaking:** `mg_phone` / `MalagasyPhone` now pass for fixed lines (`020 22 421 19`) and
  `036` numbers, as the core does. Use `mg_phone:mobile` or
  `new MalagasyPhone(PhoneLineType::Mobile)` to accept mobile numbers only; it has its own
  message.
- **Breaking:** `AsAriary` stores the amount's exact digits (`'1500.2'`) and reads decimal
  columns without a float, so amounts never round. The core's `Ariary->amount` is now
  `amount()`; `digits` has the exact text.
- `@mgOrdinal(3)` prints `fahatelo`.

## 0.3.0

- **Breaking:** `@mgWords` is now `@mgSpell`, in the domain's words (core 0.9.0). It also reads
  exact decimal text: `@mgSpell('2000000000000000.9')` → `roa tapitrisa lavitrisa faingo sivy`.
  Requires `mdgascar/mdg-utils` ^0.9.

## 0.2.0

- **Breaking**: `MdgUtilsServiceProvider::validationMessageKey()` is now
  `Translation::validationKey()`, and the rules' static `passes()` is now an instance method:
  `(new MalagasyPhone())->passes($value)`.
- `AriaryAmount` and `AsAriary` take an optional `AriaryOptions` in their constructor; without
  it they use the app's config as before.
- `@mgWords` takes a `NumberSystem`: `@mgWords(30000000, NumberSystem::Traditional)` prints
  `telo safatsiroa`, one name per power of ten. Requires `mdgascar/mdg-utils` ^0.8.

## 0.1.0

First release. Laravel 12 and 13, PHP 8.3+, `mdgascar/mdg-utils` ^0.7.

- Validation rules `mg_phone` / `MalagasyPhone` and `mg_ariary` / `AriaryAmount`, with
  messages in English and French.
- Eloquent casts `AsPhoneNumber` (stored as E.164) and `AsAriary` (stored as a number).
- Blade directives `@ariary`, `@mgPhone`, `@mgWords` and `@mgDate`.
- Config `mdg-utils.ariary`: grouping, symbol position and decimal separator.
