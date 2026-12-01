<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\DocumentTemplate;
use App\Models\User;
use Database\Seeders\PermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_child_records_explicit_confirmation(): void
    {
        $this->seed(PermissionsSeeder::class);
        $parent = User::factory()->create();
        $parent->assignRole('user');
        $branch = Branch::forceCreate(['branch_name' => 'Академгородок', 'branch_address' => 'Томск']);
        $data = ['firstname' => 'Анна', 'lastname' => 'Иванова', 'birthdate' => '2015-11-28', 'branch_id' => $branch->id];

        $this->actingAs($parent)->post(route('store-child'), $data)->assertSessionHasErrors('representation_confirmed');
        $this->assertDatabaseCount('children', 0);
        $this->post(route('store-child'), $data + ['representation_confirmed' => 1])->assertRedirect(route('dashboard'));

        $child = $parent->children()->sole();
        $this->assertNotNull($child->representation_confirmed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'representation.confirmed', 'subject_id' => $child->id]);
    }

    public function test_parent_loses_mutation_and_signing_rights_on_local_birthday(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 27)->setTime(17, 0));
        $parent = User::factory()->create();
        $branch = Branch::forceCreate(['branch_name' => 'Академгородок', 'branch_address' => 'Томск']);
        $child = $parent->children()->create(['firstname' => 'Анна', 'lastname' => 'Иванова', 'birthdate' => '2008-11-28', 'branch_id' => $branch->id]);
        $template = DocumentTemplate::factory()->create();
        $replacement = ['firstname' => 'Анна', 'lastname' => 'Иванова', 'birthdate' => '2016-11-28', 'branch_id' => $branch->id];

        $this->actingAs($parent)->get(route('children.edit', $child))->assertOk()->assertSee('Карточка доступна для просмотра');
        $this->patch(route('children.update', $child), $replacement)->assertForbidden();
        $this->patch(route('children.archive', $child), ['archived' => 1])->assertForbidden();
        $this->post(route('documents.sign', $template), [
            'child_id' => $child->id, 'representation' => 'Родитель', 'agreement' => 1, 'preview_checksum' => str_repeat('0', 64),
        ])->assertForbidden();

        $this->assertDatabaseCount('signed_documents', 0);
        $this->assertSame('2008-11-28', $child->fresh()->birthdate);
    }
}
