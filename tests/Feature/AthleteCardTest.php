<?php

namespace Tests\Feature;

use App\Models\DocumentTemplate;
use App\Models\SignedDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AthleteCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_adult_creates_one_owned_card_and_records_measurement_history(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('athlete-card.store'));
        $card = $user->athleteCard()->sole();
        $this->post(route('athlete-card.store'))->assertRedirect(route('children.edit', $card));

        $this->post(route('athlete-card.measurements', $card), ['measured_on' => '2025-11-28'])
            ->assertSessionHasErrors(['height_cm', 'weight_kg']);
        $this->post(route('athlete-card.measurements', $card), ['measured_on' => '2025-11-28', 'height_cm' => '180.1'])
            ->assertSessionHasNoErrors();
        $this->get(route('children.edit', $card))->assertOk()->assertSee('180.1 см');
        $this->assertDatabaseHas('athlete_measurements', ['child_id' => $card->id, 'recorded_by' => $user->id, 'source' => 'athlete']);
        $this->actingAs(User::factory()->create())->post(route('athlete-card.measurements', $card), [
            'measured_on' => '2025-11-28', 'weight_kg' => 62,
        ])->assertNotFound();
    }

    public function test_creating_an_owned_card_preserves_a_preexisting_self_contract(): void
    {
        $user = User::factory()->create();
        $document = SignedDocument::factory()->for($user)->create();
        $this->actingAs($user)->post(route('athlete-card.store'));

        $template = DocumentTemplate::factory()->create();
        $preview = $this->get(route('documents.preview', $template))->assertOk();
        $this->post(route('documents.sign', $template), [
            'agreement' => 1, 'preview_checksum' => $preview->viewData('checksum'),
        ])->assertRedirect(route('documents.show', $document));
        $this->assertDatabaseCount('signed_documents', 1);
    }
}
