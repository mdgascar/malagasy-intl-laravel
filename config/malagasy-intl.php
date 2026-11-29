<?php

declare(strict_types=1);

/**
 * malagasy-intl configuration. Publish with: php artisan vendor:publish --tag=malagasy-intl
 *
 * ariary: how @ariary, AriaryAmount and AsAriary write and read amounts.
 *
 * - grouping: thousands separator. "space" (Ar 1 500, the Malagasy default), "dot"
 *   (Ar 1.500), "comma" (Ar 1,500, English style; amounts are then read in that style only) or
 *   "none" (Ar 1500; amounts are then read with no thousand separator at all).
 * - symbol_position: "before" (Ar 1 500) or "after" (1 500 Ar).
 * - decimal: decimal separator. "comma" (Ar 1 500,50, the Malagasy default) or "dot". It must
 *   differ from the grouping.
 * - currency_display: "symbol" (Ar 1 500) or "code", the ISO 4217 code (MGA 1 500).
 */
return [
    'ariary' => [
        'grouping' => env('MALAGASY_INTL_ARIARY_GROUPING', 'space'),
        'symbol_position' => env('MALAGASY_INTL_ARIARY_SYMBOL_POSITION', 'before'),
        'decimal' => env('MALAGASY_INTL_ARIARY_DECIMAL', 'comma'),
        'currency_display' => env('MALAGASY_INTL_ARIARY_CURRENCY_DISPLAY', 'symbol'),
    ],
];
