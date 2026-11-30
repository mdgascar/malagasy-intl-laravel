<?php

declare(strict_types=1);

/**
 * malagasy-intl configuration. Publish with: php artisan vendor:publish --tag=malagasy-intl
 *
 * ariary: how @ariary, AriaryAmount and AsAriary write and read amounts.
 *
 * - grouping: thousands separator. "space" (1 500 Ar, the Malagasy default), "dot"
 *   (1.500 Ar), "comma" (1,500 Ar, English style; amounts are then read in that style only) or
 *   "none" (1500 Ar; amounts are then read with no thousand separator at all).
 * - symbol_position: "after" (1 500 Ar, the default) or "before" (Ar 1 500).
 * - decimal: decimal separator. "comma" (1 500,50 Ar, the Malagasy default) or "dot". It must
 *   differ from the grouping.
 * - currency_display: "symbol" (1 500 Ar) or "code", the ISO 4217 code (1 500 MGA).
 */
return [
    'ariary' => [
        'grouping' => env('MALAGASY_INTL_ARIARY_GROUPING', 'space'),
        'symbol_position' => env('MALAGASY_INTL_ARIARY_SYMBOL_POSITION', 'after'),
        'decimal' => env('MALAGASY_INTL_ARIARY_DECIMAL', 'comma'),
        'currency_display' => env('MALAGASY_INTL_ARIARY_CURRENCY_DISPLAY', 'symbol'),
    ],
];
