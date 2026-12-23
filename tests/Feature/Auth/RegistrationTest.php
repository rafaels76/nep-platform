<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_is_available_for_freelancers(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSeeVolt('pages.auth.register')
            ->assertSee('Registro de freelancer');
    }

    public function test_register_route_is_registered(): void
    {
        $this->assertTrue(Route::has('register'));
    }

    public function test_authenticated_users_are_redirected_away_from_registration(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/register')
            ->assertRedirect();
    }

    public function test_freelancer_account_is_created_without_company_or_role(): void
    {
        Event::fake([Registered::class]);

        Volt::test('pages.auth.register')
            ->set('name', 'Freelancer Prueba')
            ->set('email', 'freelancer@example.test')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice', absolute: false));

        $this->assertAuthenticated();

        $user = User::where('email', 'freelancer@example.test')->firstOrFail();

        $this->assertSame('Freelancer Prueba', $user->name);
        $this->assertSame('specialist', $user->type);
        $this->assertSame('active', $user->status);
        $this->assertNull($user->email_verified_at);
        $this->assertCount(0, $user->companies);
        $this->assertDatabaseCount('company_user', 0);
        $this->assertDatabaseCount('model_has_roles', 0);

        Event::assertDispatched(Registered::class);
    }

    public function test_registration_requires_valid_credentials(): void
    {
        Volt::test('pages.auth.register')
            ->call('register')
            ->assertHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_an_existing_email(): void
    {
        User::factory()->create(['email' => 'existente@example.test']);

        Volt::test('pages.auth.register')
            ->set('name', 'Otro Freelancer')
            ->set('email', 'existente@example.test')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_honeypot_blocks_bot_submissions(): void
    {
        Event::fake([Registered::class]);

        Volt::test('pages.auth.register')
            ->set('name', 'Bot')
            ->set('email', 'bot@example.test')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('website', 'https://spam.test')
            ->call('register')
            ->assertRedirect(route('login', absolute: false));

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
        Event::assertNotDispatched(Registered::class);
    }
}
