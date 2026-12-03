<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'firstname' => 'Анна',
            'lastname' => 'Иванова',
            'patronymic' => 'Петровна',
            'phone' => '+79130000001',
            'birthdate' => '1990-01-01',
            'agreement' => '1',
            'email' => 'test@example.com',
            'password' => 'password1',
            'password_confirmation' => 'password1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));

        $email = Mail::getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('test@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame(1, preg_match('~https?://[^\s]+/verify-email/[^\s]+~', $email->getTextBody(), $link));
        $this->get($link[0])->assertRedirect(route('dashboard', absolute: false));
        $this->assertNotNull(auth()->user()->fresh()->email_verified_at);
    }
}
