<?php

namespace App\Enums;

enum AiGenerationType: string
{
    case Recipe = 'recipe';
    case Translation = 'translation';
    case Enrichment = 'enrichment';
    case Seo = 'seo';
    case Image = 'image';
}
