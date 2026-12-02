<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Rules;

use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\ValidationRule;
use Mdgascar\MalagasyIntl\Laravel\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\Laravel\ValidationMessages;

/**
 * Passes for an Ariary amount: text such as `Ar 1 500` or `1 500,50` (read with the
 * configured convention), or a non-negative number from JSON. Also available as the string
 * rule `mg_ariary`.
 *
 * Example: `['total' => ['required', new AriaryAmount()]]`
 */
final readonly class AriaryAmount implements ValidationRule
{
    public const string NAME = 'mg_ariary';

    /** String rule parameter that also accepts negative amounts: `mg_ariary:negative`. */
    public const string NEGATIVE = 'negative';

    private const string MINUS = '-';

    private AriaryFormatSettings $settings;

    /**
     * @param AriaryFormatSettings|null $settings how to read amounts; the app's config when omitted,
     *                                    since rules are usually built with `new` in a rules array
     */
    public function __construct(?AriaryFormatSettings $settings = null, private AllowedSign $sign = AllowedSign::NotNegative)
    {
        $this->settings = $settings ?? Container::getInstance()->make(AriaryFormatSettings::class);
    }

    /**
     * Example: with the default config, `(new AriaryAmount())->passes('Ar 1 500')` is `true`.
     */
    /**
     * The rule for the string form: `mg_ariary` (0 and up) or `mg_ariary:negative`.
     *
     * @param array<mixed> $parameters
     */
    public static function fromParameters(array $parameters, AriaryFormatSettings $settings): self
    {
        return new self($settings, \in_array(self::NEGATIVE, $parameters, true) ? AllowedSign::Any : AllowedSign::NotNegative);
    }

    public function passes(mixed $value): bool
    {
        $amount = $this->settings->tryParse($value);

        return $amount !== null && ($this->sign === AllowedSign::Any || !str_starts_with($amount->digits, self::MINUS));
    }

    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        if (!$this->passes($value)) {
            $fail(ValidationMessages::validationKey(self::NAME))->translate();
        }
    }
}
