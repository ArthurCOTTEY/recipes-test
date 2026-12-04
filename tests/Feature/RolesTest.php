<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('global abilities follow the role hierarchy', function (UserRole $role, array $allowed) {
    $user = User::factory()->role($role)->create();
    $abilities = ['access-admin', 'moderate-content', 'manage-content', 'manage-ai', 'manage-users'];

    foreach ($abilities as $ability) {
        expect(Gate::forUser($user)->allows($ability))->toBe(in_array($ability, $allowed, true), "{$role->value} / {$ability}");
    }
})->with([
    'member' => [UserRole::Member, []],
    'moderator' => [UserRole::Moderator, ['access-admin', 'moderate-content']],
    'editor' => [UserRole::Editor, ['access-admin', 'moderate-content', 'manage-content', 'manage-ai']],
    'admin' => [UserRole::Admin, ['access-admin', 'moderate-content', 'manage-content', 'manage-ai', 'manage-users']],
]);

test('new users are members by default', function () {
    $user = User::factory()->create();

    expect($user->refresh()->role)->toBe(UserRole::Member);
});

test('the role cannot be mass assigned', function () {
    $user = User::create([
        'name' => 'Jeanne Dupont',
        'email' => 'jeanne@example.com',
        'password' => 'password',
        'role' => 'admin',
    ]);

    expect($user->refresh()->role)->toBe(UserRole::Member);
});

test('users receive a unique username derived from their name', function () {
    $first = User::factory()->create(['name' => 'Chloé Martin', 'username' => null]);
    $second = User::factory()->create(['name' => 'Chloé Martin', 'username' => null]);

    expect($first->username)->toBe('chloemartin')
        ->and($second->username)->toStartWith('chloemartin')
        ->and($second->username)->not->toBe($first->username);
});

test('registration stores the current interface language', function () {
    $this->withUnencryptedCookie('locale', 'de')->post(route('register.store'), [
        'name' => 'Hans Müller',
        'email' => 'hans@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(User::where('email', 'hans@example.com')->value('locale'))->toBe('de');
});
