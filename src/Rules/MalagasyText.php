<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Rules;

use Illuminate\Contracts\Validation\ValidationRule;
use Mdgascar\MalagasyIntl\Laravel\ValidationMessages;
use Mdgascar\MalagasyIntl\ReadableText;

/**
 * Passes for text the core can read as number words, an ordinal, a date, a time or a date and
 * time, in digits or in Malagasy words. Also available as the string rules `mg_words`,
 * `mg_ordinal`, `mg_date`, `mg_time` and `mg_datetime`.
 *
 * Example: `['day' => ['required', new MalagasyText(ReadableText::Date)]]`
 */
final readonly class MalagasyText implements ValidationRule
{
    public function __construct(
        private ReadableText $kind,
    ) {}

    /**
     * Example: `(new MalagasyText(ReadableText::Time))->passes('25:00')` is `false`.
     */
    public function passes(mixed $value): bool
    {
        return $this->kind->isReadable($value);
    }

    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        if (!$this->passes($value)) {
            $fail(ValidationMessages::validationKey($this->kind->value))->translate();
        }
    }
}
