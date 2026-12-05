<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post(route('register.store'), [
            'lastname' => 'Иванов',
            'firstname' => 'Иван',
            'middlename' => 'Иванович',
            'tel' => '+7 900 123-45-67',
            'email' => 'test@example.com',
            'login' => 'ivanov_test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
        $this->assertSame('user', auth()->user()->fresh()->role);
    }

    public function test_duplicate_login_or_email_is_rejected(): void
    {
        User::factory()->create([
            'login' => 'existing_user',
            'email' => 'existing@example.com',
        ]);

        $response = $this->post(route('register.store'), [
            'lastname' => 'Петров',
            'firstname' => 'Пётр',
            'tel' => '+7 900 111-22-33',
            'email' => 'existing@example.com',
            'login' => 'existing_user',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors(['email', 'login']);
        $this->assertGuest();
    }
}
