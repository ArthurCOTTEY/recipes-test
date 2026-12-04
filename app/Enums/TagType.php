<?php

namespace App\Enums;

enum TagType: string
{
    case Cuisine = 'cuisine';
    case Diet = 'diet';
    case Occasion = 'occasion';
    case Technique = 'technique';
}
