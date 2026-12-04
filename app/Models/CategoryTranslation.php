<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueLocalizedSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['locale', 'name', 'slug', 'description'])]
class CategoryTranslation extends Model
{
    use HasUniqueLocalizedSlug;

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    protected function slugSource(): string
    {
        return 'name';
    }
}
