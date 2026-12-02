<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\CurrencyDisplay;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;

/**
 * How the app writes and reads Ariary amounts: the `ariary` section of config/malagasy-intl.php.
 *
 * Writing follows the configured grouping, symbol position, decimal separator and currency
 * display (symbol `Ar` or ISO code `MGA`). Reading accepts every Malagasy separator (space or
 * dot) unless the app writes English-style amounts (`grouping` = `comma`), in
 * which case it reads exactly that convention.
 */
final readonly class AriaryFormatSettings
{
    public const string GROUPING = 'grouping';
    public const string SYMBOL_POSITION = 'symbol_position';
    public const string DECIMAL = 'decimal';
    public const string CURRENCY_DISPLAY = 'currency_display';

    public function __construct(
        public Grouping $grouping = Grouping::DEFAULT,
        public SymbolPosition $symbolPosition = SymbolPosition::DEFAULT,
        public DecimalSeparator $decimal = DecimalSeparator::DEFAULT,
        public CurrencyDisplay $currencyDisplay = CurrencyDisplay::Symbol,
    ) {
        if ($grouping->value === $decimal->value) {
            throw new \InvalidArgumentException(\sprintf(
                'malagasy-intl.ariary: %s and %s cannot both be "%s".',
                self::GROUPING,
                self::DECIMAL,
                $grouping->value,
            ));
        }
    }

    /**
     * Reads the `ariary` config section; a missing key keeps the core default.
     *
     * Example: `AriaryFormatSettings::fromConfig(['grouping' => 'dot'])->grouping` is `Grouping::Dot`.
     *
     * @param array<mixed> $config
     *
     * @throws \InvalidArgumentException naming the key, for a value that is not an option
     */
    public static function fromConfig(array $config): self
    {
        return new self(
            self::option($config, self::GROUPING, Grouping::DEFAULT),
            self::option($config, self::SYMBOL_POSITION, SymbolPosition::DEFAULT),
            self::option($config, self::DECIMAL, DecimalSeparator::DEFAULT),
            self::option($config, self::CURRENCY_DISPLAY, CurrencyDisplay::Symbol),
        );
    }

    /**
     * Example: with the default config, `format(Ariary::fromInt(1500))` returns `1 500 Ar`.
     */
    public function format(Ariary $amount): string
    {
        return $amount->format($this->grouping, $this->symbolPosition, $this->decimal, $this->currencyDisplay);
    }

    /**
     * Turns form or JSON input into an amount: an `Ariary`, a non-negative int or float, or
     * text such as `'Ar 1 500,50'` read with the configured convention.
     *
     * @throws MalagasyIntlException with the core error code, or `ErrorCode::InvalidType` for
     *                                any other type
     */
    public function parse(mixed $value): Ariary
    {
        return match (true) {
            $value instanceof Ariary => $value,
            \is_int($value) => Ariary::fromInt($value),
            \is_float($value) => Ariary::fromFloat($value),
            \is_string($value) => Ariary::parse($value, $this->groupingForReading(), $this->decimal),
            default => throw new MalagasyIntlException(
                ErrorCode::InvalidType,
                \sprintf('An Ariary amount must be an Ariary, int, float or string, got %s.', get_debug_type($value)),
            ),
        };
    }

    /**
     * Like `parse()`, but returns `null` instead of throwing.
     */
    public function tryParse(mixed $value): ?Ariary
    {
        try {
            return $this->parse($value);
        } catch (MalagasyIntlException) {
            return null;
        }
    }

    private function groupingForReading(): ?Grouping
    {
        return \in_array($this->grouping, [Grouping::Comma, Grouping::None], true) ? $this->grouping : null;
    }

    /**
     * @template T of \BackedEnum
     *
     * @param array<mixed> $config
     * @param T $default
     *
     * @return T
     */
    private static function option(array $config, string $key, \BackedEnum $default): \BackedEnum
    {
        $value = $config[$key] ?? null;
        if ($value === null) {
            return $default;
        }
        $option = \is_string($value) ? $default::tryFrom($value) : null;
        if ($option === null) {
            throw new \InvalidArgumentException(\sprintf(
                'malagasy-intl.ariary.%s must be one of "%s", got %s.',
                $key,
                implode('", "', array_map(static fn(\BackedEnum $case): int|string => $case->value, $default::cases())),
                var_export($value, true),
            ));
        }

        return $option;
    }
}
