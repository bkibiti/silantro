<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Login works with email and a password; a disabled login can't sign in.
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_email(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $response = $this->post('/login', ['username' => $user->email, 'password' => 'secret123']);

        $response->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_disabled_login_cannot_sign_in(): void
    {
        $user = User::factory()->create(['status' => 0, 'password' => Hash::make('secret123')]);

        $response = $this->post('/login', ['username' => $user->email, 'password' => 'secret123']);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }
}
