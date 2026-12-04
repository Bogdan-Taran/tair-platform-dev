<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmtpBzEmailTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://api.smtp.bz/v1/smtp/send';

    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.email_verification_required' => true]);

        config([
            'mail.default' => 'smtpbz',
            'mail.mailers.smtpbz.key' => 'test-key',
            'mail.from.address' => 'info@tair-tomsk.ru',
            'mail.from.name' => 'ТАИР',
        ]);

        Http::preventStrayRequests();
    }

    public function test_email_code_is_sent_via_smtp_bz_in_both_formats(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['result' => true])]);

        $this->post(route('email-code.send'), ['email' => 'athlete@example.test'])
            ->assertRedirect(route('email-code.create'));

        Http::assertSent(function (Request $request): bool {
            $data = $this->fields($request);

            return $request->method() === 'POST'
                && $request->url() === self::ENDPOINT
                && $request->hasHeader('Authorization', 'test-key')
                && $data['to'] === 'athlete@example.test'
                && $data['from'] === 'info@tair-tomsk.ru'
                && $data['subject'] === 'Код для входа в ТАИР'
                && preg_match('/[0-9]{6}/', $data['text']) === 1
                && $data['html'] === $data['text'];
        });
    }

    public function test_rejected_email_code_can_be_requested_again(): void
    {
        Http::fake([
            self::ENDPOINT => Http::sequence()
                ->push(['result' => false])
                ->push(['result' => true]),
        ]);

        $this->from(route('email-code.create'))
            ->post(route('email-code.send'), ['email' => 'athlete@example.test'])
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('email_code_challenge');

        $this->post(route('email-code.send'), ['email' => 'athlete@example.test'])
            ->assertRedirect(route('email-code.create'))
            ->assertSessionHas('email_code_challenge');

        Http::assertSentCount(2);
    }

    public function test_verification_link_can_be_resent_after_provider_failure(): void
    {
        $user = User::factory()->unverified()->create();
        Http::fake([
            self::ENDPOINT => Http::sequence()
                ->pushStatus(503)
                ->push(['result' => true]),
        ]);

        $this->actingAs($user)->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('verification-delivery-failed');
        $this->get(route('verification.notice'))
            ->assertSeeText('Не удалось отправить письмо.');

        $this->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-link-sent');

        Http::assertSent(function (Request $request) use ($user): bool {
            $data = $this->fields($request);

            return $data['to'] === $user->email
                && str_contains($data['text'], '/verify-email/'.$user->id.'/')
                && str_contains($data['html'], 'signature=');
        });
    }

    /** @return array<string, string> */
    private function fields(Request $request): array
    {
        return array_column($request->data(), 'contents', 'name');
    }
}
