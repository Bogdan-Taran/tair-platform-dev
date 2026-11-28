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

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_trainer_has_measurements_for_assigned_groups_and_cannot_reach_a_contract(): void
    {
        $trainer = User::factory()->create();
        $trainer->assignRole(Role::create(['name' => 'trainer']));
        $parent = User::factory()->create();
        $branch = Branch::create(['branch_name' => 'Зал', 'branch_address' => 'Томск']);
        $section = SportSection::create(['name' => 'ММА']);
        foreach (['Первая', 'Вторая', 'Третья'] as $index => $name) {
            $group = TrainingGroup::create(['name' => $name, 'branch_id' => $branch->id, 'sport_section_id' => $section->id]);
            $athlete = $parent->children()->create([
                'firstname' => 'Спортсмен', 'lastname' => $name, 'birthdate' => '2015-01-01', 'branch_id' => $branch->id,
            ]);
            $athlete->enrollments()->create(['training_group_id' => $group->id, 'started_at' => now()]);
            $athletes[] = $athlete;
            if ($index < 2) {
                $trainer->coachAssignments()->create(['training_group_id' => $group->id]);
            }
        }
        $document = SignedDocument::factory()->for($parent)->create(['child_id' => $athletes[0]->id]);

        $this->actingAs($trainer)->get(route('coach.athletes'))->assertOk()
            ->assertSee('Первая')->assertSee('Вторая')->assertDontSee('Третья');
        $data = ['measured_on' => '2025-11-28', 'weight_kg' => '42.1'];
        $this->post(route('athlete-card.measurements', $athletes[0]), $data)->assertSessionHasNoErrors();
        $this->post(route('athlete-card.measurements', $athletes[2]), $data)->assertNotFound();
        $this->get(route('coach.show', $athletes[2]))->assertNotFound();
        $this->get(route('documents.pdf', $document))->assertNotFound();
        $this->get(route('admin.documents'))->assertForbidden();

        $this->assertDatabaseHas('athlete_measurements', ['child_id' => $athletes[0]->id, 'source' => 'trainer', 'recorded_by' => $trainer->id]);
    }

    public function test_only_superadmin_can_change_role_and_add_or_revoke_coach_scope(): void
    {
        $super = User::factory()->create();
        $super->assignRole(Role::create(['name' => 'superadmin']));
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'admin']));
        $person = User::factory()->create();
        $branch = Branch::create(['branch_name' => 'Зал', 'branch_address' => 'Томск']);

        $this->actingAs($admin)->patch(route('admin.access.role', $person), ['role' => 'trainer'])->assertForbidden();
        $this->actingAs($super)->get(route('admin.access.index'))->assertOk();
        $this->patch(route('admin.access.role', $person), ['role' => 'trainer'])->assertSessionHasNoErrors();
        $this->post(route('admin.access.grant', $person), ['scope_type' => 'branch_id', 'scope_id' => $branch->id])->assertSessionHasNoErrors();
        $scope = $person->coachAssignments()->sole();

        $this->delete(route('admin.access.revoke', [$person, $scope]))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('coach_assignments', ['id' => $scope->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'access.scope_revoked', 'actor_id' => $super->id, 'subject_id' => $scope->id]);
    }
}
