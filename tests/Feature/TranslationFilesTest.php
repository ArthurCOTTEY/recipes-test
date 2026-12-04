<?php

/**
 * Every interface string must exist, non-empty, in every supported language.
 */
test('all language files define the same non empty keys', function () {
    $locales = array_keys(config('localization.supported'));
    $reference = json_decode(file_get_contents(lang_path('fr.json')), true, flags: JSON_THROW_ON_ERROR);

    foreach ($locales as $locale) {
        $lines = json_decode(file_get_contents(lang_path("{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);

        expect(array_keys($lines))->toEqualCanonicalizing(array_keys($reference), "Keys differ in {$locale}.json");
        expect(array_filter($lines, fn ($line) => ! is_string($line) || trim($line) === ''))
            ->toBeEmpty("Empty strings in {$locale}.json");
    }
});

test('every locale has translated url segments', function () {
    $locales = array_keys(config('localization.supported'));

    foreach (config('localization.segments') as $key => $segments) {
        expect(array_keys($segments))->toEqualCanonicalizing($locales, "Segment [{$key}] is incomplete");
    }
});
