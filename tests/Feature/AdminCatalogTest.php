<?php

use App\Enums\Unit;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->editor = User::factory()->editor()->create();
});

function categoryPayload(array $translations, int $position = 0): array
{
    return ['position' => $position, 'translations' => $translations];
}

test('only editors and admins manage the catalog', function () {
    $moderator = User::factory()->moderator()->create();

    $this->actingAs($moderator)->get(route('admin.categories.index'))->assertForbidden();
    $this->actingAs($moderator)->get(route('admin.ingredients.index'))->assertForbidden();
    $this->actingAs($moderator)
        ->post(route('admin.categories.store'), categoryPayload(['fr' => ['name' => 'Tartes']]))
        ->assertForbidden();
});

test('editors create a category in several languages', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.categories.store'), categoryPayload([
            'fr' => ['name' => 'Tartes salées', 'description' => 'Quiches et tourtes.'],
            'en' => ['name' => 'Savoury tarts', 'description' => null],
            'de' => ['name' => '', 'description' => ''],
        ], 4))
        ->assertRedirect(route('admin.categories.index'));

    $category = Category::query()->with('translations')->sole();

    expect($category->position)->toBe(4)
        ->and($category->translation('fr')->slug)->toBe('tartes-salees')
        ->and($category->translation('en')->name)->toBe('Savoury tarts')
        ->and($category->translation('de'))->toBeNull();

    $this->actingAs($this->editor)
        ->get(route('admin.categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/categories/index')
            ->where('categories.0.translations.fr.url', '/fr/categories/tartes-salees'));
});

test('the default language name is required', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.categories.store'), categoryPayload(['en' => ['name' => 'Soups']]))
        ->assertSessionHasErrors('translations.fr.name');

    expect(Category::query()->count())->toBe(0);
});

test('renaming a category keeps its URL and an emptied language is removed', function () {
    $category = Category::factory()->translated(['fr', 'en'])->create();
    $slug = $category->translation('fr')->slug;

    $this->actingAs($this->editor)
        ->put(route('admin.categories.update', $category), categoryPayload([
            'fr' => ['name' => 'Nouveau nom'],
            'en' => ['name' => ''],
        ]))
        ->assertRedirect();

    $category->load('translations');

    expect($category->translation('fr')->name)->toBe('Nouveau nom')
        ->and($category->translation('fr')->slug)->toBe($slug)
        ->and($category->translation('en'))->toBeNull();
});

test('a category holding recipes cannot be deleted', function () {
    $used = Category::factory()->translated(['fr'])->create();
    Recipe::factory()->translated(['fr'])->create(['category_id' => $used->id]);
    $empty = Category::factory()->translated(['fr'])->create();

    $this->actingAs($this->editor)->delete(route('admin.categories.destroy', $used));
    $this->actingAs($this->editor)->delete(route('admin.categories.destroy', $empty));

    expect(Category::query()->pluck('id')->all())->toBe([$used->id]);
});

test('editors manage ingredient names per language', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.ingredients.store'), [
            'default_unit' => 'g',
            'translations' => ['fr' => ['name' => 'Farine', 'plural_name' => ''], 'en' => ['name' => 'Flour']],
        ])
        ->assertRedirect();

    $ingredient = Ingredient::query()->with('translations')->sole();

    expect($ingredient->default_unit)->toBe(Unit::Gram)
        ->and($ingredient->translation('fr')->name)->toBe('Farine')
        ->and($ingredient->translation('en')->name)->toBe('Flour');

    $this->actingAs($this->editor)
        ->put(route('admin.ingredients.update', $ingredient), [
            'default_unit' => null,
            'translations' => ['fr' => ['name' => 'Farine de blé'], 'de' => ['name' => 'Mehl']],
        ])
        ->assertRedirect();

    $ingredient->refresh()->load('translations');

    expect($ingredient->default_unit)->toBeNull()
        ->and($ingredient->translation('fr')->name)->toBe('Farine de blé')
        ->and($ingredient->translation('de')->name)->toBe('Mehl');

    $this->actingAs($this->editor)
        ->post(route('admin.ingredients.store'), ['translations' => ['fr' => ['name' => '']]])
        ->assertSessionHasErrors('translations');
});

test('ingredients can be filtered by missing translation and used ones are kept', function () {
    $complete = Ingredient::factory()->translated()->create();
    $frenchOnly = Ingredient::factory()->translated(['fr'])->create();
    Recipe::factory()->translated(['fr'])->withContent(1, 1)->create();
    $used = Ingredient::query()->whereKeyNot([$complete->id, $frenchOnly->id])->firstOrFail();

    $this->actingAs($this->editor)
        ->get(route('admin.ingredients.index', ['missing' => 'ru']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/ingredients/index')
            ->where('ingredients.data', fn ($rows) => collect($rows)->pluck('id')->doesntContain($complete->id)
                && collect($rows)->pluck('id')->contains($frenchOnly->id)));

    $this->actingAs($this->editor)->delete(route('admin.ingredients.destroy', $used));
    $this->actingAs($this->editor)->delete(route('admin.ingredients.destroy', $frenchOnly));

    expect(Ingredient::query()->whereKey($used->id)->exists())->toBeTrue()
        ->and(Ingredient::query()->whereKey($frenchOnly->id)->exists())->toBeFalse();
});
