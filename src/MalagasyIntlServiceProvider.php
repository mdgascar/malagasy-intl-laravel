<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Validator;
use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\Laravel\Rules\AriaryAmount;
use Mdgascar\MalagasyIntl\Laravel\Rules\MalagasyPhone;
use Mdgascar\MalagasyIntl\Laravel\Rules\MalagasyText;
use Mdgascar\MalagasyIntl\Laravel\Rules\ReadableText;
use Mdgascar\MalagasyIntl\Malagasy;

/**
 * Registered automatically by Laravel package discovery.
 */
final class MalagasyIntlServiceProvider extends ServiceProvider
{
    /** Config key and `vendor:publish` tag of the config. */
    public const string NAME = 'malagasy-intl';
    /** `vendor:publish` tag of the translations. */
    public const string LANG_TAG = self::NAME . '-lang';

    private const string CONFIG_FILE = __DIR__ . '/../config/malagasy-intl.php';
    private const string LANG_DIR = __DIR__ . '/../lang';
    private const string ARIARY_SECTION = self::NAME . '.ariary';

    /** Blade directive name => BladeDirectives method. */
    private const array DIRECTIVES = [
        'ariary' => 'ariary',
        'mgPhone' => 'phone',
        'mgSpell' => 'spell',
        'mgOrdinal' => 'ordinal',
        'mgDate' => 'date',
        'mgTime' => 'time',
        'mgDateTime' => 'dateTime',
        'mgPhoneInput' => 'phoneInput',
        'mgAmountInput' => 'amountInput',
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG_FILE, self::NAME);
        $this->app->singleton(
            AriaryFormatSettings::class,
            static function (Application $app): AriaryFormatSettings {
                $section = $app->make(Config::class)->get(self::ARIARY_SECTION);

                return AriaryFormatConfig::read(\is_array($section) ? $section : []);
            },
        );
        $this->app->singleton(
            Malagasy::class,
            static fn(Application $app): Malagasy => new Malagasy(ariary: $app->make(AriaryFormatSettings::class)),
        );
        $this->app->singleton(BladeDirectives::class);
    }

    public function boot(): void
    {
        $this->publishes([self::CONFIG_FILE => $this->app->configPath(self::NAME . '.php')], self::NAME);
        $this->publishes([self::LANG_DIR => $this->app->langPath('vendor/' . ValidationMessages::NAMESPACE)], self::LANG_TAG);
        $this->loadTranslationsFrom(self::LANG_DIR, ValidationMessages::NAMESPACE);
        $this->callAfterResolving(ValidationFactory::class, $this->registerRules(...));
        self::registerBladeDirectives();
    }

    /**
     * The string rules use the rule objects, so both forms always agree.
     */
    private function registerRules(ValidationFactory $validation): void
    {
        $rules = [
            MalagasyPhone::NAME => static fn(array $parameters): MalagasyPhone => MalagasyPhone::fromParameters($parameters),
            AriaryAmount::NAME => fn(array $parameters): AriaryAmount => AriaryAmount::fromParameters($parameters, $this->app->make(AriaryFormatSettings::class)),
        ];
        foreach (ReadableText::cases() as $kind) {
            $rules[$kind->value] = static fn(): MalagasyText => new MalagasyText($kind);
        }
        foreach ($rules as $name => $rule) {
            $validation->extend($name, static fn(string $attribute, mixed $value, array $parameters): bool => $rule($parameters)->passes($value));
            $validation->replacer($name, self::defaultMessage(...));
        }
    }

    private static function registerBladeDirectives(): void
    {
        foreach (self::DIRECTIVES as $directive => $method) {
            Blade::directive($directive, static fn(string $expression): string => self::echo($method, $expression));
        }
    }

    /**
     * Laravel gives a string rule's message precedence to the app (custom messages, then
     * `validation.<rule>`); when the app has none, the message is still the bare key, and
     * this swaps in the package translation instead.
     *
     * @param array<mixed> $parameters
     */
    private static function defaultMessage(string $message, string $attribute, string $rule, array $parameters, Validator $validator): string
    {
        if ($message !== ValidationMessages::appKey($rule)) {
            return $message;
        }
        $translated = $validator->getTranslator()->get(ValidationMessages::validationKey(ValidationMessages::messageName($rule, $parameters)));

        return $validator->makeReplacements(\is_string($translated) ? $translated : $message, $attribute, $rule, $parameters);
    }

    private static function echo(string $method, string $expression): string
    {
        return \sprintf('<?php echo e(app(\\%s::class)->%s(%s)); ?>', BladeDirectives::class, $method, $expression);
    }
}
