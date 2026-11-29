<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('web users can register, access dashboard, and are restricted from admin dashboard unless admin', function () {
    $response = $this->post('/register', [
        'name' => 'Regular User',
        'email' => 'regular@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();

    $this->get('/dashboard')->assertOk();
    $this->get('/admin')->assertForbidden();

    $user = User::where('email', 'regular@example.com')->firstOrFail();
    $user->role = 'admin';
    $user->save();

    $this->actingAs($user->fresh())->get('/admin')->assertOk();
});

test('api user can register and receive a sanctum token', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'API User',
        'email' => 'api@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'User registered successfully')
        ->assertJsonPath('user.email', 'api@example.com')
        ->assertJsonPath('user.role', 'user')
        ->assertJsonStructure(['token']);
});

test('api user can login with valid credentials and gets 401 with invalid credentials', function () {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'password123',
        'role' => 'user',
    ]);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertUnauthorized();

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password123',
    ])->assertOk()
        ->assertJsonPath('message', 'Login successful')
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);
});

test('api protected routes enforce sanctum auth, logout, and admin role', function () {
    $user = User::factory()->create(['role' => 'user']);
    $token = $user->createToken('mobile-app')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('email', $user->email);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/admin/reports')
        ->assertForbidden();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out successfully');

    $this->assertDatabaseCount('personal_access_tokens', 0);

    $admin = User::factory()->create(['role' => 'admin']);
    Sanctum::actingAs($admin);

    $this->getJson('/api/admin/reports')
        ->assertOk()
        ->assertJsonPath('message', 'Welcome Admin!');
});
