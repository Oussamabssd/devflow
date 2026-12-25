<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_login_with_valid_credentials(): void
    {
        $password = 'SecurePassword123!';

        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make($password),
        ]);

        $response = $this
            ->withoutMiddleware(ValidateCsrfToken::class)
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', [
                'email' => 'test@example.com',
                'password' => $password,
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('message', 'Login successful.')
            ->assertJsonPath('user.email', 'test@example.com')
            ->assertJsonMissingPath('user.password');

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_login_rejects_incorrect_password(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('SecurePassword123!'),
        ]);

        $response = $this
            ->withoutMiddleware(ValidateCsrfToken::class)
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', [
                'email' => 'test@example.com',
                'password' => 'WrongPassword123!',
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest('web');
    }

    public function test_login_rejects_nonexistent_email(): void
    {
        $response = $this
            ->withoutMiddleware(ValidateCsrfToken::class)
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', [
                'email' => 'unknown@example.com',
                'password' => 'SecurePassword123!',
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest('web');
    }

    public function test_login_requires_email_and_password(): void
    {
        $response = $this
            ->withoutMiddleware(ValidateCsrfToken::class)
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', []);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->assertGuest('web');
    }

    public function test_login_rejects_invalid_email_format(): void
    {
        $response = $this
            ->withoutMiddleware(ValidateCsrfToken::class)
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', [
                'email' => 'not-an-email',
                'password' => 'SecurePassword123!',
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest('web');
    }

    public function test_login_normalizes_email_address(): void
    {
        $password = 'SecurePassword123!';

        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make($password),
        ]);

        $response = $this
            ->withoutMiddleware(ValidateCsrfToken::class)
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', [
                'email' => '  Test@Example.com  ',
                'password' => $password,
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('user.email', 'test@example.com');

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_an_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->withoutMiddleware(ValidateCsrfToken::class)
            ->actingAs($user, 'web')
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/logout');

        $response
            ->assertOk()
            ->assertJsonPath('message', 'Logout successful.');

        $this->assertGuest('web');
    }

    public function test_a_guest_cannot_access_the_user_endpoint(): void
    {
        $response = $this
            ->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/user');

        $response->assertUnauthorized();
    }

    public function test_a_guest_cannot_logout(): void
    {
        $response = $this
            ->withoutMiddleware(ValidateCsrfToken::class)
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/logout');

        $response->assertUnauthorized();
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $credentials = [
            'email' => 'unknown@example.com',
            'password' => 'WrongPassword123!',
        ];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withHeader('Origin', 'http://localhost:3000')
                ->postJson('/api/login', $credentials)
                ->assertUnprocessable();
        }

        $response = $this->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', $credentials);

        $response->assertTooManyRequests();
    }

    public function test_login_is_rate_limited_by_ip_across_different_emails(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $response = $this
                ->withHeader('Origin', 'http://localhost:3000')
                ->postJson('/api/login', [
                    'email' => "unknown{$attempt}@example.com",
                    'password' => 'WrongPassword123!',
                ]);

            $response->assertUnprocessable();
        }

        $response = $this
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', [
                'email' => 'another@example.com',
                'password' => 'WrongPassword123!',
            ]);

        $response->assertTooManyRequests();
    }
}
