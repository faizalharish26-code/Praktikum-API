<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

describe('User Registration', function () {
    it('registers a new user with default user role and returns 201', function () {
        $payload = [
            'name' => 'Faizal Harish',
            'email' => 'faizal@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertCreated()
            ->assertJsonPath('message', 'User created successfully')
            ->assertJsonPath('user.name', 'Faizal Harish')
            ->assertJsonPath('user.email', 'faizal@example.com')
            ->assertJsonPath('user.role', User::ROLE_USER);

        $this->assertDatabaseHas('users', [
            'email' => 'faizal@example.com',
            'role' => User::ROLE_USER,
        ]);

        $createdUser = User::where('email', 'faizal@example.com')->firstOrFail();
        expect(Hash::check('password123', $createdUser->password))->toBeTrue();
    });

    it('returns 422 when registration payload is empty', function () {
        $response = $this->postJson('/api/register', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 0);
    });

    it('returns 422 when email is already registered', function () {
        User::factory()->create(['email' => 'duplicate@example.com']);

        $response = $this->postJson('/api/register', [
            'name' => 'Another User',
            'email' => 'duplicate@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'Email sudah terdaftar.');
    });

    it('returns 422 when password is too short or unconfirmed', function () {
        $response = $this->postJson('/api/register', [
            'name' => 'Short Pass',
            'email' => 'short@example.com',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    });
});

describe('User Login, Profile, and Logout', function () {
    it('logs in and issues a bearer token with default read ability', function () {
        $user = User::factory()->create([
            'email' => 'reader@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'reader@example.com',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('abilities', ['blogs:read'])
            ->assertJsonPath('user.id', $user->id);

        expect($response->json('token'))->toBeString()->not->toBeEmpty();
        $this->assertDatabaseCount('personal_access_tokens', 1);
    });

    it('issues scoped abilities according to requested mode', function (string $mode, array $expectedAbilities) {
        User::factory()->create([
            'email' => 'scoped@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'scoped@example.com',
            'password' => 'secret123',
            'mode' => $mode,
        ]);

        $response->assertOk()
            ->assertJsonPath('abilities', $expectedAbilities);
    })->with([
        'read' => ['read', ['blogs:read']],
        'edit' => ['edit', ['blogs:read', 'blogs:update']],
        'delete' => ['delete', ['blogs:read', 'blogs:delete']],
        'manage' => ['manage', ['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete']],
    ]);

    it('returns 422 when login credentials are invalid', function () {
        User::factory()->create([
            'email' => 'valid@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'valid@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'Credentials tidak valid.');
    });

    it('returns 422 when login mode is unsupported', function () {
        User::factory()->create([
            'email' => 'mode@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'mode@example.com',
            'password' => 'secret123',
            'mode' => 'superadmin',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['mode']);
    });

    it('returns 401 on profile when unauthenticated', function () {
        $response = $this->getJson('/api/profile');

        $response->assertUnauthorized();
    });

    it('returns authenticated user profile when using a valid bearer token', function () {
        $user = User::factory()->create([
            'name' => 'Profile User',
            'email' => 'profile@example.com',
            'password' => 'secret123',
        ]);
        $token = $this->postJson('/api/login', [
            'email' => 'profile@example.com',
            'password' => 'secret123',
        ])->json('token');

        $response = $this->withToken($token)->getJson('/api/profile');

        $response->assertOk()
            ->assertJsonPath('message', 'User Profile User')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', 'profile@example.com');
    });

    it('revokes the active access token on logout and rejects reuse', function () {
        User::factory()->create([
            'email' => 'logout@example.com',
            'password' => 'secret123',
        ]);
        $token = $this->postJson('/api/login', [
            'email' => 'logout@example.com',
            'password' => 'secret123',
        ])->json('token');

        $logoutResponse = $this->withToken($token)->postJson('/api/logout');

        $logoutResponse->assertOk()
            ->assertJsonPath('message', 'Logout');
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertUnauthorized();
    });
});
