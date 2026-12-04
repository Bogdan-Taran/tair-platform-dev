<?php

namespace Tests\Feature;

use App\Models\SignedDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AthleteTransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_recipient_claims_the_same_preserved_card_once(): void
    {
        $representative = User::factory()->create();
        $athlete = $representative->children()->create([
            'firstname' => 'Анна', 'lastname' => 'Иванова', 'birthdate' => '2006-11-28',
        ]);
        $athlete->measurements()->create(['measured_on' => '2025-11-28', 'height_cm' => 160, 'source' => 'representative']);
        $contract = SignedDocument::factory()->for($representative)->create(['child_id' => $athlete->id, 'subject_key' => 'child:'.$athlete->id]);
        $recipient = User::factory()->create(['birthdate' => $athlete->birthdate]);
        $stranger = User::factory()->create();

        $this->actingAs($representative)->post(route('athlete-invitation.store', $athlete), ['email' => $recipient->email])
            ->assertSessionHasNoErrors();
        $invitation = $athlete->invitations()->sole();
        $mail = Mail::getSymfonyTransport()->messages()->last()->getOriginalMessage()->getTextBody();
        preg_match('~/athlete-invitation/([A-Za-z0-9]{64})~', $mail, $matches);
        $token = $matches[1];
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);

        $this->actingAs($stranger)->post(route('athlete-invitation.accept', $token), ['agreement' => 1])->assertForbidden();
        $this->actingAs($recipient)->get(route('athlete-invitation.show', $token))->assertOk();
        $this->post(route('athlete-invitation.accept', $token), ['agreement' => 1])->assertRedirect(route('children.edit', $athlete));
        $this->post(route('athlete-invitation.accept', $token), ['agreement' => 1])->assertNotFound();

        $this->assertSame($athlete->id, $recipient->athleteCard()->sole()->id);
        $this->assertSame(1, $recipient->athleteCard()->sole()->measurements()->count());
        $this->assertSame($athlete->id, $contract->fresh()->child_id);
        $this->actingAs($representative)->get(route('children.edit', $athlete))->assertNotFound();
    }

    public function test_invited_recipient_can_use_password_login_but_must_prove_email_ownership(): void
    {
        $representative = User::factory()->create();
        $athlete = $representative->children()->create([
            'firstname' => 'Анна', 'lastname' => 'Иванова', 'birthdate' => '2006-11-28',
        ]);
        $recipient = User::factory()->unverified()->create(['birthdate' => $athlete->birthdate]);

        $this->actingAs($representative)->post(route('athlete-invitation.store', $athlete), ['email' => $recipient->email])
            ->assertSessionHasNoErrors();
        $mail = Mail::getSymfonyTransport()->messages()->last()->getOriginalMessage()->getTextBody();
        preg_match('~/athlete-invitation/([A-Za-z0-9]{64})~', $mail, $matches);
        $token = $matches[1];
        $invitation = route('athlete-invitation.show', $token);
        $this->post(route('logout'));

        $this->get($invitation)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $recipient->email, 'password' => 'password'])
            ->assertRedirect($invitation);
        $this->get($invitation)->assertRedirect(route('verification.notice'));
        $this->post(route('athlete-invitation.accept', $token), ['agreement' => 1])->assertForbidden();

        $this->assertNull($athlete->fresh()->athlete_user_id);
    }

    public function test_majority_notification_is_sent_once(): void
    {
        $representative = User::factory()->create();
        $athlete = $representative->children()->create(['firstname' => 'Анна', 'lastname' => 'Иванова', 'birthdate' => '2006-03-15']);
        $this->artisan('tair:notify-athlete-majority')->assertSuccessful();
        $this->artisan('tair:notify-athlete-majority')->assertSuccessful();

        $this->assertCount(1, Mail::getSymfonyTransport()->messages());
        $this->assertNotNull($athlete->fresh()->majority_notified_at);
    }
}
