<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    public function test_public_customer_registration_is_unavailable_in_this_release(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('Sign up');
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Sample Customer',
            'email' => 'sample-registration@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing(User::class, ['email' => 'sample-registration@example.test']);
    }
}
