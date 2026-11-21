<?php

use App\Models\PersonalAccessToken;
use App\Models\User;

function confirmedPassword(): array
{
    return ['auth.password_confirmed_at' => time()];
}

test('guests cannot view api tokens', function () {
    $this->get(route('api-tokens.index'))->assertRedirect(route('login'));
});

test('api tokens require a recent password confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('api-tokens.index'))
        ->assertRedirect(route('password.confirm'));
});

test('a user can create an api token and see it only once', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(confirmedPassword())
        ->post(route('api-tokens.store'), ['name' => 'Telefon'])
        ->assertRedirect(route('api-tokens.index'));

    $this->get(route('api-tokens.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/ApiTokens')
            ->has('tokens', 1)
            ->where('tokens.0.name', 'Telefon')
            ->where('tokens.0.use_count', 0)
            ->where('plainTextToken', fn (mixed $token): bool => is_string($token) && str_contains($token, '|')));

    $this->get(route('api-tokens.index'))
        ->assertInertia(fn ($page) => $page->where('plainTextToken', null));
});

test('a user can revoke only their own api token', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $own = $user->createToken('Propriu');
    $foreign = $other->createToken('Străin');

    $this->actingAs($user)
        ->withSession(confirmedPassword())
        ->delete(route('api-tokens.destroy', $foreign->accessToken->id))
        ->assertNotFound();

    expect(PersonalAccessToken::query()->find($foreign->accessToken->id))->not->toBeNull();

    $this->delete(route('api-tokens.destroy', $own->accessToken->id))
        ->assertRedirect(route('api-tokens.index'));

    expect(PersonalAccessToken::query()->find($own->accessToken->id))->toBeNull();
});

test('a generated api token can call the recordings upload endpoint', function () {
    $user = User::factory()->create();
    $token = $user->createToken('Telefon');

    $this->postJson('/api/recordings/upload')->assertUnauthorized();

    $this->withToken($token->plainTextToken)
        ->postJson('/api/recordings/upload')
        ->assertUnprocessable();

    expect($token->accessToken->refresh()->use_count)->toBe(1);

    $this->actingAs($user)
        ->withSession(confirmedPassword())
        ->get(route('api-tokens.index'))
        ->assertInertia(fn ($page) => $page
            ->where('tokens.0.use_count', 1)
            ->where('tokens.0.last_used_at', fn (mixed $value): bool => is_string($value)));
});
