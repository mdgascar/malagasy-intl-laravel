<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Rules;

use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\ValidationRule;
use Mdgascar\MalagasyIntl\Ariary\AllowedSign;
use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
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
     * The rule for the string form: `mg_ariary` (0 and up) or `mg_ariary:negative`.
     *
     * @param array<mixed> $parameters
     */
    public static function fromParameters(array $parameters, AriaryFormatSettings $settings): self
    {
        return new self($settings, \in_array(self::NEGATIVE, $parameters, true) ? AllowedSign::Any : AllowedSign::NotNegative);
    }

    /**
     * Example: with the default config, `(new AriaryAmount())->passes('Ar 1 500')` is `true`.
     */
    public function passes(mixed $value): bool
    {
        return $this->sign->accepts($this->settings->tryParse($value));
    }

    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        if (!$this->passes($value)) {
            $fail(ValidationMessages::validationKey(self::NAME))->translate();
        }
    }
}
