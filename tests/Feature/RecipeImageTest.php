<?php

use App\Jobs\ProcessRecipeImage;
use App\Models\Recipe;
use App\Models\RecipeImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
});

function uploadPhoto(Recipe $recipe, ?UploadedFile $file = null, array $data = []): TestResponse
{
    return test()->post(route('account.recipes.images.store', $recipe), [
        'image' => $file ?? UploadedFile::fake()->image('photo.jpg', 1200, 800),
        'locale' => 'fr',
        ...$data,
    ]);
}

test('an uploaded photo is re-encoded into public webp variants', function () {
    $recipe = Recipe::factory()->translated(['fr'])->create();

    $this->actingAs($recipe->author);
    uploadPhoto($recipe, data: ['alt' => 'Tarte dorée'])->assertRedirect();

    $image = RecipeImage::query()->sole();

    expect($image)
        ->disk->toBe('public')
        ->is_cover->toBeTrue()
        ->width->toBe(1200)
        ->height->toBe(800)
        ->and($image->isProcessed())->toBeTrue()
        ->and(array_column($image->variants, 'width'))->toBe([480, 960, 1200])
        ->and($image->translation('fr')->alt)->toBe('Tarte dorée');

    foreach ($image->variants as $variant) {
        $contents = Storage::disk('public')->get($variant['path']);
        expect(substr($contents, 0, 4))->toBe('RIFF')
            ->and(substr($contents, 8, 4))->toBe('WEBP');
    }

    expect(Storage::disk('local')->allFiles('recipe-uploads'))->toBeEmpty();
});

test('photos are processed on the images queue', function () {
    Queue::fake();
    $recipe = Recipe::factory()->translated(['fr'])->create();

    $this->actingAs($recipe->author);
    uploadPhoto($recipe)->assertRedirect();

    Queue::assertPushedOn('images', ProcessRecipeImage::class);
    expect(RecipeImage::query()->sole())
        ->disk->toBe('local')
        ->processed_at->toBeNull();
});

test('uploads must be real images of a reasonable size', function (Closure $file) {
    $recipe = Recipe::factory()->translated(['fr'])->create();

    $this->actingAs($recipe->author);
    uploadPhoto($recipe, $file())->assertSessionHasErrors('image');

    expect(RecipeImage::query()->count())->toBe(0);
})->with([
    'not an image' => [fn () => UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "hello";')],
    'svg' => [fn () => UploadedFile::fake()->createWithContent('photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')],
    'too small' => [fn () => UploadedFile::fake()->image('small.jpg', 300, 200)],
    'too heavy' => [fn () => UploadedFile::fake()->image('big.jpg', 1200, 800)->size(9000)],
]);

test('a recipe holds at most twelve photos', function () {
    $recipe = Recipe::factory()->translated(['fr'])->create();
    RecipeImage::query()->insert(array_map(fn (int $position) => [
        'recipe_id' => $recipe->id, 'disk' => 'public', 'path' => "x/{$position}.webp", 'position' => $position,
        'created_at' => now(), 'updated_at' => now(),
    ], range(1, 12)));

    $this->actingAs($recipe->author);
    uploadPhoto($recipe)->assertSessionHasErrors('image');
});

test('only people who may edit the recipe can manage its photos', function () {
    $recipe = Recipe::factory()->translated(['fr'])->create();
    $this->actingAs($recipe->author);
    uploadPhoto($recipe);
    $image = RecipeImage::query()->sole();

    $this->actingAs(User::factory()->create());
    uploadPhoto($recipe)->assertForbidden();
    $this->delete(route('account.recipes.images.destroy', [$recipe, $image]))->assertForbidden();

    expect(RecipeImage::query()->count())->toBe(1);
});

test('a photo cannot be reached through another recipe', function () {
    $recipe = Recipe::factory()->translated(['fr'])->create();
    $this->actingAs($recipe->author);
    uploadPhoto($recipe);
    $image = RecipeImage::query()->sole();

    $own = Recipe::factory()->translated(['fr'])->create();

    $this->actingAs($own->author)
        ->delete(route('account.recipes.images.destroy', [$own, $image]))
        ->assertNotFound();
});

test('the cover can be changed and deleting it promotes the next photo', function () {
    $recipe = Recipe::factory()->translated(['fr'])->create();
    $this->actingAs($recipe->author);
    uploadPhoto($recipe);
    uploadPhoto($recipe);
    [$first, $second] = $recipe->images()->get()->all();

    $this->patch(route('account.recipes.images.update', [$recipe, $second]), [
        'locale' => 'en', 'alt' => 'Golden tart', 'is_cover' => true,
    ])->assertRedirect();

    expect($first->fresh()->is_cover)->toBeFalse()
        ->and($second->fresh()->is_cover)->toBeTrue()
        ->and($second->translation('en')->alt)->toBe('Golden tart');

    $paths = $second->fresh()->storedPaths();
    $this->delete(route('account.recipes.images.destroy', [$recipe, $second]))->assertRedirect();

    expect($first->fresh()->is_cover)->toBeTrue();
    foreach ($paths as $path) {
        Storage::disk('public')->assertMissing($path);
    }
});

test('an image that cannot be decoded is discarded', function () {
    $recipe = Recipe::factory()->create();
    Storage::disk('local')->put('recipe-uploads/broken', 'not an image');
    $image = $recipe->images()->create(['disk' => 'local', 'path' => 'recipe-uploads/broken']);

    ProcessRecipeImage::dispatchSync($image);

    expect(RecipeImage::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing('recipe-uploads/broken');
});

test('public pages only show processed photos, with responsive variants', function () {
    Queue::fake();
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();
    $this->actingAs(User::factory()->editor()->create());
    uploadPhoto($recipe)->assertRedirect();
    $pending = RecipeImage::query()->sole();

    $url = '/fr/recettes/'.$recipe->translation('fr')->slug;

    $this->get($url)->assertInertia(fn (Assert $page) => $page->has('recipe.images', 0));
    $this->get('/fr/recettes')->assertInertia(fn (Assert $page) => $page->where('recipes.data.0.image', null));

    app()->call([new ProcessRecipeImage($pending), 'handle']);

    $html = $this->get($url)
        ->assertInertia(fn (Assert $page) => $page
            ->has('recipe.images', 1)
            ->where('recipe.images.0.srcset', fn (string $srcset) => str_contains($srcset, ' 480w') && str_contains($srcset, ' 1200w')))
        ->getContent();

    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
    $schema = collect($matches[1])->map(fn (string $json) => json_decode($json, true))->firstWhere('@type', 'Recipe');
    expect($schema['image'])->toBe([$pending->fresh()->url()]);
    $this->get('/fr/recettes')->assertInertia(fn (Assert $page) => $page->whereNot('recipes.data.0.image', null));
});
