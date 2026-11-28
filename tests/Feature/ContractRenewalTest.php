<?php

namespace Tests\Feature;

use App\Models\DocumentTemplate;
use App\Models\SignedDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractRenewalTest extends TestCase
{
    use RefreshDatabase;

    public function test_contract_expires_at_the_start_of_its_club_local_anniversary(): void
    {
        $this->travelTo(now()->setDate(2028, 2, 28)->setTime(18, 0));
        $user = $this->customer();
        $template = DocumentTemplate::factory()->create([
            'validity_mode' => 'calendar_year',
            'body' => 'Договор от {{signed_date}} до {{expires_date}}.',
        ]);

        $this->actingAs($user)->post(route('documents.sign', $template), $this->confirmation($template))
            ->assertSessionHasNoErrors();

        $document = SignedDocument::sole();
        $this->assertSame('2029-02-27 17:00:00', $document->expires_at->toDateTimeString());
        $this->assertSame('Договор от 29.02.2028 до 28.02.2029.', $document->snapshot['body']);
    }

    public function test_active_contract_prevents_duplicates_and_can_be_renewed_after_expiry(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 28)->setTime(5, 0));
        $user = $this->customer();
        $template = DocumentTemplate::factory()->create(['validity_mode' => 'calendar_year']);
        $newTemplate = DocumentTemplate::factory()->create(['validity_mode' => 'calendar_year']);
        $this->actingAs($user);
        $firstConfirmation = $this->confirmation($template);

        $this->post(route('documents.sign', $template), $firstConfirmation)->assertSessionHasNoErrors();
        $first = SignedDocument::sole();

        $this->post(route('documents.sign', $newTemplate), $this->confirmation($newTemplate))
            ->assertRedirect(route('documents.show', $first));
        $this->assertDatabaseCount('signed_documents', 1);

        $this->travelTo($first->expires_at);
        $this->post(route('documents.sign', $template), $firstConfirmation)->assertSessionHasErrors('agreement');
        $renewal = $this->confirmation($template);
        $this->post(route('documents.sign', $template), $renewal)->assertSessionHasNoErrors();
        $second = SignedDocument::latest('id')->firstOrFail();
        $this->post(route('documents.sign', $template), $renewal)->assertRedirect(route('documents.show', $second));

        $this->assertDatabaseCount('signed_documents', 2);
        $this->assertSame('Истёк', $first->fresh()->statusLabel());
        $this->assertSame('Действует', $second->statusLabel());
    }

    private function customer(): User
    {
        $user = User::factory()->create();
        $user->passportDetail()->create([
            'series' => '0123', 'number' => '001234', 'issue_date' => '2010-01-01',
            'issue_by' => 'Тестовое отделение', 'address' => 'Тестовый адрес',
        ]);

        return $user;
    }

    private function confirmation(DocumentTemplate $template): array
    {
        $preview = $this->get(route('documents.preview', $template))->assertOk();

        return ['agreement' => 1, 'preview_checksum' => $preview->viewData('checksum')];
    }
}
