<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;

it('creates the user and prints a working token', function () {
    fakeOcrEngine();

    Artisan::call('ocr:token', ['email' => 'reader@example.com', '--name' => 'laptop']);
    $token = trim(last(explode("\n", trim(Artisan::output()))));

    $user = User::where('email', 'reader@example.com')->sole();
    expect($user->tokens()->sole())
        ->name->toBe('laptop')
        ->abilities->toBe(['ocr']);

    $this->withToken($token)
        ->postJson(route('api.v1.ocr'), ['file' => UploadedFile::fake()->image('line.png', 400, 40)])
        ->assertOk();
});

it('adds a token to an existing user', function () {
    $user = User::factory()->create(['email' => 'reader@example.com']);

    $this->artisan('ocr:token', ['email' => 'reader@example.com'])->assertSuccessful();

    expect(User::count())->toBe(1)
        ->and($user->tokens()->count())->toBe(1);
});

it('revokes all of the user\'s tokens', function () {
    $user = User::factory()->create(['email' => 'reader@example.com']);
    $user->createToken('one', ['ocr']);
    $user->createToken('two', ['ocr']);

    $this->artisan('ocr:token', ['email' => 'reader@example.com', '--revoke' => true])
        ->expectsOutputToContain('Revoked 2 token(s)')
        ->assertSuccessful();

    expect($user->tokens()->count())->toBe(0);
});

it('rejects an invalid email address', function () {
    $this->artisan('ocr:token', ['email' => 'not-an-email'])->assertExitCode(2);

    expect(User::count())->toBe(0);
});
