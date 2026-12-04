<?php

namespace App\Services\Recipes;

use App\Enums\Unit;
use App\Models\RecipeIngredient;
use MessageFormatter;
use NumberFormatter;

/**
 * Localized presentation of quantities and units. Quantities and units are
 * never translated: only their labels depend on the locale.
 */
class IngredientFormatter
{
    /**
     * CLDR plural category of a number in a locale ("one", "few", "many", "other").
     */
    public function pluralCategory(float $number, string $locale): string
    {
        $category = MessageFormatter::formatMessage(
            $locale,
            '{n, plural, zero{zero} one{one} two{two} few{few} many{many} other{other}}',
            ['n' => $number],
        );

        return is_string($category) ? $category : 'other';
    }

    /**
     * Unit label forms keyed by plural category.
     *
     * @return array<string, string>
     */
    public function unitForms(Unit $unit, string $locale): array
    {
        $forms = trans("units.{$unit->value}", locale: $locale);

        return is_array($forms) ? $forms : ['other' => $unit->value];
    }

    public function unitLabel(Unit $unit, float $quantity, string $locale): string
    {
        $forms = $this->unitForms($unit, $locale);

        return $forms[$this->pluralCategory($quantity, $locale)] ?? $forms['other'] ?? $unit->value;
    }

    public function quantity(float $quantity, string $locale): string
    {
        $formatter = new NumberFormatter($locale, NumberFormatter::DECIMAL);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 2);

        return (string) $formatter->format($quantity);
    }

    /**
     * Ingredient name, plural when counted items exceed one.
     */
    public function name(RecipeIngredient $line, string $locale): string
    {
        $translation = $line->ingredient->translationOrFallback($locale);
        $quantity = $line->quantity !== null ? (float) $line->quantity : null;
        $isCounted = $line->unit === null || $line->unit === Unit::Piece;

        if ($quantity !== null && $quantity > 1 && $isCounted && filled($translation?->plural_name)) {
            return (string) $translation->plural_name;
        }

        return (string) $translation?->name;
    }

    /**
     * Full textual line, e.g. "250 g tomates" (used in Schema.org data).
     */
    public function line(RecipeIngredient $line, string $locale): string
    {
        $parts = [];

        if ($line->quantity !== null) {
            $quantity = (float) $line->quantity;
            $parts[] = $this->quantity($quantity, $locale);

            if ($line->unit !== null) {
                $parts[] = $this->unitLabel($line->unit, $quantity, $locale);
            }
        }

        $parts[] = $this->name($line, $locale);
        $note = $line->translation($locale)?->note;

        return trim(implode(' ', array_filter($parts, fn (string $part): bool => $part !== ''))
            .(filled($note) ? ", {$note}" : ''));
    }
}
