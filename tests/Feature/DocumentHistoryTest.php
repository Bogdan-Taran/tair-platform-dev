<?php

namespace Tests\Feature;

use App\Models\SignedDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_groups_documents_by_athlete_and_offers_printable_pdf(): void
    {
        $user = User::factory()->create();
        $child = $user->children()->create([
            'firstname' => 'Мария', 'lastname' => 'Соколова', 'birthdate' => '2016-03-03', 'branch_id' => 1,
        ]);
        $document = SignedDocument::factory()->for($user)->create([
            'title' => 'Договор Марии',
            'subject_key' => 'child:'.$child->id,
            'child_id' => $child->id,
            'snapshot' => ['body' => 'Условия', 'athlete' => ['firstname' => 'Мария', 'lastname' => 'Соколова']],
        ]);
        SignedDocument::factory()->for($user)->create(['title' => 'Договор заказчика']);
        $child->update(['lastname' => 'Новая фамилия']);

        $this->actingAs($user)->get(route('documents'))->assertOk()
            ->assertSeeInOrder(['Соколова Мария', 'Договор Марии', 'Договор заказчика'])
            ->assertDontSee('Новая фамилия');
        $this->get(route('documents.pdf', [$document, 'inline' => 1]))->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="tair-document-'.$document->id.'.pdf"');
    }
}
