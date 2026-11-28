<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\SignedDocument;
use App\Models\SportSection;
use App\Models\TrainingGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClubStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_transfer_changes_schedule_and_preserves_contract_snapshot(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'admin']));
        $parent = User::factory()->create();
        $branch = Branch::create(['branch_name' => 'Школа №35', 'branch_address' => 'Томск']);
        $newBranch = Branch::create(['branch_name' => 'Академгородок', 'branch_address' => 'Томск']);
        $section = SportSection::create(['name' => 'Единоборства']);
        $group = TrainingGroup::create(['name' => 'Младшая', 'branch_id' => $branch->id, 'sport_section_id' => $section->id]);
        $newGroup = TrainingGroup::create(['name' => 'Старшая', 'branch_id' => $newBranch->id, 'sport_section_id' => $section->id]);
        $child = $parent->children()->create([
            'firstname' => 'Кирилл', 'lastname' => 'Иванов', 'birthdate' => '2015-01-01', 'branch_id' => $branch->id,
        ]);
        $document = SignedDocument::factory()->for($parent)->create(['child_id' => $child->id, 'snapshot' => ['body' => 'Договор до перевода']]);

        $this->actingAs($admin)->get(route('admin.club'))->assertOk();
        $this->post(route('admin.club.schedule.store', $group), ['weekday' => 1, 'starts_at' => '15:00', 'ends_at' => '16:00'])->assertSessionHasNoErrors();
        $this->post(route('admin.club.schedule.store', $newGroup), ['weekday' => 2, 'starts_at' => '18:30', 'ends_at' => '20:00'])->assertSessionHasNoErrors();
        $this->post(route('admin.club.enroll'), ['child_id' => $child->id, 'training_group_id' => $group->id])->assertSessionHasNoErrors();
        $this->actingAs($parent)->get(route('children.edit', $child))->assertOk()->assertSee('15:00–16:00');
        $this->post(route('admin.club.enroll'), ['child_id' => $child->id, 'training_group_id' => $newGroup->id])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.club.enroll'), ['child_id' => $child->id, 'training_group_id' => $newGroup->id])->assertSessionHasNoErrors();

        $this->actingAs($parent)->get(route('children.edit', $child))->assertOk()->assertSee('18:30–20:00')->assertDontSee('15:00–16:00');
        $this->assertNotNull($child->enrollments()->oldest('id')->firstOrFail()->ended_at);
        $this->assertSame($newGroup->id, $child->currentEnrollment()->firstOrFail()->training_group_id);
        $this->assertSame('Договор до перевода', $document->fresh()->snapshot['body']);
    }
}
