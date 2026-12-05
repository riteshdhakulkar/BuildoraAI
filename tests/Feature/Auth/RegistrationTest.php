<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered_and_links_exist_on_landing_and_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Sign In')
            ->assertSee(route('login'))
            ->assertDontSee('Sign Up');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign Up')
            ->assertSee(route('register'));

        $this->get('/register')
            ->assertOk()
            ->assertSee('Full Name')
            ->assertSee('Email Address')
            ->assertSee('Password')
            ->assertSee('Confirm Password')
            ->assertSee('Create Account')
            ->assertSee('Sign In')
            ->assertSee(route('login'));
    }

    public function test_new_users_can_register_with_hashed_password_and_redirect_to_dashboard(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'Test@Example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('Test User', $user->name);
        $this->assertNotSame('StrongPass123!', $user->password);
        $this->assertTrue(Hash::check('StrongPass123!', $user->password));

        $this->get('/dashboard')->assertOk()->assertSee('Test User');
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Another User',
            'email' => 'TAKEN@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_invalid_email_is_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'not-an-email',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'mismatch@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'DifferentPass123!',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();
    }

    public function test_weak_password_is_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'weak@example.com',
            'password' => '1234',
            'password_confirmation' => '1234',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();
    }
}
