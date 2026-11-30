<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_returns_token_and_user_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'name' => 'Kasir Satu',
            'password' => 'rahasia123',
            'role' => 'kasir',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Selamat datang, Kasir Satu!')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.name', 'Kasir Satu')
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.role', 'kasir')
            ->assertJsonMissingPath('user.password');

        $this->assertIsString($response->json('token'));
        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'pos-token',
        ]);
    }

    public function test_login_returns_401_for_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password-salah',
        ]);

        $response->assertUnauthorized()
            ->assertExactJson([
                'message' => 'Email atau password yang kamu masukkan salah.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_returns_401_for_unknown_email(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'tidak-ada@example.com',
            'password' => 'rahasia123',
        ]);

        $response->assertUnauthorized()
            ->assertExactJson([
                'message' => 'Email atau password yang kamu masukkan salah.',
            ]);
    }

    public function test_login_returns_422_for_empty_payload(): void
    {
        $response = $this->postJson('/api/login', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password'])
            ->assertJsonPath('errors.email.0', 'The email field is required.')
            ->assertJsonPath('errors.password.0', 'The password field is required.');
    }

    public function test_me_returns_401_without_token(): void
    {
        $response = $this->getJson('/api/me');

        $response->assertUnauthorized();
    }

    public function test_me_returns_authenticated_user_with_valid_token(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/me');

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonMissingPath('user.password');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token');
        $personalAccessToken = $token->accessToken;
        $plainTextToken = $token->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$plainTextToken)
            ->postJson('/api/logout');

        $response->assertOk()
            ->assertExactJson([
                'message' => 'Kamu berhasil keluar dari akun.',
            ]);

        $this->assertModelMissing($personalAccessToken);
    }
}
