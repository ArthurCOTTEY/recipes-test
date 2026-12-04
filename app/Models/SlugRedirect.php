<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Former slug of a translated model, answered with a 301 redirect.
 */
#[Fillable(['model_type', 'model_id', 'locale', 'old_slug'])]
class SlugRedirect extends Model {}
