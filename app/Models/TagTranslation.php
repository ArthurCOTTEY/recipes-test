<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueLocalizedSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['locale', 'name', 'slug'])]
class TagTranslation extends Model
{
    use HasUniqueLocalizedSlug;

    /**
     * @return BelongsTo<Tag, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Tag::class, 'tag_id');
    }

    protected function slugSource(): string
    {
        return 'name';
    }
}
