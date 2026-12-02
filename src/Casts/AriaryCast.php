<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;

/**
 * Stores an amount as its exact decimal digits (an integer or decimal column) and reads it back
 * as an `Ariary`, never rounded. Assigning accepts an `Ariary`, a number, or text such as `'Ar 1 500'` read with
 * the configured convention; anything else throws: validate input with `mg_ariary` first.
 *
 * Example: `new AriaryCast(new AriaryFormatSettings())` reads text with the core defaults; models use `AsAriary::class`.
 *
 * @implements CastsAttributes<Ariary, Ariary|int|float|string>
 */
final readonly class AriaryCast implements CastsAttributes
{
    /** An integer or decimal column, as the database driver returns it. */
    private const string COLUMN_DIGITS = '/^[0-9]+(?:\.[0-9]+)?$/D';

    /**
     * @param AriaryFormatSettings $settings how to read assigned text
     */
    public function __construct(private AriaryFormatSettings $settings) {}

    /**
     * @param array<string, mixed> $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Ariary
    {
        return match (true) {
            $value === null => null,
            \is_int($value) => Ariary::fromInt($value),
            \is_float($value) => Ariary::fromFloat($value),
            \is_string($value) && preg_match(self::COLUMN_DIGITS, $value) === 1 => Ariary::fromText($value),
            default => throw new MalagasyIntlException(
                ErrorCode::InvalidType,
                \sprintf('Column "%s" must hold a number, got %s.', $key, var_export($value, true)),
            ),
        };
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : $this->settings->parse($value)->digits;
    }
}
