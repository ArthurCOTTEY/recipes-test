<?php

namespace App\Enums;

/**
 * Measurement units. Stored untranslated on recipe ingredients so that
 * translations can never alter quantities; labels live in lang/{locale}/units.php.
 */
enum Unit: string
{
    case Gram = 'g';
    case Kilogram = 'kg';
    case Milliliter = 'ml';
    case Centiliter = 'cl';
    case Liter = 'l';
    case Teaspoon = 'tsp';
    case Tablespoon = 'tbsp';
    case Cup = 'cup';
    case Piece = 'piece';
    case Pinch = 'pinch';
    case Clove = 'clove';
    case Slice = 'slice';
    case Bunch = 'bunch';
    case Sprig = 'sprig';
    case Can = 'can';
}
