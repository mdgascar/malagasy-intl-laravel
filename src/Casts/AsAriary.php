<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Casts;

use Illuminate\Container\Container;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;

/**
 * Stores an amount as its exact decimal digits and reads it back as an `Ariary`, with the app's
 * `ariary` config. Eloquent asks this class for the cast, so this is the one place that reads the
 * container; the cast itself, `AriaryCast`, takes its settings in its constructor.
 *
 * Example: `protected function casts(): array { return ['total' => AsAriary::class]; }`
 */
final class AsAriary implements Castable
{
    /**
     * @param array<mixed> $arguments unused: the settings come from the app's config
     *
     * @return CastsAttributes<\Mdgascar\MalagasyIntl\Ariary\Ariary, \Mdgascar\MalagasyIntl\Ariary\Ariary|int|float|string>
     */
    public static function castUsing(array $arguments): CastsAttributes
    {
        return new AriaryCast(Container::getInstance()->make(AriaryFormatSettings::class));
    }
}
