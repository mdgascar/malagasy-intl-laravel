<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel;

use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\Ariary\CurrencyDisplay;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;

/**
 * Reads the `ariary` section of config/malagasy-intl.php once, at the edge, into the core settings.
 */
final class AriaryFormatConfig
{
    public const string GROUPING = 'grouping';
    public const string SYMBOL_POSITION = 'symbol_position';
    public const string DECIMAL = 'decimal';
    public const string CURRENCY_DISPLAY = 'currency_display';

    /**
     * A missing key keeps the core default.
     *
     * Example: `AriaryFormatConfig::read(['grouping' => 'dot'])->grouping` is `Grouping::Dot`.
     *
     * @param array<mixed> $config
     *
     * @throws \InvalidArgumentException naming the key, for a value that is not an option
     */
    public static function read(array $config): AriaryFormatSettings
    {
        $grouping = self::option($config, self::GROUPING, Grouping::DEFAULT);
        $decimal = self::option($config, self::DECIMAL, DecimalSeparator::DEFAULT);
        if ($grouping->separator() === $decimal->separator()) {
            throw new \InvalidArgumentException(\sprintf(
                'malagasy-intl.ariary: %s and %s cannot both be "%s".',
                self::GROUPING,
                self::DECIMAL,
                $grouping->value,
            ));
        }

        return new AriaryFormatSettings(
            $grouping,
            self::option($config, self::SYMBOL_POSITION, SymbolPosition::DEFAULT),
            $decimal,
            self::option($config, self::CURRENCY_DISPLAY, CurrencyDisplay::Symbol),
        );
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
