<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel;

/**
 * Where the package's messages live: the `malagasy-intl` translation namespace (lang/ in this
 * package, or lang/vendor/malagasy-intl in the app).
 */
final class ValidationMessages
{
    public const string NAMESPACE = 'malagasy-intl';

    private const string APP_KEY_PREFIX = 'validation.';

    /**
     * The message of a rule with its parameters: `mg_phone:mobile` has its own,
     * `mg_phone_mobile`.
     *
     * @param array<mixed> $parameters
     */
    public static function messageName(string $rule, array $parameters): string
    {
        $parameter = $parameters[0] ?? null;

        return \is_string($parameter) && $parameter !== '' ? $rule . '_' . $parameter : $rule;
    }

    /**
     * The key Laravel gives a string rule's message when the app has not translated it, e.g.
     * `validation.mg_phone`.
     */
    public static function appKey(string $rule): string
    {
        return self::APP_KEY_PREFIX . $rule;
    }

    /**
     * The translation key of a validation rule's message, e.g. `malagasy-intl::validation.mg_phone`.
     */
    public static function validationKey(string $rule): string
    {
        return self::NAMESPACE . '::validation.' . $rule;
    }
}
