<?php

use App\Enums\Unit;
use App\Services\Localization\Localizer;
use App\Services\Recipes\IngredientFormatter;

test('every inflected unit has a label for every plural category of every locale', function () {
    $formatter = app(IngredientFormatter::class);

    foreach (app(Localizer::class)->codes() as $locale) {
        foreach (Unit::cases() as $unit) {
            $forms = $formatter->unitForms($unit, $locale);

            expect($forms)->toHaveKey('other', message: "{$locale}: {$unit->value}");

            if (count($forms) === 1) {
                continue; // Invariable symbol such as "g" or "ml".
            }

            foreach ([1, 2, 5, 21, 0.5] as $quantity) {
                expect($forms)->toHaveKey($formatter->pluralCategory($quantity, $locale), message: "{$locale}: {$unit->value} × {$quantity}");
            }
        }
    }
});

test('unit labels follow the plural rules of the locale', function (string $locale, float $quantity, string $label) {
    expect(app(IngredientFormatter::class)->unitLabel(Unit::Clove, $quantity, $locale))->toBe($label);
})->with([
    ['ru', 1, 'зубчик'],
    ['ru', 2, 'зубчика'],
    ['ru', 5, 'зубчиков'],
    ['fr', 1, 'gousse'],
    ['fr', 3, 'gousses'],
    ['en', 2, 'cloves'],
]);

test('quantities use the decimal separator of the locale', function () {
    $formatter = app(IngredientFormatter::class);

    expect($formatter->quantity(1.5, 'fr'))->toBe('1,5')
        ->and($formatter->quantity(1.5, 'en'))->toBe('1.5')
        ->and($formatter->quantity(250, 'de'))->toBe('250');
});
