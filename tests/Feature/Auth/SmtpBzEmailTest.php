<?php

namespace Tests\Feature\Auth;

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

    /** @return array<string, string> */
    private function fields(Request $request): array
    {
        return array_column($request->data(), 'contents', 'name');
    }
}
