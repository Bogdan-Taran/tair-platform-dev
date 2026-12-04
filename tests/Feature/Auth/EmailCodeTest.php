<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.email_verification_required' => true]);
    }

    public function test_code_logs_in_verified_account_only_once(): void
    {
        $account = User::factory()->create();
        $code = $this->sendCode($account->email);

        $this->post(route('email-code.verify'), ['code' => $code])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($account);
        $this->post(route('logout'));
        $this->post(route('email-code.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_code_expires_and_attempts_are_limited(): void
    {
        $account = User::factory()->create();
        $code = $this->sendCode($account->email);
        $this->travel(10)->minutes();
        $this->post(route('email-code.verify'), ['code' => $code])->assertSessionHasErrors('code');

        $code = $this->sendCode($account->email);
        $wrong = $code === '123456' ? '111111' : '123456';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('email-code.verify'), ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post(route('email-code.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_new_client_registers_after_email_verification_and_consent(): void
    {
        $code = $this->sendCode('sport@example.test');
        $this->post(route('email-code.verify'), ['code' => $code])->assertRedirect(route('email-code.profile'));
        $profile = ['firstname' => 'Анна', 'lastname' => 'Иванова', 'birthdate' => '1990-10-10'];

        $this->post(route('email-code.register'), $profile)->assertSessionHasErrors('personal_data_agreement');
        $this->assertDatabaseCount('users', 0);
        $this->post(route('email-code.register'), $profile + ['personal_data_agreement' => 1])->assertRedirect(route('dashboard'));

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('sport@example.test', $user->email);
        $this->assertNull($user->phone);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertDatabaseHas('audit_logs', ['action' => 'registration.personal_data_accepted', 'subject_id' => $user->id]);
    }

    private function sendCode(string $email): string
    {
        $this->post(route('email-code.send'), ['email' => $email])->assertRedirect(route('email-code.create'));
        $body = Mail::getSymfonyTransport()->messages()->last()->getOriginalMessage()->getTextBody();
        preg_match('/\b[0-9]{6}\b/', $body, $matches);

        return $matches[0];
    }
}
