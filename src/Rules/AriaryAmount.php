<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Rules;

use Illuminate\Contracts\Validation\ValidationRule;
use Mdgascar\MalagasyIntl\Ariary\AllowedSign;
use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\Laravel\ValidationMessages;

/**
 * Passes for an Ariary amount: text such as `Ar 1 500` or `1 500,50` (read with the
 * configured convention), or a non-negative number from JSON. Also available as the string
 * rule `mg_ariary`.
 *
 * Example: `public function rules(AriaryAmount $total): array { return ['total' => ['required', $total]]; }`
 */
final readonly class AriaryAmount implements ValidationRule
{
    public const string NAME = 'mg_ariary';

    /** String rule parameter that also accepts negative amounts: `mg_ariary:negative`. */
    public const string NEGATIVE = 'negative';

    /**
     * @param AriaryFormatSettings $settings how to read amounts; the container gives the app's config
     *                                       to a rule it builds, e.g. a `rules()` parameter of a form request
     */
    public function __construct(private AriaryFormatSettings $settings, private AllowedSign $sign = AllowedSign::NotNegative) {}

    /**
     * The same rule with another sign policy.
     *
     * Example: `$total->allowing(AllowedSign::Any)` also accepts `-1 500 Ar`.
     */
    public function allowing(AllowedSign $sign): self
    {
        return new self($this->settings, $sign);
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
     * Example: `(new AriaryAmount(new AriaryFormatSettings()))->passes('Ar 1 500')` is `true`.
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
